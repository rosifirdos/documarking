"""Test Fase 1 — metrik PSNR & BER (Bab 8 PRD)."""

import numpy as np
import pytest

from core.metrics import ber, psnr


# ------------------------------------------------------------------------ PSNR


def test_psnr_identical_images_is_inf() -> None:
    img = np.random.default_rng(0).integers(0, 256, size=(8, 8, 3), dtype=np.uint8)
    assert psnr(img, img.copy()) == float("inf")


def test_psnr_known_value() -> None:
    """Seluruh piksel beda 1 → MSE = 1 → PSNR = 10·log10(255²) ≈ 48.13 dB."""
    a = np.zeros((10, 10, 3), dtype=np.uint8)
    b = np.ones((10, 10, 3), dtype=np.uint8)
    assert psnr(a, b) == pytest.approx(10 * np.log10(255.0**2), rel=1e-9)


def test_psnr_half_pixels_differ() -> None:
    """Separuh piksel beda 2 → MSE = 2 → PSNR = 10·log10(255²/2)."""
    a = np.zeros((10, 10, 3), dtype=np.uint8)
    b = a.copy()
    b[:5] = 2
    assert psnr(a, b) == pytest.approx(10 * np.log10(255.0**2 / 2), rel=1e-9)


def test_psnr_shape_mismatch_raises() -> None:
    with pytest.raises(ValueError):
        psnr(np.zeros((4, 4, 3), dtype=np.uint8), np.zeros((5, 5, 3), dtype=np.uint8))


def test_psnr_no_uint8_overflow() -> None:
    """Selisih harus dihitung di float64; uint8 akan overflow 0↔255."""
    a = np.zeros((4, 4, 3), dtype=np.uint8)
    b = np.full((4, 4, 3), 255, dtype=np.uint8)
    assert psnr(a, b) == pytest.approx(0.0)


# ------------------------------------------------------------------------- BER


def test_ber_identical_is_zero() -> None:
    wm = np.random.default_rng(1).integers(0, 2, size=(32, 32), dtype=np.uint8)
    assert ber(wm, wm.copy()) == 0.0


def test_ber_all_flipped_is_100() -> None:
    wm = np.zeros((10, 10), dtype=np.uint8)
    assert ber(1 - wm, wm) == pytest.approx(100.0)


def test_ber_half_flipped_is_50() -> None:
    ref = np.zeros((10, 10), dtype=np.uint8)
    ext = ref.copy()
    ext[:5] = 1
    assert ber(ext, ref) == pytest.approx(50.0)


def test_ber_single_bit_of_100() -> None:
    ref = np.zeros((10, 10), dtype=np.uint8)
    ext = ref.copy()
    ext[3, 7] = 1
    assert ber(ext, ref) == pytest.approx(1.0)


def test_ber_shape_mismatch_raises() -> None:
    with pytest.raises(ValueError):
        ber(np.zeros((4, 4), dtype=np.uint8), np.zeros((4, 5), dtype=np.uint8))


def test_ber_empty_raises() -> None:
    with pytest.raises(ValueError):
        ber(np.zeros((0, 0), dtype=np.uint8), np.zeros((0, 0), dtype=np.uint8))
