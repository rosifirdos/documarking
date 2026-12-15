"""Attack Simulator — 4 skenario manipulasi citra ber-watermark.

Menangani FR-03.1. Implementasi Fase 3 (modular — hanya bergantung pada
konvensi array RGB uint8 (H, W, 3) dari kontrak Fase 0).
"""

from collections.abc import Callable

import cv2
import numpy as np

# Jenis serangan yang didukung dispatcher apply_attack().
ATTACK_KINDS: tuple[str, ...] = ("deletion", "insertion", "brightness", "noise")

# Default brightness/contrast sengaja cukup kuat agar mayoritas LSB kanal R
# berubah (BER ±66% pada citra 128x128 ber-watermark) sesuai DoD Fase 3.
# Konsekuensinya efek visualnya mencolok — bukan bug. Slider UI tetap boleh
# memakai rentang lebih halus selama BER tetap > 50%.
BRIGHTNESS_DEFAULT_ALPHA: float = 1.5
BRIGHTNESS_DEFAULT_BETA: float = 25.0


def _require_rgb_image(image: np.ndarray, name: str = "Citra") -> None:
    """Validasi citra RGB uint8 (H, W, 3) tanpa menyalinnya."""
    if not isinstance(image, np.ndarray):
        raise TypeError(f"{name} harus berupa numpy.ndarray, bukan {type(image).__name__}")
    if image.ndim != 3 or image.shape[2] != 3:
        raise ValueError(f"{name} harus berbentuk (H, W, 3), bukan {image.shape}")
    if image.dtype != np.uint8:
        raise ValueError(f"{name} harus bertipe uint8, bukan {image.dtype}")


def _copy_rgb_image(image: np.ndarray, name: str = "Citra") -> np.ndarray:
    """Validasi citra RGB uint8 (H, W, 3) dan kembalikan salinan baru."""
    _require_rgb_image(image, name)
    return image.copy()


def _validate_color(color: object, name: str = "color") -> tuple[int, int, int]:
    """Validasi warna RGB ``(r, g, b)`` dengan tiap kanal 0–255."""
    try:
        values = tuple(int(v) for v in color)  # type: ignore[union-attr]
    except (TypeError, ValueError) as exc:
        raise ValueError(f"{name} harus berupa 3 nilai integer RGB, bukan {color!r}") from exc
    if len(values) != 3:
        raise ValueError(f"{name} harus berisi 3 nilai RGB, bukan {len(values)}: {color!r}")
    if any(not 0 <= v <= 255 for v in values):
        raise ValueError(f"Nilai {name} harus berada di rentang 0–255: {color!r}")
    return values  # type: ignore[return-value]


def _resolve_box(
    shape: tuple[int, ...],
    box: object,
) -> tuple[int, int, int, int]:
    """Konversi ``(x, y, w, h)`` menjadi ``(x1, y1, x2, y2)`` ter-klip ke batas citra."""
    height, width = shape[:2]
    if box is None:
        x = width // 4
        y = height // 4
        w = max(1, width // 2)
        h = max(1, height // 2)
    else:
        try:
            values = tuple(int(v) for v in box)  # type: ignore[union-attr]
        except (TypeError, ValueError) as exc:
            raise ValueError(f"box harus berupa 4-tuple (x, y, w, h), bukan {box!r}") from exc
        if len(values) != 4:
            raise ValueError(f"box harus berisi 4 nilai (x, y, w, h), bukan {len(values)}: {box!r}")
        x, y, w, h = values
        if w < 0 or h < 0:
            raise ValueError(f"Lebar dan tinggi box tidak boleh negatif: w={w}, h={h}")

    x1 = max(0, min(width, x))
    y1 = max(0, min(height, y))
    x2 = max(x1, min(width, x + w))
    y2 = max(y1, min(height, y + h))
    return x1, y1, x2, y2


def attack_deletion(
    image: np.ndarray,
    box: tuple[int, int, int, int] | None = None,
    color: tuple[int, int, int] = (0, 0, 0),
) -> np.ndarray:
    """Hapus/tutupi area persegi panjang ``(x, y, w, h)`` dengan warna solid.

    ``box=None`` memakai area tengah (seperempat ukuran citra). ``color``
    mengikuti urutan RGB karena array core tidak dikonversi ke BGR.
    """
    out = _copy_rgb_image(image)
    rgb = _validate_color(color)
    x1, y1, x2, y2 = _resolve_box(out.shape, box)
    if x2 > x1 and y2 > y1:
        # cv2.rectangle inklusif di kedua titik sudut; kurangi 1 agar tepat [x1:x2, y1:y2].
        cv2.rectangle(out, (x1, y1), (x2 - 1, y2 - 1), rgb, thickness=-1)
    return out


def attack_insertion(
    image: np.ndarray,
    box: tuple[int, int, int, int] | None = None,
    roi: np.ndarray | None = None,
    text: str = "INSERTED",
    color: tuple[int, int, int] = (220, 40, 40),
    text_color: tuple[int, int, int] = (255, 255, 255),
) -> np.ndarray:
    """Sisipkan objek baru (ROI citra lain atau kotak berlabel teks) pada ``box``.

    Bila ``roi`` diberikan, ROI di-resize ke ukuran ``box`` lalu ditempel;
    selain itu digambar kotak solid ``color`` beserta teks ``text`` berwarna
    ``text_color``. Semua warna mengikuti urutan RGB.
    """
    out = _copy_rgb_image(image)
    x1, y1, x2, y2 = _resolve_box(out.shape, box)
    box_w, box_h = x2 - x1, y2 - y1
    if box_w == 0 or box_h == 0:
        return out

    if roi is not None:
        _require_rgb_image(roi, name="roi")
        roi_arr = roi
        if roi_arr.shape[:2] != (box_h, box_w):
            roi_arr = cv2.resize(roi_arr, (box_w, box_h), interpolation=cv2.INTER_NEAREST)
        out[y1:y2, x1:x2] = roi_arr
        return out

    rgb = _validate_color(color)
    rgb_text = _validate_color(text_color, name="text_color")

    patch = out[y1:y2, x1:x2]
    cv2.rectangle(patch, (0, 0), (box_w - 1, box_h - 1), rgb, thickness=-1)
    if text:
        font = cv2.FONT_HERSHEY_SIMPLEX
        scale = max(0.35, min(box_w, box_h) / 140.0)
        thickness = max(1, int(round(scale * 2)))
        (tw, th), _ = cv2.getTextSize(text, font, scale, thickness)
        tx = max(2, (box_w - tw) // 2)
        ty = min(box_h - 2, max(th + 2, (box_h + th) // 2))
        cv2.putText(patch, text, (tx, ty), font, scale, rgb_text, thickness, cv2.LINE_AA)
    return out


def attack_brightness(
    image: np.ndarray,
    alpha: float = BRIGHTNESS_DEFAULT_ALPHA,
    beta: float = BRIGHTNESS_DEFAULT_BETA,
) -> np.ndarray:
    """Ubah kontras (``alpha``) dan kecerahan (``beta``) secara global.

    Default dikalibrasi agar mayoritas LSB kanal R berubah (DoD Fase 3),
    sehingga hasilnya terlihat cukup mencolok. Rentang slider UI yang
    disarankan: ``alpha`` 0.5–2.0 dan ``beta`` −100..100.
    """
    out = _copy_rgb_image(image)
    if not np.isfinite(alpha) or not np.isfinite(beta):
        raise ValueError(f"alpha dan beta harus berupa angka berhingga: alpha={alpha}, beta={beta}")
    if alpha < 0:
        raise ValueError(f"alpha tidak boleh negatif: {alpha}")
    return cv2.convertScaleAbs(out, alpha=float(alpha), beta=float(beta))


def attack_noise(
    image: np.ndarray,
    mode: str = "salt_pepper",
    amount: float = 0.05,
    sigma: float | None = None,
    seed: int | None = None,
) -> np.ndarray:
    """Tambahkan noise ``salt_pepper`` atau ``gaussian`` secara acak/global.

    Parameters
    ----------
    mode:
        ``"salt_pepper"`` (default) atau ``"gaussian"``.
    amount:
        Intensitas 0.0–1.0.
        - ``salt_pepper``: proporsi piksel yang diubah menjadi hitam/putih.
        - ``gaussian``: dipakai sebagai *fallback* ``sigma = amount × 255``
          bila ``sigma`` tidak diberikan.
    sigma:
        Standar deviasi noise Gaussian (dalam satuan intensitas 0–255). Bila
        diberikan, nilai ini menimpa pemetaan dari ``amount``. Hanya berlaku
        untuk mode ``"gaussian"``.
    seed:
        Seed RNG agar hasil reproducible.
    """
    out = _copy_rgb_image(image)
    mode_norm = mode.strip().lower()
    if mode_norm not in ("salt_pepper", "gaussian"):
        raise ValueError(
            f"Mode noise tidak dikenal: {mode!r} (gunakan 'salt_pepper' atau 'gaussian')"
        )
    if not np.isfinite(amount) or not 0.0 <= amount <= 1.0:
        raise ValueError(f"amount harus berada di rentang [0.0, 1.0], bukan {amount}")

    if mode_norm == "salt_pepper":
        if sigma is not None:
            raise ValueError("sigma hanya berlaku untuk mode noise 'gaussian'")
        if amount == 0.0:
            return out
        rng = np.random.default_rng(seed)
        mask = rng.random(out.shape[:2]) < amount
        is_salt = rng.random(out.shape[:2]) < 0.5
        out[mask & is_salt] = 255
        out[mask & ~is_salt] = 0
        return out

    if sigma is not None and (not np.isfinite(sigma) or sigma < 0):
        raise ValueError(f"sigma harus berupa angka berhingga >= 0, bukan {sigma}")
    if sigma is not None:
        std = float(sigma)
    else:
        std = 0.0 if amount == 0.0 else max(1.0, amount * 255.0)
    if std == 0.0:
        return out
    rng = np.random.default_rng(seed)
    noise = rng.normal(0.0, std, size=out.shape).round().astype(np.int16)
    return cv2.add(out, noise, dtype=cv2.CV_8U)


_ATTACK_DISPATCH: dict[str, Callable[..., np.ndarray]] = {
    "deletion": attack_deletion,
    "insertion": attack_insertion,
    "brightness": attack_brightness,
    "noise": attack_noise,
}


def apply_attack(image: np.ndarray, kind: str, **params) -> np.ndarray:
    """Jalankan serangan manipulasi pada citra ber-watermark.

    Parameters
    ----------
    image:
        Citra RGB ``uint8`` ``(H, W, 3)``.
    kind:
        Salah satu dari ``ATTACK_KINDS``:
        ``"deletion"`` | ``"insertion"`` | ``"brightness"`` | ``"noise"``.
    **params:
        Parameter serangan sesuai jenisnya:
        - ``deletion``: ``box=(x, y, w, h)``, ``color=(r, g, b)``
        - ``insertion``: ``box=(x, y, w, h)``, ``roi``, ``text``, ``color``, ``text_color``
        - ``brightness``: ``alpha`` (default 1.5), ``beta`` (default 25.0)
        - ``noise``: ``mode`` (``"salt_pepper"`` | ``"gaussian"``), ``amount`` (0.0–1.0),
          ``sigma`` (khusus Gaussian), ``seed``

    Returns
    -------
    np.ndarray
        Citra termanipulasi ``uint8`` ``(H, W, 3)``. Tanpa re-encode JPEG.

    Raises
    ------
    ValueError
        Jenis serangan atau parameter tidak valid.
    """
    kind_norm = kind.strip().lower()
    if kind_norm not in _ATTACK_DISPATCH:
        raise ValueError(f"Jenis serangan tidak dikenal: {kind!r}. Pilih dari {ATTACK_KINDS}")
    return _ATTACK_DISPATCH[kind_norm](image, **params)
