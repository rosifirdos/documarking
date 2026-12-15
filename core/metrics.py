"""Metrik evaluasi — PSNR (kualitas visual) & BER (deteksi manipulasi).

Menangani Bab 8 PRD (Fase 1).
"""

import numpy as np

MAX_PIXEL_VALUE = 255.0


def _as_float_pair(a: np.ndarray, b: np.ndarray) -> tuple[np.ndarray, np.ndarray]:
    """Validasi shape sama & konversi ke float64 (hindari overflow uint8)."""
    arr_a = np.asarray(a)
    arr_b = np.asarray(b)
    if arr_a.shape != arr_b.shape:
        raise ValueError(f"Shape tidak sama: {arr_a.shape} vs {arr_b.shape}.")
    return arr_a.astype(np.float64), arr_b.astype(np.float64)


def psnr(a: np.ndarray, b: np.ndarray) -> float:
    """Peak Signal-to-Noise Ratio antara dua citra (dB).

    PSNR = 10 · log10(MAX² / MSE). Nilai MSE = 0 (citra identik) → ``inf``,
    ditampilkan sebagai "∞" di UI.

    Parameters
    ----------
    a, b:
        Citra dengan shape sama (uint8 atau float).

    Returns
    -------
    float
        PSNR dalam dB; ``float("inf")`` bila kedua citra identik.
    """
    fa, fb = _as_float_pair(a, b)
    mse = float(np.mean((fa - fb) ** 2))
    if mse == 0.0:
        return float("inf")
    return float(10.0 * np.log10((MAX_PIXEL_VALUE**2) / mse))


def ber(extracted: np.ndarray, reference: np.ndarray) -> float:
    """Bit Error Rate: rasio bit berbeda terhadap total bit, dalam persen.

    Parameters
    ----------
    extracted:
        Watermark hasil ekstraksi ``(H, W)`` nilai ``{0, 1}``.
    reference:
        Watermark referensi ``(H, W)``.

    Returns
    -------
    float
        Persentase bit yang berbeda (0.0–100.0). Watermark identik → ``0.0``.
    """
    fe, fr = _as_float_pair(extracted, reference)
    total = fe.size
    if total == 0:
        raise ValueError("Watermark kosong.")
    return float(np.count_nonzero(fe != fr) / total * 100.0)
