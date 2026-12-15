"""Test Fase 1 — prepare_watermark (Otsu + tiling), embed/extract LSB kanal R."""

from pathlib import Path

import numpy as np
import pytest

from core import ber, embed, extract, prepare_watermark, verify
from core.detector import STATUS_TAMPERED, STATUS_VERIFIED, VerificationResult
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


# ------------------------------------------------------- verify (Fase 2)


def test_verify_intact_image_is_verified(image: np.ndarray, wm: np.ndarray) -> None:
    """DoD: citra utuh → status VERIFIED, BER 0%, xor_map kosong."""
    watermarked = embed(image, wm)
    result = verify(watermarked, wm)

    assert isinstance(result, VerificationResult)
    assert result.status == STATUS_VERIFIED
    assert result.is_verified
    assert result.ber == 0.0
    assert result.tamper_rate == 0.0
    assert result.xor_map.shape == wm.shape
    assert result.xor_map.dtype == np.uint8
    assert result.xor_map.sum() == 0
    assert np.array_equal(result.wm_extracted, wm)


def test_verify_single_pixel_tamper_is_detected(image: np.ndarray, wm: np.ndarray) -> None:
    """DoD: 1 piksel diubah → status TAMPERED, xor_map akurat piksel-per-piksel."""
    watermarked = embed(image, wm)
    tampered = watermarked.copy()
    tampered[9, 33, 0] ^= 1

    result = verify(tampered, wm)
    assert result.status == STATUS_TAMPERED
    assert not result.is_verified
    assert result.xor_map.sum() == 1
    assert result.xor_map[9, 33] == 1
    assert result.ber == pytest.approx(100.0 / wm.size)


def test_verify_deletion_region_is_localized(image: np.ndarray, wm: np.ndarray) -> None:
    """Area yang dihapus (fill solid 0) → error HANYA di dalam area tersebut."""
    watermarked = embed(image, wm)
    tampered = watermarked.copy()
    x0, y0, x1, y1 = 8, 12, 24, 28
    tampered[y0:y1, x0:x1, 0] = 0  # deletion: LSB area jadi semua 0

    result = verify(tampered, wm)
    region = np.zeros_like(wm, dtype=bool)
    region[y0:y1, x0:x1] = True

    assert result.status == STATUS_TAMPERED
    assert result.ber > 0.0
    # Tidak ada error di luar area manipulasi...
    assert result.xor_map[~region].sum() == 0
    # ...dan error di dalam area = piksel yang watermark-nya bernilai 1.
    assert np.array_equal(result.xor_map.astype(bool), region & wm.astype(bool))


def test_verify_global_change_spreads_everywhere(
    rng: np.random.Generator, wm: np.ndarray
) -> None:
    """Perubahan global +1 di kanal R membalik LSB hampir di seluruh citra."""
    photo = rng.integers(0, 250, size=(64, 64, 3), dtype=np.uint8)  # hindari clip 255
    watermarked = embed(photo, wm)

    brighter = watermarked.copy()
    brighter[:, :, 0] = np.clip(brighter[:, :, 0].astype(np.int16) + 1, 0, 255)

    result = verify(brighter, wm)
    assert result.status == STATUS_TAMPERED
    assert result.ber == pytest.approx(100.0)  # semua LSB terbalik


def test_verify_rejects_wm_shape_mismatch(image: np.ndarray) -> None:
    with pytest.raises(ValueError):
        verify(image, np.zeros((32, 32), dtype=np.uint8))


def test_verify_rejects_non_binary_reference(image: np.ndarray) -> None:
    with pytest.raises(ValueError):
        verify(image, np.full((64, 64), 2, dtype=np.uint8))


def test_verify_rejects_non_rgb(image: np.ndarray, wm: np.ndarray) -> None:
    with pytest.raises(ValueError):
        verify(image[:, :, 0], wm)


def test_verify_does_not_mutate_inputs(image: np.ndarray, wm: np.ndarray) -> None:
    watermarked = embed(image, wm)
    img_copy = watermarked.copy()
    wm_copy = wm.copy()
    verify(watermarked, wm)
    assert np.array_equal(watermarked, img_copy)
    assert np.array_equal(wm, wm_copy)
