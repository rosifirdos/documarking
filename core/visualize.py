"""Visualisasi — tamper map overlay merah pada area watermark yang rusak.

Menangani FR-02.5 (Fase 4). Input hanya ``(citra, xor_map)`` hasil Fase 2,
sehingga modul ini independen dari implementasi attack simulator.
"""

import cv2
import numpy as np

from core.embedder import _validate_image

# Warna overlay merah dalam urutan RGB (sesuai konvensi core).
RED_RGB: tuple[int, int, int] = (255, 0, 0)
DEFAULT_ALPHA = 0.4


def _validate_xor_map(xor_map: np.ndarray, shape: tuple[int, int]) -> np.ndarray:
    """Validasi peta error: (H, W) bernilai {0, 1} terhadap citra uji."""
    mask = np.asarray(xor_map)
    if mask.ndim != 2:
        raise ValueError(f"xor_map harus (H, W); diterima {mask.shape}.")
    if mask.shape != shape:
        raise ValueError(f"Shape xor_map {mask.shape} != shape citra {shape}.")
    if mask.size and not np.all((mask == 0) | (mask == 1)):
        raise ValueError("xor_map harus bernilai {0, 1}.")
    return (mask == 1).astype(bool)


def render_tamper_overlay(
    image: np.ndarray,
    xor_map: np.ndarray,
    alpha: float = DEFAULT_ALPHA,
) -> np.ndarray:
    """Beri overlay merah semi-transparan pada piksel yang terdeteksi rusak.

    Piksel dengan ``xor_map == 1`` di-blend dengan merah pekat:
    ``out = (1 - alpha)·image + alpha·merah``. Piksel lain tidak berubah
    sama sekali, sehingga lokasi manipulasi terlihat presisi di atas citra.

    Parameters
    ----------
    image:
        Citra uji RGB ``uint8`` ``(H, W, 3)``.
    xor_map:
        Peta bit error ``(H, W)``: 1 = piksel berbeda dari referensi.
    alpha:
        Intensitas overlay 0.0–1.0 (default 0.4 sesuai plan).

    Returns
    -------
    np.ndarray
        Citra dengan overlay ``uint8`` ``(H, W, 3)`` (RGB).
        Citra input tidak dimutasi.
    """
    img = _validate_image(image, name="image")
    mask = _validate_xor_map(xor_map, img.shape[:2])

    if not 0.0 <= float(alpha) <= 1.0:
        raise ValueError(f"alpha harus di rentang 0.0–1.0; diterima {alpha!r}.")

    out = img.copy()
    if not mask.any():
        return out

    # Lapisan merah solid seukuran citra, lalu blend hanya di area mask.
    red_layer = np.zeros_like(img)
    red_layer[:] = np.asarray(RED_RGB, dtype=np.uint8)
    blended = cv2.addWeighted(img, 1.0 - float(alpha), red_layer, float(alpha), 0.0)
    out[mask] = blended[mask]
    return out
