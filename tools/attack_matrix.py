"""Harness matriks uji & benchmark Fase 6 (PRD Bab 8, NFR-2).

Satu sumber kebenaran untuk angka yang dipakai dua konsumen:

1. ``tests/test_attack_matrix.py`` — assertion otomatis (pytest).
2. ``scripts/generate_report.py`` — mengisi ``docs/hasil_pengujian.md``
   beserta bukti visual di ``docs/screenshots/``.

Karena keduanya memanggil fungsi yang sama, angka pada laporan selalu berasal
dari eksekusi nyata dan reproducible.

Skenario (PRD Bab 8):

===== ================================== ====================================
Uji   Skenario                           Kriteria lulus
===== ================================== ====================================
1     Tanpa serangan (embed → verify)    BER = 0%, status VERIFIED, PSNR > 40 dB
2     Deletion                           XOR nol di luar area, lokal > 0
3     Insertion                          XOR nol di luar objek, lokal > 0
4     Brightness/contrast                Kerusakan menyebar global
===== ================================== ====================================

Setiap uji dijalankan pada 4 citra uji (512×512 dan 1024×1024) dan waktunya
dicatat dengan :func:`time.perf_counter`.
"""

from __future__ import annotations

import platform
import sys
import time
from dataclasses import asdict, dataclass
from datetime import datetime
from pathlib import Path

import cv2
import numpy as np
import PIL
from PIL import Image

from core import ber, embed, extract, prepare_watermark, psnr, verify
from core.attacks import (
    BRIGHTNESS_DEFAULT_ALPHA,
    BRIGHTNESS_DEFAULT_BETA,
    apply_attack,
)
from core.visualize import render_tamper_overlay

ROOT = Path(__file__).resolve().parent.parent
ASSETS_DIR = ROOT / "assets"
DOCS_DIR = ROOT / "docs"
SCREENSHOT_DIR = DOCS_DIR / "screenshots"
SAMPLE_LOGO_PATH = ASSETS_DIR / "sample_logo.png"
REPORT_MD = DOCS_DIR / "hasil_pengujian.md"
REPORT_JSON = DOCS_DIR / "hasil_pengujian.json"

# --------------------------------------------------------------------------- #
# Ambang kelulusan (dipakai test dan laporan agar konsisten)
# --------------------------------------------------------------------------- #
PSNR_MIN_DB = 40.0  # NFR-1
MAX_SECONDS = 2.0  # NFR-2, per operasi embed/verify
BRIGHTNESS_MIN_BER = 40.0  # mayoritas bit rusak → global
BRIGHTNESS_MIN_QUADRANT_BER = 25.0  # tidak ada kuadran yang lolos utuh
LOCAL_MIN_BER = 5.0  # area serangan harus benar-benar rusak

ATTACKS = ("deletion", "insertion", "brightness")
CASES = ("none",) + ATTACKS

CASE_LABELS = {
    "none": "Tanpa serangan",
    "deletion": "Deletion",
    "insertion": "Insertion",
    "brightness": "Brightness/Contrast",
}

PERF_RUNS = 10
PERF_SIZE = (1024, 1024)

TEST_IMAGE_NAMES: tuple[str, ...] = (
    "foto_gradasi_512",
    "foto_tekstur_512",
    "dokumen_pindai_1024",
    "foto_tekstur_1024",
)


# --------------------------------------------------------------------------- #
# Citra uji deterministik
# --------------------------------------------------------------------------- #
def _blur(arr: np.ndarray, ksize: int = 5) -> np.ndarray:
    return cv2.GaussianBlur(arr, (ksize, ksize), 0)


def _gradient_image(height: int, width: int, seed: int) -> np.ndarray:
    """Foto sintetis: gradasi dua arah + blok warna + noise halus."""
    rng = np.random.default_rng(seed)
    yy, xx = np.mgrid[0:height, 0:width].astype(np.float32)
    xn = xx / max(1, width - 1)
    yn = yy / max(1, height - 1)

    r = 40 + 120 * xn + 25 * yn
    g = 55 + 90 * yn + 20 * xn
    b = 120 - 60 * xn + 30 * (1.0 - yn)
    img = np.stack([r, g, b], axis=-1)

    # Blok warna menyerupai objek pada foto (hindari saturasi 0/255).
    for _ in range(6):
        h = int(rng.integers(height // 10, height // 3))
        w = int(rng.integers(width // 10, width // 3))
        y = int(rng.integers(0, height - h))
        x = int(rng.integers(0, width - w))
        color = rng.integers(60, 190, size=3)
        img[y : y + h, x : x + w] = 0.65 * img[y : y + h, x : x + w] + 0.35 * color

    img += rng.normal(0.0, 6.0, size=img.shape)
    return np.clip(img, 20, 225).astype(np.uint8)


def _texture_image(height: int, width: int, seed: int) -> np.ndarray:
    """Foto sintetis bertekstur tinggi: noise multi-skala (kasus buruk PSNR)."""
    rng = np.random.default_rng(seed)
    coarse = rng.integers(40, 210, size=(height // 16 + 1, width // 16 + 1, 3), dtype=np.uint8)
    base = cv2.resize(coarse, (width, height), interpolation=cv2.INTER_LINEAR)
    fine = rng.integers(-35, 36, size=(height, width, 3), dtype=np.int16)
    return np.clip(base.astype(np.int16) + fine, 25, 230).astype(np.uint8)


def _document_image(height: int, width: int, seed: int) -> np.ndarray:
    """Scan dokumen sintetis: kertas terang + baris teks gelap + noise scanner."""
    rng = np.random.default_rng(seed)
    canvas = np.full((height, width, 3), 236, dtype=np.int16)
    canvas += rng.integers(-6, 7, size=canvas.shape, dtype=np.int16)
    img = np.clip(canvas, 0, 245).astype(np.uint8)

    margin_x = max(8, width // 12)
    line_h = max(4, height // 60)
    gap = max(4, line_h // 2)
    y = max(10, height // 14)
    while y + line_h < height - margin_x:
        length = int(rng.integers(width // 3, width - 2 * margin_x))
        img[y : y + line_h, margin_x : margin_x + length] = rng.integers(25, 70)
        y += line_h + gap

    # Kotak tanda tangan / stempel.
    sx, sy = width // 12, int(height * 0.78)
    sw, sh = width // 4, height // 10
    img[sy : sy + sh, sx : sx + sw] = np.array([150, 60, 60], dtype=np.uint8)
    return np.clip(img, 0, 245).astype(np.uint8)


def make_test_images() -> dict[str, np.ndarray]:
    """Empat citra uji deterministik: 2× 512² dan 2× 1024² (≥3 sesuai plan)."""
    images = {
        "foto_gradasi_512": _gradient_image(512, 512, seed=2026),
        "foto_tekstur_512": _texture_image(512, 512, seed=7),
        "dokumen_pindai_1024": _document_image(1024, 1024, seed=11),
        "foto_tekstur_1024": _texture_image(1024, 1024, seed=99),
    }
    assert tuple(images) == TEST_IMAGE_NAMES, "Nama citra uji tidak sinkron"
    return images


def load_sample_logo() -> np.ndarray:
    """Logo watermark demo (``assets/sample_logo.png``)."""
    return np.asarray(Image.open(SAMPLE_LOGO_PATH).convert("RGB"))


def default_box(height: int, width: int) -> tuple[int, int, int, int]:
    """Area serangan default: kiri-atas seperdelapan, ukuran ½×⅓ citra."""
    x = width // 8
    y = height // 8
    return x, y, width // 2, height // 3


def _attack_params(
    attack: str,
    height: int,
    width: int,
) -> dict[str, object]:
    """Parameter serangan per skenario (deterministik)."""
    if attack == "deletion":
        return {"box": default_box(height, width), "color": (0, 0, 0)}
    if attack == "insertion":
        return {
            "box": default_box(height, width),
            "text": "FORGED",
            "color": (200, 45, 45),
            "text_color": (250, 250, 250),
        }
    if attack == "brightness":
        return {"alpha": BRIGHTNESS_DEFAULT_ALPHA, "beta": BRIGHTNESS_DEFAULT_BETA}
    raise ValueError(f"Serangan tidak dikenal: {attack!r}")


def _quadrant_bers(xor_map: np.ndarray) -> list[float]:
    """BER (%) tiap kuadran — bukti sebaran global (Uji 4)."""
    h, w = xor_map.shape
    return [
        float(q.mean() * 100.0)
        for q in (
            xor_map[: h // 2, : w // 2],
            xor_map[: h // 2, w // 2 :],
            xor_map[h // 2 :, : w // 2],
            xor_map[h // 2 :, w // 2 :],
        )
    ]


# --------------------------------------------------------------------------- #
# Matriks uji
# --------------------------------------------------------------------------- #
@dataclass(frozen=True)
class MatrixCase:
    """Satu sel matriks: satu citra uji × satu skenario serangan.

    Attributes
    ----------
    ber:
        BER global (%) = piksel XOR / total piksel × 100.
    local_ber:
        BER (%) hanya di area serangan (deletion/insertion), ``None`` untuk
        serangan global.
    outside_ber:
        BER (%) di luar area serangan — harus 0 untuk manipulasi lokal.
    quadrant_ber:
        BER (%) empat kuadran, bukti sebaran global.
    elapsed_ms:
        Waktu serangan + verifikasi (ms) dari ``time.perf_counter``.
    """

    image: str
    height: int
    width: int
    attack: str
    status: str
    ber: float
    psnr_db: float
    local_ber: float | None
    outside_ber: float | None
    quadrant_ber: tuple[float, float, float, float]
    xor_pixels: int
    total_pixels: int
    elapsed_ms: float

    def to_dict(self) -> dict[str, object]:
        """Representasi JSON-friendly."""
        data = asdict(self)
        data["quadrant_ber"] = list(self.quadrant_ber)
        return data


def _region_mask(
    shape: tuple[int, int],
    box: tuple[int, int, int, int],
) -> np.ndarray:
    """Mask boolean area ``(x, y, w, h)`` — ter-klip ke batas citra."""
    h_img, w_img = shape
    x, y, w, h = box
    x1, y1 = max(0, min(w_img, x)), max(0, min(h_img, y))
    x2, y2 = max(x1, min(w_img, x + w)), max(y1, min(h_img, y + h))
    mask = np.zeros((h_img, w_img), dtype=bool)
    mask[y1:y2, x1:x2] = True
    return mask


def run_matrix(
    images: dict[str, np.ndarray] | None = None,
    logo: np.ndarray | None = None,
) -> list[MatrixCase]:
    """Jalankan seluruh matriks uji pada setiap citra.

    Parameters
    ----------
    images:
        Mapping nama → citra RGB uint8. Default :func:`make_test_images`.
    logo:
        Logo watermark; default ``assets/sample_logo.png``.

    Returns
    -------
    list[MatrixCase]
        Satu entri untuk setiap kombinasi citra × (tanpa serangan + 3 serangan).
    """
    images = images if images is not None else make_test_images()
    logo = logo if logo is not None else load_sample_logo()

    cases: list[MatrixCase] = []
    for name, image in images.items():
        h, w = image.shape[:2]
        wm_ref = prepare_watermark(logo, (h, w))

        t0 = time.perf_counter()
        watermarked = embed(image, wm_ref)
        embed_ms = (time.perf_counter() - t0) * 1000.0
        embed_psnr = psnr(image, watermarked)

        for attack in CASES:
            if attack == "none":
                attacked = watermarked
                region: np.ndarray | None = None
                elapsed_ms = embed_ms
            else:
                params = _attack_params(attack, h, w)
                t0 = time.perf_counter()
                attacked = apply_attack(watermarked, attack, **params)
                result = verify(attacked, wm_ref)
                elapsed_ms = (time.perf_counter() - t0) * 1000.0

                if attack in ("deletion", "insertion"):
                    region = _region_mask((h, w), params["box"])  # type: ignore[arg-type]
                else:
                    region = None

            if attack == "none":
                t0 = time.perf_counter()
                result = verify(attacked, wm_ref)
                elapsed_ms += (time.perf_counter() - t0) * 1000.0

            xor_map = result.xor_map.astype(bool)
            local_ber = (
                float(xor_map[region].mean() * 100.0)
                if region is not None and region.any()
                else None
            )
            outside_ber = (
                float(xor_map[~region].mean() * 100.0)
                if region is not None and (~region).any()
                else None
            )

            cases.append(
                MatrixCase(
                    image=name,
                    height=h,
                    width=w,
                    attack=attack,
                    status=result.status,
                    ber=float(ber(result.wm_extracted, wm_ref)),
                    psnr_db=float(embed_psnr),
                    local_ber=local_ber,
                    outside_ber=outside_ber,
                    quadrant_ber=tuple(_quadrant_bers(xor_map)),  # type: ignore[arg-type]
                    xor_pixels=int(np.count_nonzero(xor_map)),
                    total_pixels=int(xor_map.size),
                    elapsed_ms=float(elapsed_ms),
                )
            )

    return cases


def case_by(
    cases: list[MatrixCase],
    image: str,
    attack: str,
) -> MatrixCase:
    """Ambil satu sel matriks (memudahkan assertion parametrized)."""
    for case in cases:
        if case.image == image and case.attack == attack:
            return case
    raise KeyError(f"Kasus tidak ditemukan: image={image!r}, attack={attack!r}")


# --------------------------------------------------------------------------- #
# Benchmark performa (NFR-2)
# --------------------------------------------------------------------------- #
@dataclass(frozen=True)
class PerformanceResult:
    """Statistik waktu embed & extract pada ukuran 1024×1024×3."""

    height: int
    width: int
    runs: int
    embed_avg_ms: float
    embed_min_ms: float
    embed_max_ms: float
    extract_avg_ms: float
    extract_min_ms: float
    extract_max_ms: float
    total_avg_ms: float
    target_seconds: float

    @property
    def passed(self) -> bool:
        """True bila rata-rata embed+extract masih di bawah target NFR-2."""
        return self.total_avg_ms / 1000.0 < self.target_seconds

    def to_dict(self) -> dict[str, object]:
        data = asdict(self)
        data["passed"] = self.passed
        return data


def benchmark_embed_extract(
    image: np.ndarray | None = None,
    runs: int = PERF_RUNS,
    logo: np.ndarray | None = None,
) -> PerformanceResult:
    """Benchmark ``embed`` dan ``extract`` pada 1024×1024×3, ``runs`` iterasi.

    Watermark disiapkan sekali di luar timing (setup), sehingga angka murni
    mengukur operasi LSB vectorized yang menjadi target NFR-2.
    """
    if image is None:
        rng = np.random.default_rng(2026)
        image = rng.integers(0, 256, size=(*PERF_SIZE, 3), dtype=np.uint8)
    if image.shape[:2] != PERF_SIZE:
        raise ValueError(f"Benchmark membutuhkan citra {PERF_SIZE}, diterima {image.shape[:2]}")

    logo = logo if logo is not None else load_sample_logo()
    wm = prepare_watermark(logo, image.shape[:2])

    embed_times: list[float] = []
    extract_times: list[float] = []
    watermarked = image
    for _ in range(runs):
        t0 = time.perf_counter()
        watermarked = embed(image, wm)
        embed_times.append((time.perf_counter() - t0) * 1000.0)

        t0 = time.perf_counter()
        extract(watermarked)
        extract_times.append((time.perf_counter() - t0) * 1000.0)

    embed_arr = np.asarray(embed_times)
    extract_arr = np.asarray(extract_times)
    return PerformanceResult(
        height=image.shape[0],
        width=image.shape[1],
        runs=runs,
        embed_avg_ms=float(embed_arr.mean()),
        embed_min_ms=float(embed_arr.min()),
        embed_max_ms=float(embed_arr.max()),
        extract_avg_ms=float(extract_arr.mean()),
        extract_min_ms=float(extract_arr.min()),
        extract_max_ms=float(extract_arr.max()),
        total_avg_ms=float(embed_arr.mean() + extract_arr.mean()),
        target_seconds=MAX_SECONDS,
    )


# --------------------------------------------------------------------------- #
# Evaluasi kriteria (dipakai laporan)
# --------------------------------------------------------------------------- #
@dataclass(frozen=True)
class Criterion:
    """Hasil evaluasi satu kriteria kelulusan."""

    test: str
    requirement: str
    result: str
    passed: bool


def evaluate(cases: list[MatrixCase], perf: PerformanceResult) -> list[Criterion]:
    """Evaluasi seluruh kriteria matriks uji & NFR-2 menjadi daftar ringkas."""
    checks: list[Criterion] = []

    none_cases = [c for c in cases if c.attack == "none"]
    verified = all(c.status == "VERIFIED" and c.ber == 0.0 for c in none_cases)
    psnr_ok = all(c.psnr_db > PSNR_MIN_DB for c in none_cases)
    checks.append(
        Criterion(
            "Uji 1 — Tanpa serangan",
            f"Status VERIFIED, BER 0%, watermark utuh; PSNR > {PSNR_MIN_DB:g} dB",
            f"{len(none_cases)}/{len(none_cases)} citra VERIFIED, BER 0%, "
            f"PSNR {min(c.psnr_db for c in none_cases):.2f}–"
            f"{max(c.psnr_db for c in none_cases):.2f} dB",
            verified and psnr_ok,
        )
    )

    for attack, test_name in (
        ("deletion", "Uji 2 — Deletion"),
        ("insertion", "Uji 3 — Insertion"),
    ):
        subset = [c for c in cases if c.attack == attack]
        localized = all(
            c.status == "TAMPERED"
            and c.outside_ber == 0.0
            and (c.local_ber or 0.0) >= LOCAL_MIN_BER
            for c in subset
        )
        checks.append(
            Criterion(
                test_name,
                "TAMPERED, XOR 0% di luar area, area serangan rusak ≥ "
                f"{LOCAL_MIN_BER:g}%",
                f"{len(subset)}/{len(subset)} citra terlokalisasi, "
                f"BER lokal {min(c.local_ber or 0.0 for c in subset):.2f}–"
                f"{max(c.local_ber or 0.0 for c in subset):.2f}%",
                localized,
            )
        )

    bright = [c for c in cases if c.attack == "brightness"]
    global_ok = all(
        c.status == "TAMPERED"
        and c.ber >= BRIGHTNESS_MIN_BER
        and min(c.quadrant_ber) >= BRIGHTNESS_MIN_QUADRANT_BER
        for c in bright
    )
    checks.append(
        Criterion(
            "Uji 4 — Brightness/Contrast",
            f"TAMPERED, BER ≥ {BRIGHTNESS_MIN_BER:g}%, tiap kuadran ≥ "
            f"{BRIGHTNESS_MIN_QUADRANT_BER:g}%",
            f"BER global {min(c.ber for c in bright):.2f}–"
            f"{max(c.ber for c in bright):.2f}%, "
            f"kuadran terendah {min(min(c.quadrant_ber) for c in bright):.2f}%",
            global_ok,
        )
    )

    checks.append(
        Criterion(
            "NFR-2 — Performa",
            f"Rata-rata embed+extract 1024² < {MAX_SECONDS:g} dtk "
            f"({perf.runs} run)",
            f"{perf.total_avg_ms:.2f} ms "
            f"(embed {perf.embed_avg_ms:.2f} ms + extract {perf.extract_avg_ms:.2f} ms)",
            perf.passed,
        )
    )
    return checks


def build_payload(
    cases: list[MatrixCase],
    perf: PerformanceResult,
    evidence: list[Path] | None = None,
) -> dict[str, object]:
    """Payload JSON untuk verifikasi ulang laporan oleh pytest."""
    return {
        "environment": environment_info(),
        "criteria": [
            {
                "test": c.test,
                "requirement": c.requirement,
                "result": c.result,
                "passed": c.passed,
            }
            for c in evaluate(cases, perf)
        ],
        "performance": perf.to_dict(),
        "evidence": [str(p.relative_to(ROOT)) for p in (evidence or [])],
        "cases": [c.to_dict() for c in cases],
    }


# --------------------------------------------------------------------------- #
# Bukti visual
# --------------------------------------------------------------------------- #
def _annotate(panel: np.ndarray, label: str) -> np.ndarray:
    """Tambahkan strip label di atas panel RGB."""
    bar = 30
    canvas = np.full((panel.shape[0] + bar, panel.shape[1], 3), 255, dtype=np.uint8)
    canvas[bar:] = panel
    cv2.putText(
        canvas,
        label,
        (8, 21),
        cv2.FONT_HERSHEY_SIMPLEX,
        0.55,
        (32, 32, 32),
        1,
        cv2.LINE_AA,
    )
    return canvas


def _side_by_side(panels: list[np.ndarray], gap: int = 8) -> np.ndarray:
    """Gabungkan panel secara horizontal dengan pemisah abu-abu."""
    height = max(p.shape[0] for p in panels)
    pieces: list[np.ndarray] = []
    for i, panel in enumerate(panels):
        if panel.shape[0] < height:
            pad = np.full((height - panel.shape[0], panel.shape[1], 3), 255, dtype=np.uint8)
            panel = np.vstack([panel, pad])
        pieces.append(panel)
        if i < len(panels) - 1:
            pieces.append(np.full((height, gap, 3), 220, dtype=np.uint8))
    return np.hstack(pieces)


# Citra representatif per serangan + nama file bukti.
EVIDENCE_FILES = {
    "deletion": "matrix_deletion_localized.png",
    "insertion": "matrix_insertion_localized.png",
    "brightness": "matrix_brightness_global.png",
}

# Tangkapan antarmuka Streamlit (diambil manual dari demo; opsional).
UI_SCREENSHOTS: tuple[tuple[str, str, str], ...] = (
    (
        "ui_embed_psnr.png",
        "Tab Embed — kualitas penyisipan",
        "Citra asli vs ber-watermark berdampingan, badge PSNR 55,91 dB, dan "
        "unduhan yang dipaksa `.png`.",
    ),
    (
        "ui_verify_asli.png",
        "Tab Verify — citra utuh",
        "Badge hijau ASLI (Verified), BER 0,000%, tamper map kosong — Uji 1 "
        "melalui antarmuka.",
    ),
    (
        "ui_verify_termanipulasi.png",
        "Tab Verify — citra termanipulasi",
        "Badge merah TERMANIPULASI setelah deletion; tamper map menandai "
        "piksel yang berubah dari referensi.",
    ),
)


def save_tamper_evidence(images: dict[str, np.ndarray] | None = None) -> list[Path]:
    """Simpan gambar bukti tamper map untuk laporan (3 serangan).

    Panel: citra ber-watermark → citra terserang → tamper overlay.
    """
    images = images if images is not None else make_test_images()
    logo = load_sample_logo()
    SCREENSHOT_DIR.mkdir(parents=True, exist_ok=True)

    # 512 untuk serangan lokal (detail terlihat), 1024 untuk sebaran global.
    sources = {
        "deletion": "foto_gradasi_512",
        "insertion": "foto_tekstur_512",
        "brightness": "dokumen_pindai_1024",
    }

    paths: list[Path] = []
    for attack, image_name in sources.items():
        image = images[image_name]
        h, w = image.shape[:2]
        wm_ref = prepare_watermark(logo, (h, w))
        watermarked = embed(image, wm_ref)
        params = _attack_params(attack, h, w)
        attacked = apply_attack(watermarked, attack, **params)
        result = verify(attacked, wm_ref)
        overlay = render_tamper_overlay(attacked, result.xor_map)

        composed = _side_by_side(
            [
                _annotate(watermarked, "1. Ber-watermark"),
                _annotate(attacked, f"2. Setelah {attack}"),
                _annotate(overlay, f"3. Tamper map - BER {result.ber:.2f}%"),
            ]
        )
        path = SCREENSHOT_DIR / EVIDENCE_FILES[attack]
        Image.fromarray(composed).save(path)
        paths.append(path)
    return paths


# --------------------------------------------------------------------------- #
# Laporan Markdown
# --------------------------------------------------------------------------- #
def _fmt(value: float | None, digits: int = 2) -> str:
    if value is None:
        return "—"
    return f"{value:.{digits}f}"


def _case_table(cases: list[MatrixCase], attack: str, with_region: bool) -> str:
    header = "| Citra | Ukuran | Status | BER global (%) |"
    divider = "| :--- | :--- | :--- | ---: |"
    if with_region:
        header += " BER lokal (%) | BER luar (%) |"
        divider += " ---: | ---: |"
    header += " Waktu (ms) |"
    divider += " ---: |"
    lines = [header, divider]
    for case in [c for c in cases if c.attack == attack]:
        row = (
            f"| `{case.image}` | {case.width}×{case.height} | {case.status} "
            f"| {_fmt(case.ber)} |"
        )
        if with_region:
            row += f" {_fmt(case.local_ber)} | {_fmt(case.outside_ber)} |"
        row += f" {_fmt(case.elapsed_ms, 1)} |"
        lines.append(row)
    return "\n".join(lines)


def environment_info() -> dict[str, str]:
    """Metadata lingkungan eksekusi (tercatat di laporan & JSON)."""
    return {
        "generated_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        "python": sys.version.split()[0],
        "numpy": np.__version__,
        "opencv": cv2.__version__,
        "pillow": PIL.__version__,
        "platform": platform.platform(),
    }


def _env_table() -> str:
    env = environment_info()
    return "\n".join(
        [
            "| Komponen | Nilai |",
            "| :--- | :--- |",
            f"| Waktu eksekusi | {env['generated_at']} |",
            f"| Python | {env['python']} |",
            f"| NumPy | {env['numpy']} |",
            f"| OpenCV | {env['opencv']} |",
            f"| Pillow | {env['pillow']} |",
            f"| Platform | {env['platform']} |",
        ]
    )


def render_markdown(
    cases: list[MatrixCase],
    perf: PerformanceResult,
    evidence: list[Path] | None = None,
) -> str:
    """Susun isi ``docs/hasil_pengujian.md`` dari hasil eksekusi nyata."""
    images = {(c.image, c.width, c.height) for c in cases}
    criteria = evaluate(cases, perf)
    all_passed = all(c.passed for c in criteria)

    none_cases = [c for c in cases if c.attack == "none"]
    min_psnr = min(c.psnr_db for c in none_cases)
    max_psnr = max(c.psnr_db for c in none_cases)

    quality_rows = "\n".join(
        f"| `{c.image}` | {c.width}×{c.height} | {c.psnr_db:.2f} | {c.ber:.2f} | "
        f"{c.status} |"
        for c in none_cases
    )

    criteria_rows = "\n".join(
        f"| {c.test} | {c.requirement} | {c.result} | {'✅ Lulus' if c.passed else '❌ Gagal'} |"
        for c in criteria
    )

    evidence = evidence if evidence is not None else []
    evidence_lines: list[str] = []
    for (attack, _filename), path in zip(EVIDENCE_FILES.items(), evidence):
        evidence_lines += [
            f"### {CASE_LABELS[attack]}",
            "",
            f"![Tamper map {attack}](screenshots/{path.name})",
            "",
            (
                "*Panel kiri → kanan: citra ber-watermark, hasil serangan, "
                "tamper map merah. Area merah menandai bit LSB yang berbeda "
                "dari referensi (BER tercantum di panel ketiga).*"
            ),
            "",
        ]
    if not evidence:
        evidence_lines.append(
            "_Jalankan `python scripts/generate_report.py` untuk membuat bukti visual._"
        )
    else:
        # Sertakan juga bukti tamper map dari Fase 4 bila tersedia.
        legacy = SCREENSHOT_DIR / "tamper_overlay_demo.png"
        if legacy.exists():
            evidence_lines += [
                "### Demo antarmuka (Fase 4)",
                "",
                "![Demo tamper overlay](screenshots/tamper_overlay_demo.png)",
                "",
                "*Tangkapan tamper map dari demo Fase 4 — konsisten dengan "
                "bukti matriks di atas.*",
                "",
            ]

    ui_lines: list[str] = []
    for filename, title, caption in UI_SCREENSHOTS:
        if not (SCREENSHOT_DIR / filename).exists():
            continue
        ui_lines += [
            f"#### {title}",
            "",
            f"![{title}](screenshots/{filename})",
            "",
            f"*{caption}*",
            "",
        ]
    if ui_lines:
        evidence_lines += ["### Tangkapan Antarmuka Aplikasi", ""] + ui_lines
    evidence_section = "\n".join(evidence_lines)

    status_line = (
        "✅ **Seluruh kriteria lulus.**"
        if all_passed
        else "❌ **Ada kriteria yang belum lulus — lihat tabel ringkasan.**"
    )

    return f"""# Hasil Pengujian VeriMark (Fase 6)

> Dokumen ini **dihasilkan otomatis** oleh `python scripts/generate_report.py`
> dari eksekusi nyata `core.embedder`, `core.detector`, `core.attacks`, dan
> `core.metrics`. Jangan mengedit angka secara manual — jalankan ulang skrip
> bila implementasi berubah. Assertion yang sama juga tersedia sebagai
> `pytest tests/test_attack_matrix.py`.

{status_line}

## 1. Lingkungan Pengujian

{_env_table()}

## 2. Setup Pengujian

| Aspek | Nilai |
| :--- | :--- |
| Citra uji | {len(images)} citra sintetis deterministik (512×512 dan 1024×1024) |
| Watermark | `assets/sample_logo.png` → `prepare_watermark` (Otsu + tiling) |
| Kanal disisipi | LSB kanal **R** (1 bit/piksel) |
| Serangan lokal | `box = (w/8, h/8, w/2, h/3)`, isi solid / teks `FORGED` |
| Brightness default | `alpha={BRIGHTNESS_DEFAULT_ALPHA}`, `beta={BRIGHTNESS_DEFAULT_BETA}` |
| PSNR | `10·log10(255² / MSE)`, identik → ∞ |
| BER | `jumlah bit XOR / total piksel × 100%` |
| Waktu | `time.perf_counter` — embed+verify (Uji 1), serangan+verifikasi (Uji 2–4) |

**Citra uji:**

| Nama | Ukuran | Karakteristik |
| :--- | :--- | :--- |
| `foto_gradasi_512` | 512×512 | Gradasi dua arah + blok warna + noise halus |
| `foto_tekstur_512` | 512×512 | Tekstur multi-skala (kasus terburuk untuk PSNR) |
| `dokumen_pindai_1024` | 1024×1024 | Scan dokumen: kertas terang, baris teks, stempel |
| `foto_tekstur_1024` | 1024×1024 | Tekstur multi-skala resolusi tinggi |

## 3. Matriks Uji (PRD Bab 8)

### Uji 1 — Tanpa Serangan (kualitas & integritas)

| Citra | Ukuran | PSNR (dB) | BER (%) | Status |
| :--- | :--- | ---: | ---: | :--- |
{quality_rows}

PSNR berkisar **{min_psnr:.2f}–{max_psnr:.2f} dB** (target NFR-1 > {PSNR_MIN_DB:g} dB)
dan watermark terekstraksi **utuh 100%** (BER 0%) pada semua citra.

### Uji 2 — Deletion Attack

{_case_table(cases, "deletion", with_region=True)}

Tampak **BER luar = 0.00%** di semua citra: kerusakan watermark terkurung
tepat di area yang dihapus, sehingga tamper localization presisi.

### Uji 3 — Insertion Attack

{_case_table(cases, "insertion", with_region=True)}

Objek tempelan (`FORGED`) hanya merusak bit di area objek; piksel lain tetap
utuh (BER luar 0.00%).

### Uji 4 — Brightness/Contrast Attack

| Citra | Ukuran | Status | BER global (%) | Kuadran K1 (%) | K2 (%) | K3 (%) | K4 (%) |
| :--- | :--- | :--- | ---: | ---: | ---: | ---: | ---: |
{chr(10).join(
    f"| `{c.image}` | {c.width}×{c.height} | {c.status} | {c.ber:.2f} | "
    + " | ".join(f"{q:.2f}" for q in c.quadrant_ber)
    + " |"
    for c in cases if c.attack == "brightness"
)}

Kerusakan **menyebar global**: BER tinggi dan keempat kuadran ikut rusak —
kebalikan dari serangan deletion/insertion yang terlokalisasi.

## 4. Ringkasan Kriteria Kelulusan

| Uji | Kriteria | Hasil | Status |
| :--- | :--- | :--- | :--- |
{criteria_rows}

## 5. Benchmark Performa (NFR-2)

Benchmark `embed` dan `extract` pada **{perf.width}×{perf.height}×3**, 
**{perf.runs} run** berurutan (watermark disiapkan di luar timing):

| Operasi | Rata-rata (ms) | Min (ms) | Maks (ms) |
| :--- | ---: | ---: | ---: |
| `embed` | {perf.embed_avg_ms:.2f} | {perf.embed_min_ms:.2f} | {perf.embed_max_ms:.2f} |
| `extract` | {perf.extract_avg_ms:.2f} | {perf.extract_min_ms:.2f} | {perf.extract_max_ms:.2f} |
| **Total embed + extract** | **{perf.total_avg_ms:.2f}** | — | — |

Target NFR-2 adalah **< {MAX_SECONDS:g} detik**; hasil terukur ±
**{perf.total_avg_ms / 1000.0:.3f} detik**, yaitu ±
**{MAX_SECONDS / max(perf.total_avg_ms / 1000.0, 1e-9):.0f}× lebih cepat**
dari target.

## 6. Bukti Visual (Tamper Map & Antarmuka)

{evidence_section}
## 7. Reproduksi

```bash
# Matriks uji + benchmark sebagai assertion otomatis
pytest tests/test_attack_matrix.py -v

# Seluruh suite
pytest

# Regenerasi laporan ini + bukti visual
python scripts/generate_report.py
```

Angka pada dokumen ini dapat berubah sedikit antar mesin (terutama waktu
eksekusi), tetapi **status kelulusan kriteria harus tetap sama**.

## 8. Batasan Sistem (PRD Bab 9)

1. **Fragile by design** — mengubah 1 bit LSB kanal R sudah cukup untuk
   memicu status `TAMPERED`. Ini fitur, bukan bug: sistem membuktikan
   integritas, bukan ketahanan terhadap kompresi.
2. **Lossy compression merusak watermark** — menyimpan ulang ke `.jpg`/`.webp`
   atau mengunggah ke platform yang mengompresi otomatis akan memicu *false
   tampered*. Aplikasi karena itu mewajibkan unduhan **PNG** (NFR-3).
3. **Bukan Perlindungan Copyright** — watermark tidak bertahan terhadap
   *resize*, *crop*, atau kompresi berat; sistem tidak dirancang untuk
   atribusi kepemilikan.
4. **Referensi watermark harus sama** — verifikasi membutuhkan logo referensi
   yang identik dengan saat embed (aplikasi menyediakan opsi "Referensi sesi
   Embed"). Tanpa referensi, sistem hanya dapat menampilkan watermark hasil
   ekstraksi mentah.
5. **Tamper localization 1:1** — karena 1 bit per piksel pada satu kanal,
   resolusi lokalisasi sama dengan resolusi piksel citra, tetapi sistem tidak
   dapat membedakan *jenis* manipulasi.
6. **Watermark tidak terlihat, bukan terenkripsi** — pola LSB dapat
   diekstraksi siapa pun yang mengetahui metode ini; tidak ada kunci rahasia.

## 9. Catatan

- Waktu eksekusi diukur pada mesin yang sama dengan pengujian; variasi
  antar mesin wajar terjadi.
- Untuk demo kelas, gunakan citra 1024×1024 agar tamper map terlihat jelas
  dan tetap jauh di bawah batas 2 detik.
- Tangkapan antarmuka pada Bab 6 memakai citra demo 512×512 dan kotak
  serangan default UI, sehingga angka BER-nya berbeda dari tabel matriks
  (status ASLI/TERMANIPULASI tetap sama).
"""
