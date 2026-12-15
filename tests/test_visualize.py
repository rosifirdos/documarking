"""Test Fase 4 — render_tamper_overlay (FR-02.5)."""

import numpy as np
import pytest

from core.visualize import DEFAULT_ALPHA, RED_RGB, render_tamper_overlay


@pytest.fixture
def image() -> np.ndarray:
    rng = np.random.default_rng(3)
    return rng.integers(0, 256, size=(40, 50, 3), dtype=np.uint8)


@pytest.fixture
def mask() -> np.ndarray:
    m = np.zeros((40, 50), dtype=np.uint8)
    m[10:20, 5:25] = 1
    return m


def test_output_contract(image: np.ndarray, mask: np.ndarray) -> None:
    out = render_tamper_overlay(image, mask)
    assert out.shape == image.shape
    assert out.dtype == np.uint8


def test_input_not_mutated(image: np.ndarray, mask: np.ndarray) -> None:
    original = image.copy()
    render_tamper_overlay(image, mask)
    assert np.array_equal(image, original)


def test_empty_mask_returns_identical_image(image: np.ndarray) -> None:
    empty = np.zeros(image.shape[:2], dtype=np.uint8)
    out = render_tamper_overlay(image, empty)
    assert np.array_equal(out, image)


def test_unmasked_pixels_untouched(image: np.ndarray, mask: np.ndarray) -> None:
    out = render_tamper_overlay(image, mask)
    outside = mask == 0
    assert np.array_equal(out[outside], image[outside])


def test_masked_pixels_shift_toward_red(image: np.ndarray, mask: np.ndarray) -> None:
    out = render_tamper_overlay(image, mask)
    inside = mask == 1
    # Merah naik (menuju 255), hijau & biru turun (menuju 0).
    assert np.all(out[inside, 0] >= image[inside, 0])
    assert np.all(out[inside, 1] <= image[inside, 1])
    assert np.all(out[inside, 2] <= image[inside, 2])
    # Dan memang berubah (bukan identitas).
    assert not np.array_equal(out[inside], image[inside])


def test_alpha_zero_is_identity(image: np.ndarray, mask: np.ndarray) -> None:
    out = render_tamper_overlay(image, mask, alpha=0.0)
    assert np.array_equal(out, image)


def test_alpha_one_is_full_red(image: np.ndarray, mask: np.ndarray) -> None:
    out = render_tamper_overlay(image, mask, alpha=1.0)
    inside = mask == 1
    assert np.all(out[inside] == np.asarray(RED_RGB, dtype=np.uint8))


def test_default_alpha_matches_plan() -> None:
    assert DEFAULT_ALPHA == pytest.approx(0.4)


def test_accepts_boolean_mask(image: np.ndarray, mask: np.ndarray) -> None:
    out_bool = render_tamper_overlay(image, mask.astype(bool))
    out_uint = render_tamper_overlay(image, mask)
    assert np.array_equal(out_bool, out_uint)


def test_rejects_mask_shape_mismatch(image: np.ndarray) -> None:
    with pytest.raises(ValueError):
        render_tamper_overlay(image, np.zeros((10, 10), dtype=np.uint8))


def test_rejects_non_binary_mask(image: np.ndarray) -> None:
    with pytest.raises(ValueError):
        render_tamper_overlay(image, np.full(image.shape[:2], 2, dtype=np.uint8))


def test_rejects_alpha_out_of_range(image: np.ndarray, mask: np.ndarray) -> None:
    with pytest.raises(ValueError):
        render_tamper_overlay(image, mask, alpha=1.5)


def test_rejects_non_rgb(image: np.ndarray, mask: np.ndarray) -> None:
    with pytest.raises(ValueError):
        render_tamper_overlay(image[:, :, 0], mask)
