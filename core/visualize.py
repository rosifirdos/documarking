"""Visualisasi — tamper map overlay merah pada area watermark yang rusak.

Menangani FR-02.5. Implementasi penuh di Fase 4 (modular — hanya butuh
kontrak ``xor_map`` dari Fase 2).
"""

import numpy as np


def render_tamper_overlay(image: np.ndarray, xor_map: np.ndarray) -> np.ndarray:
    """Beri overlay merah semi-transparan pada piksel yang terdeteksi rusak.

    Parameters
    ----------
    image:
        Citra uji RGB ``uint8`` ``(H, W, 3)``.
    xor_map:
        Peta bit error ``(H, W)``: 1 = piksel berbeda dari referensi.

    Returns
    -------
    np.ndarray
        Citra dengan overlay ``uint8`` ``(H, W, 3)`` (RGB). Konversi
        RGB<->BGR OpenCV hanya terjadi di dalam fungsi ini.

    Raises
    ------
    NotImplementedError
        Diimplementasikan pada Fase 4.
    """
    raise NotImplementedError("Fase 4: overlay cv2.addWeighted")
