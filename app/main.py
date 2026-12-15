"""VeriMark — antarmuka web Streamlit (Fase 5).

Tiga tab sesuai PRD Bab 4:
1. **Embed**           — unggah citra + logo, sisipkan watermark LSB, unduh PNG.
2. **Simulate Attack** — uji 4 skenario manipulasi, unduh hasil / kirim ke verifikasi.
3. **Verify**          — ekstraksi LSB, bandingkan referensi, tampilkan tamper map.

Seluruh hasil disimpan sebagai PNG ``bytes`` di ``st.session_state`` agar tetap
ada saat Streamlit me-render ulang halaman.
"""

from __future__ import annotations

import io
import sys
import time
from pathlib import Path

import numpy as np
import streamlit as st
from PIL import Image, UnidentifiedImageError

# Pastikan root proyek & folder app ada di sys.path, baik dijalankan via
# `streamlit run app/main.py` maupun `python app/main.py`.
ROOT = Path(__file__).resolve().parent.parent
APP_DIR = Path(__file__).resolve().parent
for _path in (ROOT, APP_DIR):
    if str(_path) not in sys.path:
        sys.path.insert(0, str(_path))

import theme  # noqa: E402  (import setelah sys.path diatur)
from core import embed, extract, prepare_watermark, psnr, verify  # noqa: E402
from core.attacks import apply_attack  # noqa: E402
from core.visualize import render_tamper_overlay  # noqa: E402

# --------------------------------------------------------------------------- #
# Konstanta
# --------------------------------------------------------------------------- #
ASSETS_DIR = ROOT / "assets"
SAMPLE_LOGO_PATH = ASSETS_DIR / "sample_logo.png"
UPLOAD_TYPES = ["png", "jpg", "jpeg", "bmp", "webp"]
LOSSY_SUFFIXES = (".jpg", ".jpeg", ".webp")
PNG_MIME = "image/png"

LOGO_SAMPLE = "Logo sampel VeriMark"
LOGO_UPLOAD = "Unggah logo sendiri"

SESSION_SOURCE = "Pakai citra dari sesi"
VERIFY_UPLOAD = "Unggah citra uji"

REF_SESSION = "Referensi sesi Embed"
REF_SAMPLE = "Logo sampel VeriMark"
REF_UPLOAD = "Unggah logo referensi"

ATTACK_LABELS = {
    "deletion": "Deletion — hapus / tutup area",
    "insertion": "Insertion — tempel objek baru",
    "brightness": "Brightness / Contrast — ubah global",
    "noise": "Noise — salt & pepper / Gaussian",
}
ATTACK_LABEL_TO_KIND = {label: kind for kind, label in ATTACK_LABELS.items()}

ATTACK_EXPECTATION = {
    "deletion": "Kerusakan watermark seharusnya terlokalisasi tepat di area kotak.",
    "insertion": "Kerusakan watermark seharusnya tepat pada objek yang ditempel.",
    "brightness": "Kerusakan watermark seharusnya menyebar global ke seluruh citra.",
    "noise": "Kerusakan watermark seharusnya tersebar acak di seluruh citra.",
}

SESSION_DEFAULTS: dict[str, object] = {
    # Hasil embed
    "embed_png": None,
    "embed_original_png": None,
    "embed_logo_png": None,
    "embed_ref_png": None,
    "embed_psnr": None,
    "embed_seconds": None,
    "embed_name": None,
    # Hasil serangan
    "attack_png": None,
    "attack_source_png": None,
    "attack_kind": None,
    "attack_name": None,
    "attack_seconds": None,
    "attack_changed": None,
    # Jembatan Simulate -> Verify
    "pending_verify_png": None,
    "pending_verify_name": None,
    # Hasil verifikasi
    "verify_skip": False,
    "verify_status": None,
    "verify_ber": None,
    "verify_damaged": None,
    "verify_total": None,
    "verify_overlay_png": None,
    "verify_extracted_png": None,
    "verify_ref_png": None,
    "verify_test_png": None,
    "verify_seconds": None,
    "verify_name": None,
    "verify_ref_label": None,
}

# Widget yang nilainya ikut dibersihkan saat sesi di-reset, agar opsi radio
# dinamis tidak menyimpan nilai yang sudah tidak tersedia.
SESSION_WIDGET_KEYS = (
    "embed_logo_mode",
    "embed_logo_file",
    "embed_image",
    "attack_source_mode",
    "attack_session_pick",
    "attack_upload",
    "attack_kind_choice",
    "verify_source_mode",
    "verify_session_pick",
    "verify_upload",
    "verify_ref_mode",
    "verify_ref_upload",
    "verify_skip_logo",
)


# --------------------------------------------------------------------------- #
# Utilitas citra & format
# --------------------------------------------------------------------------- #
def _init_state() -> None:
    for key, value in SESSION_DEFAULTS.items():
        if key not in st.session_state:
            st.session_state[key] = value


def _read_rgb(uploaded) -> np.ndarray:
    """Baca UploadedFile menjadi array RGB uint8 (H, W, 3)."""
    try:
        with Image.open(uploaded) as img:
            return np.asarray(img.convert("RGB"), dtype=np.uint8)
    except (UnidentifiedImageError, OSError, ValueError) as exc:
        raise ValueError("File tidak dapat dibaca sebagai citra. Coba PNG, JPG, atau BMP.") from exc


def _read_rgb_bytes(data: bytes) -> np.ndarray:
    with io.BytesIO(data) as buffer:
        with Image.open(buffer) as img:
            return np.asarray(img.convert("RGB"), dtype=np.uint8)


def _png_bytes(array: np.ndarray) -> bytes:
    """Encode array uint8 (RGB atau grayscale) menjadi PNG lossless."""
    buffer = io.BytesIO()
    Image.fromarray(np.asarray(array, dtype=np.uint8)).save(buffer, format="PNG")
    return buffer.getvalue()


def _mask_to_png(mask: np.ndarray) -> bytes:
    return _png_bytes((np.asarray(mask) > 0).astype(np.uint8) * 255)


def _mask_from_png(data: bytes) -> np.ndarray:
    with io.BytesIO(data) as buffer:
        with Image.open(buffer) as img:
            array = np.asarray(img.convert("L"), dtype=np.uint8)
    return (array > 127).astype(np.uint8)


def _sample_logo_rgb() -> np.ndarray:
    return _read_rgb_bytes(SAMPLE_LOGO_PATH.read_bytes())


def _hex_to_rgb(value: str) -> tuple[int, int, int]:
    raw = value.lstrip("#")
    return tuple(int(raw[i : i + 2], 16) for i in (0, 2, 4))  # type: ignore[return-value]


def _out_name(original: str | None, suffix: str) -> str:
    stem = Path(original).stem if original else "verimark"
    return f"{stem}{suffix}.png"


def _fmt_int(value: int | None) -> str:
    if value is None:
        return "—"
    return f"{value:,}".replace(",", ".")


def _fmt_psnr(value: float | None) -> tuple[str, str, str]:
    """Kembalikan (nilai, satuan, tone) untuk kartu metrik PSNR."""
    if value is None:
        return "—", "", ""
    if not np.isfinite(value):
        return "∞", "dB", "ok"
    return f"{value:.2f}", "dB", "ok" if value > 40 else "warn"


def _fmt_seconds(value: float | None) -> str:
    if value is None:
        return "—"
    if value < 1.0:
        return f"{value * 1000:.0f} ms"
    return f"{value:.2f} s"


def _session_sources() -> dict[str, tuple[bytes, str]]:
    """Citra yang tersedia dari sesi, terbaru lebih dulu."""
    sources: dict[str, tuple[bytes, str]] = {}
    if st.session_state.get("attack_png"):
        sources["Hasil serangan terbaru"] = (
            st.session_state["attack_png"],
            st.session_state.get("attack_name") or "serangan.png",
        )
    if st.session_state.get("embed_png"):
        sources["Citra ber-watermark (Embed)"] = (
            st.session_state["embed_png"],
            st.session_state.get("embed_name") or "embed.png",
        )
    return sources


def _load_source(mode: str, session_key: str, upload, sources) -> tuple[np.ndarray | None, str | None]:
    """Ambil citra dari sesi atau dari file upload."""
    if mode == SESSION_SOURCE:
        selected = st.session_state.get(session_key)
        if selected not in sources:
            selected = next(iter(sources), None)
        if selected is None:
            return None, None
        data, name = sources[selected]
        return _read_rgb_bytes(data), name
    if upload is None:
        return None, None
    return _read_rgb(upload), upload.name


# --------------------------------------------------------------------------- #
# Sidebar
# --------------------------------------------------------------------------- #
def _render_sidebar() -> None:
    with st.sidebar:
        st.markdown(
            """
            <div class="vm-sidebrand">
              <span class="mark" aria-hidden="true">◆</span>
              <div>
                <div class="wm">VeriMark</div>
                <div class="tag">Integritas Bukti Digital</div>
              </div>
            </div>
            """,
            unsafe_allow_html=True,
        )

        st.markdown("#### Cara kerja")
        st.markdown(
            "1. **Embed** — sisipkan watermark ke bit LSB kanal merah.\n"
            "2. **Simulasi** — uji empat skenario manipulasi.\n"
            "3. **Verifikasi** — ekstraksi LSB, hitung BER, lacak area rusak."
        )

        with st.expander("Detail metode"):
            st.markdown(
                "Logo dibinerisasi dengan **Otsu**, lalu disusun menjadi **pola "
                "*tiling*** seukuran citra. Satu bit watermark disisipkan per piksel "
                "ke LSB **kanal R**, sehingga perubahan intensitas maksimal ±1 "
                "(PSNR ±58 dB) dan lokasi manipulasi dapat dipetakan **per piksel**."
            )
            st.markdown(
                "Verifikasi membandingkan watermark hasil ekstraksi dengan pola "
                "referensi via **XOR**. Satu bit berbeda saja → status "
                "**TERMANIPULASI**."
            )

        st.markdown("#### Batasan sistem")
        st.warning(
            "Wajib disimpan sebagai **PNG**. Kompresi lossy (JPG/WebP) atau "
            "kompresi platform chat akan merusak LSB dan terdeteksi sebagai "
            "manipulasi — ini sifat *fragile watermarking*, bukan bug.",
            icon="⚠️",
        )

        st.markdown("#### Status sesi")
        st.markdown(
            theme.session_rows(
                [
                    ("Citra ber-watermark siap", bool(st.session_state.get("embed_png"))),
                    ("Hasil serangan siap", bool(st.session_state.get("attack_png"))),
                    ("Hasil verifikasi tersedia", bool(st.session_state.get("verify_status"))),
                ]
            ),
            unsafe_allow_html=True,
        )

        if st.button("Bersihkan sesi", width="stretch"):
            for key in list(SESSION_DEFAULTS) + list(SESSION_WIDGET_KEYS):
                st.session_state.pop(key, None)
            st.rerun()

        st.caption("VeriMark · Demo akademik fragile watermarking LSB")


# --------------------------------------------------------------------------- #
# Tab 1 — Embed
# --------------------------------------------------------------------------- #
def _render_embed_tab() -> None:
    theme.section(
        "01 · Registrasi",
        "Sisipkan watermark ke bukti digital",
        "Pilih citra dan logo. Logo dibinerisasi, di-tiling seukuran citra, lalu "
        "disisipkan ke bit Least Significant Bit pada kanal merah.",
    )

    controls, result = st.columns([1.0, 1.9], gap="large")

    with controls:
        with st.container(border=True):
            st.markdown("##### Citra & watermark")
            image_file = st.file_uploader(
                "Citra bukti digital",
                type=UPLOAD_TYPES,
                key="embed_image",
                help="Format yang didukung: PNG, JPG, JPEG, BMP, WebP.",
            )
            logo_mode = st.radio(
                "Sumber logo watermark",
                [LOGO_SAMPLE, LOGO_UPLOAD],
                key="embed_logo_mode",
                help="Logo hitam-putih dengan latar polos memberi pola paling jelas.",
            )
            logo_file = None
            if logo_mode == LOGO_UPLOAD:
                logo_file = st.file_uploader(
                    "Logo watermark",
                    type=UPLOAD_TYPES,
                    key="embed_logo_file",
                )

            run = st.button("Embed Watermark", type="primary", width="stretch")

        if run:
            if image_file is None:
                st.warning("Unggah citra bukti digital terlebih dahulu.")
            elif logo_mode == LOGO_UPLOAD and logo_file is None:
                st.warning("Unggah logo watermark atau pilih logo sampel.")
            else:
                try:
                    image = _read_rgb(image_file)
                    logo = _read_rgb(logo_file) if logo_file is not None else _sample_logo_rgb()
                    started = time.perf_counter()
                    wm_ref = prepare_watermark(logo, image.shape[:2])
                    watermarked = embed(image, wm_ref)
                    elapsed = time.perf_counter() - started

                    st.session_state["embed_png"] = _png_bytes(watermarked)
                    st.session_state["embed_original_png"] = _png_bytes(image)
                    st.session_state["embed_logo_png"] = _png_bytes(logo)
                    st.session_state["embed_ref_png"] = _mask_to_png(wm_ref)
                    st.session_state["embed_psnr"] = psnr(image, watermarked)
                    st.session_state["embed_seconds"] = elapsed
                    st.session_state["embed_name"] = image_file.name
                    # Arahkan tab berikutnya ke citra sesi yang baru dibuat.
                    st.session_state["attack_source_mode"] = SESSION_SOURCE
                    st.session_state["verify_source_mode"] = SESSION_SOURCE
                    st.toast("Watermark berhasil disisipkan.", icon="✅")
                except ValueError as exc:
                    st.error(str(exc))

    with result:
        if not st.session_state.get("embed_png"):
            st.markdown(
                theme.empty_state(
                    "🖼️",
                    "Belum ada citra ber-watermark",
                    "Unggah citra di panel kiri lalu klik Embed Watermark. "
                    "Hasilnya bisa langsung diunduh atau dipakai di tab Simulate Attack.",
                ),
                unsafe_allow_html=True,
            )
            return

        original = _read_rgb_bytes(st.session_state["embed_original_png"])
        watermarked = _read_rgb_bytes(st.session_state["embed_png"])

        col_a, col_b = st.columns(2)
        col_a.image(
            original,
            caption="Citra asli",
            width="stretch",
            alt="Pratinjau citra asli sebelum penyisipan watermark.",
        )
        col_b.image(
            watermarked,
            caption="Setelah embed — perbedaan tak kasat mata",
            width="stretch",
            alt="Pratinjau citra setelah disisipi watermark LSB.",
        )

        p_value, p_unit, p_tone = _fmt_psnr(st.session_state["embed_psnr"])
        height, width = watermarked.shape[:2]
        st.markdown(
            theme.metric_row(
                [
                    {
                        "label": "PSNR",
                        "value": p_value,
                        "unit": p_unit,
                        "hint": "Di atas 40 dB berarti tak terlihat mata.",
                        "tone": p_tone,
                    },
                    {
                        "label": "Waktu proses",
                        "value": _fmt_seconds(st.session_state["embed_seconds"]),
                        "hint": "Tiling + penyisipan LSB (vectorized).",
                    },
                    {
                        "label": "Resolusi",
                        "value": f"{width}×{height}",
                        "hint": f"{_fmt_int(width * height)} bit watermark.",
                    },
                ]
            ),
            unsafe_allow_html=True,
        )

        st.download_button(
            "Unduh PNG ber-watermark",
            data=st.session_state["embed_png"],
            file_name=_out_name(st.session_state.get("embed_name"), "_watermarked"),
            mime=PNG_MIME,
            type="primary",
            width="stretch",
        )
        st.caption("Jangan simpan ulang sebagai JPG/WebP — kompresi lossy merusak bit LSB.")

        with st.expander("Lihat pola watermark biner yang disisipkan"):
            logo_preview = _read_rgb_bytes(st.session_state["embed_logo_png"])
            ref_mask = _mask_from_png(st.session_state["embed_ref_png"])
            c1, c2 = st.columns([1, 2])
            c1.image(
                logo_preview,
                caption="Logo sumber",
                width="stretch",
                alt="Logo watermark sumber.",
            )
            c2.image(
                ref_mask * 255,
                caption="Pola tiling biner yang dipetakan ke kanal R",
                width="stretch",
                alt="Pola watermark biner hasil tiling.",
            )


# --------------------------------------------------------------------------- #
# Tab 2 — Simulate Attack
# --------------------------------------------------------------------------- #
def _attack_params_ui(kind: str, width: int, height: int) -> dict:
    """Render kontrol parameter sesuai jenis serangan, kembalikan kwargs."""
    params: dict = {}
    max_w = max(1, width)
    max_h = max(1, height)
    default_w = max(1, width // 3)
    default_h = max(1, height // 4)
    default_x = max(0, (width - default_w) // 2)
    default_y = max(0, (height - default_h) // 2)

    def box_controls(prefix: str) -> tuple[int, int, int, int]:
        c1, c2 = st.columns(2)
        x = c1.number_input(
            "X", min_value=0, max_value=max(0, max_w - 1), value=default_x, step=1, key=f"{prefix}_x"
        )
        y = c2.number_input(
            "Y", min_value=0, max_value=max(0, max_h - 1), value=default_y, step=1, key=f"{prefix}_y"
        )
        c3, c4 = st.columns(2)
        w = c3.number_input(
            "Lebar", min_value=1, max_value=max_w, value=min(default_w, max_w), step=1, key=f"{prefix}_w"
        )
        h = c4.number_input(
            "Tinggi", min_value=1, max_value=max_h, value=min(default_h, max_h), step=1, key=f"{prefix}_h"
        )
        return int(x), int(y), int(w), int(h)

    if kind == "deletion":
        params["box"] = box_controls("del")
        params["color"] = _hex_to_rgb(st.color_picker("Warna penutup", "#0b1020", key="del_color"))
    elif kind == "insertion":
        params["box"] = box_controls("ins")
        params["text"] = st.text_input("Label objek tempelan", value="INSERTED", key="ins_text")
        params["color"] = _hex_to_rgb(st.color_picker("Warna objek", "#dc2828", key="ins_color"))
        params["text_color"] = _hex_to_rgb(
            st.color_picker("Warna teks", "#ffffff", key="ins_text_color")
        )
    elif kind == "brightness":
        params["alpha"] = st.slider(
            "Kontras (alpha)", 0.5, 2.0, 1.5, 0.05, key="bright_alpha",
            help="1.0 = kontras tidak berubah.",
        )
        params["beta"] = st.slider(
            "Kecerahan (beta)", -100, 100, 25, 1, key="bright_beta",
            help="Nilai positif mencerahkan seluruh citra.",
        )
    elif kind == "noise":
        mode = st.selectbox(
            "Jenis noise", ["salt_pepper", "gaussian"], key="noise_mode",
            format_func=lambda v: "Salt & pepper" if v == "salt_pepper" else "Gaussian",
        )
        params["mode"] = mode
        params["amount"] = st.slider(
            "Intensitas", 0.01, 0.30, 0.05, 0.01, key="noise_amount",
            help="Untuk salt & pepper: proporsi piksel yang diubah.",
        )
        if mode == "gaussian":
            params["sigma"] = st.slider("Sigma Gaussian", 0.0, 80.0, 30.0, 1.0, key="noise_sigma")

    st.caption(ATTACK_EXPECTATION.get(kind, ""))
    return params


def _render_attack_tab() -> None:
    theme.section(
        "02 · Simulasi",
        "Uji ketahanan dengan manipulasi",
        "Jalankan empat skenario serangan pada citra ber-watermark. Bandingkan "
        "sebelum/sesudah, unduh untuk laporan, atau kirim langsung ke Verifikasi.",
    )

    sources = _session_sources()
    controls, result = st.columns([1.0, 1.9], gap="large")

    with controls:
        with st.container(border=True):
            st.markdown("##### Sumber citra")
            source_options = ([SESSION_SOURCE] if sources else []) + ["Unggah citra ber-watermark"]
            source_mode = st.radio(
                "Ambil citra dari", source_options, key="attack_source_mode", label_visibility="collapsed"
            )
            upload = None
            if source_mode == SESSION_SOURCE:
                st.selectbox(
                    "Citra sesi", list(sources.keys()), key="attack_session_pick"
                )
            else:
                upload = st.file_uploader(
                    "Citra ber-watermark", type=UPLOAD_TYPES, key="attack_upload"
                )

            source_image, _source_name = _load_source(
                source_mode, "attack_session_pick", upload, sources
            )
            if source_image is not None:
                height, width = source_image.shape[:2]
                st.caption(f"Resolusi aktif: **{width}×{height}** px")
            else:
                width = height = 512

            st.markdown("##### Jenis serangan")
            kind_label = st.radio(
                "Manipulasi",
                list(ATTACK_LABELS.values()),
                key="attack_kind_choice",
                label_visibility="collapsed",
            )
            kind = ATTACK_LABEL_TO_KIND[kind_label]
            params = _attack_params_ui(kind, width, height)

            run = st.button("Jalankan Serangan", type="primary", width="stretch")

        if run:
            if source_image is None:
                st.warning("Unggah atau pilih citra ber-watermark terlebih dahulu.")
            else:
                try:
                    started = time.perf_counter()
                    attacked = apply_attack(source_image, kind, **params)
                    elapsed = time.perf_counter() - started
                    changed = int(np.any(attacked != source_image, axis=2).sum())

                    st.session_state["attack_png"] = _png_bytes(attacked)
                    st.session_state["attack_source_png"] = _png_bytes(source_image)
                    st.session_state["attack_kind"] = kind
                    st.session_state["attack_name"] = _out_name(
                        _source_name, f"_{kind}"
                    )
                    st.session_state["attack_seconds"] = elapsed
                    st.session_state["attack_changed"] = changed
                    st.session_state["verify_source_mode"] = SESSION_SOURCE
                    st.session_state["verify_session_pick"] = "Hasil serangan terbaru"
                    st.toast("Serangan diterapkan.", icon="🧪")
                except ValueError as exc:
                    st.error(str(exc))

    with result:
        if not st.session_state.get("attack_png"):
            st.markdown(
                theme.empty_state(
                    "🧪",
                    "Belum ada hasil simulasi",
                    "Pilih sumber citra dan jenis serangan, lalu klik Jalankan Serangan. "
                    "Hasilnya bisa dikirim ke tab Verify untuk dilihat tamper map-nya.",
                ),
                unsafe_allow_html=True,
            )
            return

        before = _read_rgb_bytes(st.session_state["attack_source_png"])
        after = _read_rgb_bytes(st.session_state["attack_png"])
        kind = st.session_state.get("attack_kind")

        col_a, col_b = st.columns(2)
        col_a.image(
            before,
            caption="Sebelum serangan",
            width="stretch",
            alt="Citra ber-watermark sebelum serangan.",
        )
        col_b.image(
            after,
            caption=f"Setelah {ATTACK_LABELS.get(kind, kind)}",
            width="stretch",
            alt="Citra setelah disimulasikan serangan.",
        )

        st.markdown(
            theme.metric_row(
                [
                    {
                        "label": "Piksel berubah",
                        "value": _fmt_int(st.session_state["attack_changed"]),
                        "hint": "Perbedaan visual sebelum vs sesudah.",
                        "tone": "warn",
                    },
                    {
                        "label": "Waktu proses",
                        "value": _fmt_seconds(st.session_state["attack_seconds"]),
                        "hint": "Operasi langsung pada array NumPy.",
                    },
                    {
                        "label": "Skenario",
                        "value": (kind or "—").capitalize(),
                        "hint": ATTACK_EXPECTATION.get(kind, ""),
                    },
                ]
            ),
            unsafe_allow_html=True,
        )

        c1, c2 = st.columns(2)
        with c1:
            st.download_button(
                "Unduh citra termanipulasi",
                data=st.session_state["attack_png"],
                file_name=st.session_state.get("attack_name") or "serangan.png",
                mime=PNG_MIME,
                width="stretch",
            )
        with c2:
            if st.button("Kirim ke Verifikasi", type="primary", width="stretch"):
                st.session_state["pending_verify_png"] = st.session_state["attack_png"]
                st.session_state["pending_verify_name"] = st.session_state.get("attack_name")
                st.session_state["verify_source_mode"] = SESSION_SOURCE
                st.session_state["verify_session_pick"] = "Hasil serangan terbaru"
                st.toast("Citra dikirim ke tab Verify.", icon="➡️")

        st.caption("Buka tab **Verify** dan pilih sumber *Pakai citra dari sesi* untuk memeriksa hasil ini.")


# --------------------------------------------------------------------------- #
# Tab 3 — Verify
# --------------------------------------------------------------------------- #
def _resolve_reference(mode: str, image: np.ndarray, upload) -> tuple[np.ndarray, bytes, str]:
    """Bangun watermark referensi sesuai pilihan pengguna."""
    shape = image.shape[:2]

    if mode == REF_SESSION:
        ref_png = st.session_state.get("embed_ref_png")
        if ref_png:
            reference = _mask_from_png(ref_png)
            if reference.shape == shape:
                return reference, ref_png, "Referensi tersimpan dari sesi Embed"
        logo_png = st.session_state.get("embed_logo_png")
        if logo_png:
            reference = prepare_watermark(_read_rgb_bytes(logo_png), shape)
            return reference, _mask_to_png(reference), "Logo sesi Embed (di-tiling ulang)"
        raise ValueError(
            "Referensi sesi belum tersedia. Lakukan Embed terlebih dahulu atau pilih logo sampel."
        )

    if mode == REF_SAMPLE:
        reference = prepare_watermark(_sample_logo_rgb(), shape)
        return reference, _mask_to_png(reference), "Logo sampel VeriMark"

    if upload is None:
        raise ValueError("Unggah logo referensi terlebih dahulu.")
    reference = prepare_watermark(_read_rgb(upload), shape)
    return reference, _mask_to_png(reference), upload.name


def _render_verify_tab() -> None:
    theme.section(
        "03 · Verifikasi",
        "Periksa keaslian & lokasi manipulasi",
        "Watermark diekstraksi dari LSB kanal merah dan dibandingkan dengan pola "
        "referensi. Selisih satu bit pun menandai citra sebagai termanipulasi.",
    )

    sources = _session_sources()
    controls, result = st.columns([1.0, 1.9], gap="large")

    with controls:
        with st.container(border=True):
            st.markdown("##### Citra uji")
            source_options = ([SESSION_SOURCE] if sources else []) + [VERIFY_UPLOAD]
            source_mode = st.radio(
                "Sumber citra", source_options, key="verify_source_mode", label_visibility="collapsed"
            )
            upload = None
            if source_mode == SESSION_SOURCE:
                st.selectbox("Citra sesi", list(sources.keys()), key="verify_session_pick")
                if st.session_state.get("pending_verify_png"):
                    st.success("Citra terbaru dari Simulate Attack sudah tersedia.", icon="➡️")
            else:
                upload = st.file_uploader(
                    "Citra uji (PNG/BMP disarankan)", type=UPLOAD_TYPES, key="verify_upload"
                )
                if upload is not None and Path(upload.name).suffix.lower() in LOSSY_SUFFIXES:
                    st.warning(
                        f"`{upload.name}` berformat lossy. Kompresi saja sudah mengubah LSB, "
                        "sehingga citra akan terdeteksi termanipulasi.",
                        icon="⚠️",
                    )

            st.markdown("##### Watermark referensi")
            ref_options: list[str] = []
            if st.session_state.get("embed_ref_png") or st.session_state.get("embed_logo_png"):
                ref_options.append(REF_SESSION)
            ref_options += [REF_SAMPLE, REF_UPLOAD]
            ref_mode = st.radio(
                "Referensi", ref_options, key="verify_ref_mode", label_visibility="collapsed"
            )
            ref_upload = None
            if ref_mode == REF_UPLOAD:
                ref_upload = st.file_uploader(
                    "Logo referensi", type=UPLOAD_TYPES, key="verify_ref_upload"
                )

            skip_logo = st.checkbox(
                "Verifikasi tanpa logo referensi",
                key="verify_skip_logo",
                help="Hanya menampilkan pola LSB yang terekstraksi, tanpa menghitung BER.",
            )

            run = st.button("Verifikasi Integritas", type="primary", width="stretch")

        if run:
            try:
                test_image, test_name = _load_source(
                    source_mode, "verify_session_pick", upload, sources
                )
                if test_image is None:
                    raise ValueError("Unggah atau pilih citra uji terlebih dahulu.")

                started = time.perf_counter()
                if skip_logo:
                    wm_extracted = extract(test_image)
                    elapsed = time.perf_counter() - started
                    st.session_state.update(
                        {
                            "verify_skip": True,
                            "verify_status": None,
                            "verify_ber": None,
                            "verify_damaged": None,
                            "verify_total": int(wm_extracted.size),
                            "verify_overlay_png": None,
                            "verify_extracted_png": _mask_to_png(wm_extracted),
                            "verify_ref_png": None,
                            "verify_test_png": _png_bytes(test_image),
                            "verify_seconds": elapsed,
                            "verify_name": test_name,
                            "verify_ref_label": "Tanpa referensi",
                        }
                    )
                else:
                    wm_ref, ref_png, ref_label = _resolve_reference(ref_mode, test_image, ref_upload)
                    verification = verify(test_image, wm_ref)
                    overlay = render_tamper_overlay(test_image, verification.xor_map)
                    elapsed = time.perf_counter() - started
                    st.session_state.update(
                        {
                            "verify_skip": False,
                            "verify_status": verification.status,
                            "verify_ber": verification.ber,
                            "verify_damaged": int(verification.xor_map.sum()),
                            "verify_total": int(verification.xor_map.size),
                            "verify_overlay_png": _png_bytes(overlay),
                            "verify_extracted_png": _mask_to_png(verification.wm_extracted),
                            "verify_ref_png": ref_png,
                            "verify_test_png": _png_bytes(test_image),
                            "verify_seconds": elapsed,
                            "verify_name": test_name,
                            "verify_ref_label": ref_label,
                        }
                    )
                st.toast("Verifikasi selesai.", icon="🔎")
            except ValueError as exc:
                st.error(str(exc))

    with result:
        if st.session_state.get("verify_skip") and st.session_state.get("verify_extracted_png"):
            _render_raw_extraction()
            return

        if not st.session_state.get("verify_status"):
            st.markdown(
                theme.empty_state(
                    "🔎",
                    "Belum ada hasil verifikasi",
                    "Pilih citra uji dan referensi, lalu klik Verifikasi Integritas. "
                    "Alur tercepat: Embed → Simulate Attack → Kirim ke Verifikasi.",
                ),
                unsafe_allow_html=True,
            )
            return

        _render_verification_result()


def _render_raw_extraction() -> None:
    st.markdown(
        theme.status_badge(
            True,
            "POLA LSB TEREKSTRAKSI",
            "Mode tanpa referensi — tidak ada perbandingan BER. Periksa apakah pola "
            "watermark tampak utuh atau rusak pada area tertentu.",
            tone="info",
        ),
        unsafe_allow_html=True,
    )
    col_a, col_b = st.columns(2)
    col_a.image(
        _read_rgb_bytes(st.session_state["verify_test_png"]),
        caption="Citra uji",
        width="stretch",
        alt="Citra yang diperiksa.",
    )
    col_b.image(
        _mask_from_png(st.session_state["verify_extracted_png"]) * 255,
        caption="Pola watermark hasil ekstraksi",
        width="stretch",
        alt="Pola bit LSB yang diekstraksi dari citra uji.",
    )
    st.markdown(
        theme.metric_row(
            [
                {
                    "label": "Total bit",
                    "value": _fmt_int(st.session_state["verify_total"]),
                    "hint": "Satu bit per piksel kanal merah.",
                },
                {
                    "label": "Waktu ekstraksi",
                    "value": _fmt_seconds(st.session_state["verify_seconds"]),
                    "hint": "Operasi bitwise vectorized.",
                },
                {
                    "label": "Sumber",
                    "value": "Sesi" if st.session_state.get("verify_name") else "Unggahan",
                    "hint": st.session_state.get("verify_name") or "—",
                },
            ]
        ),
        unsafe_allow_html=True,
    )
    st.info(
        "Nonaktifkan opsi **Verifikasi tanpa logo referensi** untuk menghitung "
        "BER dan menampilkan tamper map.",
        icon="ℹ️",
    )


def _render_verification_result() -> None:
    verified = st.session_state["verify_status"] == "VERIFIED"
    ber = float(st.session_state["verify_ber"] or 0.0)
    damaged = int(st.session_state["verify_damaged"] or 0)
    total = int(st.session_state["verify_total"] or 0)
    name = st.session_state.get("verify_name") or "citra uji"

    if verified:
        title = "ASLI — Verified"
        subtitle = f"Watermark utuh 100% pada {name}. Tidak ada bit yang berubah dari referensi."
    else:
        title = "TERMANIPULASI — Tampered"
        subtitle = (
            f"{_fmt_int(damaged)} dari {_fmt_int(total)} piksel ({ber:.3f}%) berbeda dari "
            f"referensi pada {name}. Area rusak ditandai merah pada tamper map."
        )

    st.markdown(theme.status_badge(verified, title, subtitle), unsafe_allow_html=True)

    ref_label = st.session_state.get("verify_ref_label") or ""
    if ref_label.startswith("Referensi"):
        ref_value = "Sesi"
    elif "sampel" in ref_label.lower():
        ref_value = "Sampel"
    else:
        ref_value = "Unggahan"

    st.markdown(
        theme.metric_row(
            [
                {
                    "label": "Tamper rate / BER",
                    "value": f"{ber:.3f}",
                    "unit": "%",
                    "hint": "0% berarti seluruh bit watermark cocok.",
                    "tone": "ok" if verified else "bad",
                },
                {
                    "label": "Piksel rusak",
                    "value": _fmt_int(damaged),
                    "hint": f"dari {_fmt_int(total)} bit watermark.",
                    "tone": "ok" if verified else "bad",
                },
                {
                    "label": "Waktu verifikasi",
                    "value": _fmt_seconds(st.session_state["verify_seconds"]),
                    "hint": "Ekstraksi + XOR + render overlay.",
                },
                {
                    "label": "Referensi",
                    "value": ref_value,
                    "hint": ref_label or "—",
                },
            ]
        ),
        unsafe_allow_html=True,
    )

    col_a, col_b, col_c = st.columns(3)
    col_a.image(
        _mask_from_png(st.session_state["verify_ref_png"]) * 255,
        caption="Watermark referensi",
        width="stretch",
        alt="Pola watermark referensi untuk perbandingan.",
    )
    col_b.image(
        _mask_from_png(st.session_state["verify_extracted_png"]) * 255,
        caption="Watermark terekstraksi",
        width="stretch",
        alt="Pola watermark yang diekstraksi dari citra uji.",
    )
    col_c.image(
        _read_rgb_bytes(st.session_state["verify_overlay_png"]),
        caption="Tamper map (merah = rusak)",
        width="stretch",
        alt="Citra uji dengan overlay merah pada piksel yang berubah.",
    )

    st.download_button(
        "Unduh tamper map PNG",
        data=st.session_state["verify_overlay_png"],
        file_name=_out_name(st.session_state.get("verify_name"), "_tamper_map"),
        mime=PNG_MIME,
        width="stretch",
    )

    if not verified:
        st.caption(
            "Pola referensi dan hasil ekstraksi dapat dibandingkan berdampingan: "
            "area yang tampak berbeda adalah lokasi manipulasi."
        )


# --------------------------------------------------------------------------- #
# Footer & bootstrap
# --------------------------------------------------------------------------- #
def _render_footer() -> None:
    st.markdown(
        """
        <div class="vm-footer">
          <span>VeriMark · <code>fragile watermarking</code> LSB kanal R</span>
          <span>Ekspor wajib <code>.png</code> · demo akademik</span>
        </div>
        """,
        unsafe_allow_html=True,
    )


def main() -> None:
    st.set_page_config(
        page_title="VeriMark — Integritas Bukti Digital",
        page_icon="🛡️",
        layout="wide",
        initial_sidebar_state="expanded",
    )
    theme.inject_theme()
    _init_state()
    _render_sidebar()
    theme.hero()

    tab_embed, tab_attack, tab_verify = st.tabs(["Embed", "Simulate Attack", "Verify"])
    with tab_embed:
        _render_embed_tab()
    with tab_attack:
        _render_attack_tab()
    with tab_verify:
        _render_verify_tab()

    _render_footer()


if __name__ == "__main__":
    main()
