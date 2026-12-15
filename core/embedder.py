"""Watermark Embedder — tiling watermark biner & penyisipan LSB kanal R.

Menangani FR-01.2, FR-01.3, FR-02.2. Implementasi penuh di Fase 1.
"""

import numpy as np


def prepare_watermark(logo: np.ndarray, target_shape: tuple[int, int]) -> np.ndarray:
    """Binarisasi + resize + tiling logo watermark hingga (H, W).

    Parameters
    ----------
    logo:
        Citra logo sumber (grayscale atau RGB), dtype bebas.
    target_shape:
        ``(H, W)`` citra target.

    Returns
    -------
    np.ndarray
        Watermark biner ``uint8`` shape ``(H, W)`` nilai ``{0, 1}``.
        Anchor tiling kiri-atas; tile tepi boleh terpotong.

    Raises
    ------
    NotImplementedError
        Diimplementasikan pada Fase 1.
    """
    raise NotImplementedError("Fase 1: tiling + binarisasi Otsu")


def embed(image: np.ndarray, wm: np.ndarray) -> np.ndarray:
    """Sisipkan watermark biner ke bit LSB kanal R setiap piksel.

    Parameters
    ----------
    image:
        Citra RGB ``uint8`` shape ``(H, W, 3)``.
    wm:
        Watermark biner ``uint8`` shape ``(H, W)`` nilai ``{0, 1}``.

    Returns
    -------
    np.ndarray
        Citra ber-watermark ``uint8`` shape ``(H, W, 3)`` — hanya kanal R
        yang berubah (LSB di-nol-kan lalu di-OR dengan bit watermark).

    Raises
    ------
    NotImplementedError
        Diimplementasikan pada Fase 1.
    """
    raise NotImplementedError("Fase 1: embed LSB vektor")


def extract(image: np.ndarray) -> np.ndarray:
    """Ekstrak bit LSB kanal R menjadi watermark biner ``(H, W)`` ``{0, 1}``.

    Raises
    ------
    NotImplementedError
        Diimplementasikan pada Fase 1.
    """
    raise NotImplementedError("Fase 1: extract LSB vektor")
