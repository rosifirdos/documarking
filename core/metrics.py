"""Metrik evaluasi — PSNR (kualitas visual) & BER (deteksi manipulasi).

Menangani Bab 8 PRD. Implementasi penuh di Fase 1.
"""

import numpy as np


def psnr(a: np.ndarray, b: np.ndarray) -> float:
    """Peak Signal-to-Noise Ratio antara dua citra (dB).

    Citra identik menghasilkan ``float("inf")``.

    Raises
    ------
    NotImplementedError
        Diimplementasikan pada Fase 1.
    """
    raise NotImplementedError("Fase 1: PSNR")


def ber(extracted: np.ndarray, reference: np.ndarray) -> float:
    """Bit Error Rate: rasio bit berbeda terhadap total bit, dalam persen.

    Raises
    ------
    NotImplementedError
        Diimplementasikan pada Fase 1.
    """
    raise NotImplementedError("Fase 1: BER")
