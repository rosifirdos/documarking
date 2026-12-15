"""Attack Simulator — 4 skenario manipulasi citra ber-watermark.

Menangani FR-03.1. Implementasi Fase 3 (modular — hanya bergantung pada
konvensi array RGB uint8 (H, W, 3) dari kontrak Fase 0).
"""

from collections.abc import Callable

import cv2
import numpy as np

# Jenis serangan yang didukung dispatcher apply_attack().
ATTACK_KINDS: tuple[str, ...] = ("deletion", "insertion", "brightness", "noise")


def _validate_rgb_image(image: np.ndarray) -> np.ndarray:
    """Validasi citra RGB uint8 (H, W, 3) dan kembalikan salinan baru."""
    if not isinstance(image, np.ndarray):
        raise TypeError(f"Citra harus berupa numpy.ndarray, bukan {type(image).__name__}")
    if image.ndim != 3 or image.shape[2] != 3:
        raise ValueError(f"Citra harus berbentuk (H, W, 3), bukan {image.shape}")
    if image.dtype != np.uint8:
        raise ValueError(f"Citra harus bertipe uint8, bukan {image.dtype}")
    return image.copy()


def _resolve_box(
    shape: tuple[int, int, int],
    box: tuple[int, int, int, int] | None,
) -> tuple[int, int, int, int]:
    """Konversi ``(x, y, w, h)`` menjadi ``(x1, y1, x2, y2)`` ter-klip ke batas citra."""
    height, width = shape[:2]
    if box is None:
        x = width // 4
        y = height // 4
        w = max(1, width // 2)
        h = max(1, height // 2)
    else:
        if len(box) != 4:
            raise ValueError(f"box harus berupa 4-tuple (x, y, w, h), bukan {box!r}")
        x, y, w, h = (int(v) for v in box)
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
    """Hapus/tutupi area persegi panjang ``(x, y, w, h)`` dengan warna solid."""
    out = _validate_rgb_image(image)
    x1, y1, x2, y2 = _resolve_box(out.shape, box)
    if x2 > x1 and y2 > y1:
        # cv2.rectangle inklusif di kedua titik sudut, sehingga dikurangi 1 agar tepat [x1:x2, y1:y2].
        cv2.rectangle(out, (x1, y1), (x2 - 1, y2 - 1), color, thickness=-1)
    return out


def attack_insertion(
    image: np.ndarray,
    box: tuple[int, int, int, int] | None = None,
    roi: np.ndarray | None = None,
    text: str = "INSERTED",
    color: tuple[int, int, int] = (220, 40, 40),
    text_color: tuple[int, int, int] = (255, 255, 255),
) -> np.ndarray:
    """Sisipkan objek baru (ROI citra lain atau kotak berlabel teks) pada ``box``."""
    out = _validate_rgb_image(image)
    x1, y1, x2, y2 = _resolve_box(out.shape, box)
    box_w, box_h = x2 - x1, y2 - y1
    if box_w == 0 or box_h == 0:
        return out

    if roi is not None:
        roi_arr = _validate_rgb_image(roi)
        if roi_arr.shape[:2] != (box_h, box_w):
            roi_arr = cv2.resize(roi_arr, (box_w, box_h), interpolation=cv2.INTER_NEAREST)
        out[y1:y2, x1:x2] = roi_arr
        return out

    patch = out[y1:y2, x1:x2]
    cv2.rectangle(patch, (0, 0), (box_w - 1, box_h - 1), color, thickness=-1)
    if text:
        font = cv2.FONT_HERSHEY_SIMPLEX
        scale = max(0.35, min(box_w, box_h) / 140.0)
        thickness = max(1, int(round(scale * 2)))
        (tw, th), _ = cv2.getTextSize(text, font, scale, thickness)
        tx = max(2, (box_w - tw) // 2)
        ty = min(box_h - 2, max(th + 2, (box_h + th) // 2))
        cv2.putText(patch, text, (tx, ty), font, scale, text_color, thickness, cv2.LINE_AA)
    return out


def attack_brightness(
    image: np.ndarray,
    alpha: float = 1.5,
    beta: float = 25.0,
) -> np.ndarray:
    """Ubah kontras (``alpha``) dan kecerahan (``beta``) secara global."""
    out = _validate_rgb_image(image)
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
    """Tambahkan noise ``salt_pepper`` atau ``gaussian`` secara acak/global."""
    out = _validate_rgb_image(image)
    if not 0.0 <= amount <= 1.0:
        raise ValueError(f"amount harus berada di rentang [0.0, 1.0], bukan {amount}")

    rng = np.random.default_rng(seed)
    mode_norm = mode.strip().lower()

    if mode_norm == "salt_pepper":
        if amount == 0.0:
            return out
        mask = rng.random(out.shape[:2]) < amount
        is_salt = rng.random(out.shape[:2]) < 0.5
        out[mask & is_salt] = 255
        out[mask & ~is_salt] = 0
        return out

    if mode_norm == "gaussian":
        std = float(sigma) if sigma is not None else (0.0 if amount == 0.0 else max(1.0, amount * 255.0))
        if std < 0:
            raise ValueError(f"sigma tidak boleh negatif: {std}")
        if std == 0.0:
            return out
        noise = rng.normal(0.0, std, size=out.shape).round().astype(np.int16)
        return cv2.add(out, noise, dtype=cv2.CV_8U)

    raise ValueError(f"Mode noise tidak dikenal: {mode!r} (gunakan 'salt_pepper' atau 'gaussian')")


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
        - ``noise``: ``mode`` (``"salt_pepper"`` | ``"gaussian"``), ``amount`` (0.0–1.0), ``sigma``, ``seed``

    Returns
    -------
    np.ndarray
        Citra termanipulasi ``uint8`` ``(H, W, 3)``. Tanpa re-encode JPEG.
    """
    kind_norm = kind.strip().lower()
    if kind_norm not in _ATTACK_DISPATCH:
        raise ValueError(f"Jenis serangan tidak dikenal: {kind!r}. Pilih dari {ATTACK_KINDS}")
    return _ATTACK_DISPATCH[kind_norm](image, **params)
