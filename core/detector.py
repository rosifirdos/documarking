"""Watermark Detector — verifikasi integritas & deteksi manipulasi.

Menangani FR-02.3, FR-02.4 (tamper map visual di core/visualize.py, Fase 4).
Implementasi penuh di Fase 2.
"""

from dataclasses import dataclass

import numpy as np


@dataclass
class VerificationResult:
    """Hasil verifikasi integritas citra.

    Attributes
    ----------
    status:
        ``"VERIFIED"`` jika BER == 0.0, selain itu ``"TAMPERED"``.
    ber:
        Tamper Rate / Bit Error Rate dalam persen (0.0–100.0).
    wm_extracted:
        Watermark hasil ekstraksi, ``uint8`` ``(H, W)`` ``{0, 1}``.
    xor_map:
        Peta bit error per piksel: 1 = bit berbeda dari referensi.
    """

    status: str
    ber: float
    wm_extracted: np.ndarray
    xor_map: np.ndarray


def verify(image: np.ndarray, wm_ref: np.ndarray) -> VerificationResult:
    """Bandingkan watermark hasil ekstraksi dengan referensi via XOR.

    Parameters
    ----------
    image:
        Citra uji RGB ``uint8`` ``(H, W, 3)``.
    wm_ref:
        Watermark referensi biner ``(H, W)`` ``{0, 1}``.

    Returns
    -------
    VerificationResult
        Status ``VERIFIED``/``TAMPERED``, BER dalam persen, watermark
        hasil ekstraksi, dan xor_map per piksel.

    Raises
    ------
    NotImplementedError
        Diimplementasikan pada Fase 2.
    """
    raise NotImplementedError("Fase 2: XOR + status + BER")
