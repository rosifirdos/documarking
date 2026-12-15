"""Test Fase 1 — prepare_watermark (Otsu + tiling), embed/extract LSB kanal R."""

from pathlib import Path

import numpy as np
import pytest

from core import ber, embed, extract, prepare_watermark
from core.metrics import psnr

ASSETS = Path(__file__).resolve().parent.parent / "assets"
SAMPLE_LOGO = ASSETS / "sample_logo.png"


@pytest.fixture
def rng() -> np.random.Generator:
    return np.random.default_rng(42)


@pytest.fixture
def image(rng: np.random.Generator) -> np.ndarray:
    return rng.integers(0, 256, size=(64, 64, 3), dtype=np.uint8)


@pytest.fixture
def wm(rng: np.random.Generator) -> np.ndarray:
    return rng.integers(0, 2, size=(64, 64), dtype=np.uint8)


# ---------------------------------------------------------------- embed/extract


def test_round_trip_ber_zero(image: np.ndarray, wm: np.ndarray) -> None:
    """DoD: embed→extract menghasilkan watermark identik (BER = 0%)."""
    watermarked = embed(image, wm)
    extracted = extract(watermarked)
    assert np.array_equal(extracted, wm)
    assert ber(extracted, wm) == 0.0


def test_output_contract(image: np.ndarray, wm: np.ndarray) -> None:
    """DoD: dimensi & dtype sesuai kontrak."""
    watermarked = embed(image, wm)
    assert watermarked.shape == image.shape == (64, 64, 3)
    assert watermarked.dtype == np.uint8

    extracted = extract(watermarked)
    assert extracted.shape == (64, 64)
    assert extracted.dtype == np.uint8
    assert set(np.unique(extracted)) <= {0, 1}


def test_input_not_mutated(image: np.ndarray, wm: np.ndarray) -> None:
    original = image.copy()
    embed(image, wm)
    assert np.array_equal(image, original)


def test_only_r_channel_modified(image: np.ndarray, wm: np.ndarray) -> None:
    """Hanya kanal R berubah, maksimal ±1 intensitas, LSB R == bit watermark."""
    watermarked = embed(image, wm)
    assert np.array_equal(watermarked[:, :, 1], image[:, :, 1]), "kanal G berubah"
    assert np.array_equal(watermarked[:, :, 2], image[:, :, 2]), "kanal B berubah"

    diff = watermarked[:, :, 0].astype(np.int16) - image[:, :, 0].astype(np.int16)
    assert np.abs(diff).max() <= 1
    assert np.array_equal(watermarked[:, :, 0] & 1, wm)


def test_tamper_one_pixel_is_localized(image: np.ndarray, wm: np.ndarray) -> None:
    """Mengubah 1 piksel hanya merusak 1 bit watermark di posisi yang sama."""
    watermarked = embed(image, wm)
    tampered = watermarked.copy()
    tampered[10, 20, 0] ^= 1  # balik LSB kanal R di satu piksel

    extracted = extract(tampered)
    xor = extracted != wm
    assert xor.sum() == 1
    assert xor[10, 20]
    assert ber(extracted, wm) == pytest.approx(100.0 / wm.size)


# ------------------------------------------------------------ prepare_watermark


def test_prepare_watermark_contract(rng: np.random.Generator) -> None:
    logo = rng.integers(0, 256, size=(40, 30), dtype=np.uint8)
    wm = prepare_watermark(logo, (256, 256))
    assert wm.shape == (256, 256)
    assert wm.dtype == np.uint8
    assert set(np.unique(wm)) <= {0, 1}


def test_prepare_watermark_tiling_repeats(rng: np.random.Generator) -> None:
    """DoD: tiling terverifikasi — pola berulang di 4 kuadran (tile = 64 pada 256²)."""
    logo = rng.integers(0, 256, size=(32, 32), dtype=np.uint8)
    wm = prepare_watermark(logo, (256, 256))

    tile = 256 // 4
    tile_ref = wm[:tile, :tile]
    for r in range(4):
        for c in range(4):
            block = wm[r * tile : (r + 1) * tile, c * tile : (c + 1) * tile]
            assert np.array_equal(block, tile_ref), f"tile ({r},{c}) tidak identik"


def test_prepare_watermark_edge_crop(rng: np.random.Generator) -> None:
    """Ukuran target bukan kelipatan tile → tetap (H, W) dengan tepi terpotong."""
    logo = rng.integers(0, 256, size=(20, 20), dtype=np.uint8)
    wm = prepare_watermark(logo, (250, 251))
    assert wm.shape == (250, 251)
    assert set(np.unique(wm)) <= {0, 1}


def test_prepare_watermark_accepts_rgb_and_rgba(rng: np.random.Generator) -> None:
    rgb = rng.integers(0, 256, size=(40, 40, 3), dtype=np.uint8)
    rgba = rng.integers(0, 256, size=(40, 40, 4), dtype=np.uint8)
    assert prepare_watermark(rgb, (128, 128)).shape == (128, 128)
    assert prepare_watermark(rgba, (128, 128)).shape == (128, 128)


def test_prepare_watermark_non_square_logo(rng: np.random.Generator) -> None:
    """Logo non-persegi tidak boleh error; hasil tetap persegi."""
    wide = rng.integers(0, 256, size=(10, 80), dtype=np.uint8)
    wm = prepare_watermark(wide, (128, 128))
    assert wm.shape == (128, 128)


def test_prepare_watermark_sample_logo() -> None:
    """Logo sampel aset repo dapat diproses pada citra 512²."""
    from PIL import Image

    logo = np.asarray(Image.open(SAMPLE_LOGO))
    wm = prepare_watermark(logo, (512, 512))
    assert wm.shape == (512, 512)
    assert 0 < wm.mean() < 1, "watermark tidak boleh seluruhnya 1 atau 0"


# --------------------------------------------------------------- PSNR (NFR-1)


def test_psnr_above_40db_on_random_image(image: np.ndarray, wm: np.ndarray) -> None:
    """DoD: PSNR > 40 dB setelah penyisipan."""
    watermarked = embed(image, wm)
    assert psnr(image, watermarked) > 40.0


def test_psnr_above_40db_with_sample_logo() -> None:
    """PSNR > 40 dB pada citra 512² dengan logo sampel repo."""
    from PIL import Image

    rng = np.random.default_rng(7)
    photo = rng.integers(0, 256, size=(512, 512, 3), dtype=np.uint8)
    logo = np.asarray(Image.open(SAMPLE_LOGO))
    wm = prepare_watermark(logo, photo.shape[:2])
    watermarked = embed(photo, wm)
    assert psnr(photo, watermarked) > 40.0
    assert ber(extract(watermarked), wm) == 0.0


# ------------------------------------------------------------------ validasi


def test_embed_rejects_wm_shape_mismatch(image: np.ndarray) -> None:
    with pytest.raises(ValueError):
        embed(image, np.zeros((32, 32), dtype=np.uint8))


def test_embed_rejects_non_binary_watermark(image: np.ndarray) -> None:
    with pytest.raises(ValueError):
        embed(image, np.full((64, 64), 2, dtype=np.uint8))


def test_embed_rejects_non_rgb(image: np.ndarray, wm: np.ndarray) -> None:
    with pytest.raises(ValueError):
        embed(image[:, :, 0], wm)


def test_embed_rejects_non_uint8(image: np.ndarray, wm: np.ndarray) -> None:
    with pytest.raises(ValueError):
        embed(image.astype(np.float32), wm)


def test_prepare_watermark_rejects_bad_target() -> None:
    logo = np.zeros((10, 10), dtype=np.uint8)
    with pytest.raises(ValueError):
        prepare_watermark(logo, (0, 100))
