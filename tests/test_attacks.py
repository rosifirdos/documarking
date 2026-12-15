"""Pengujian unit & integrasi Fase 3: Attack Simulator (core/attacks.py)."""

import numpy as np
import pytest

from core.attacks import ATTACK_KINDS, apply_attack
from core.detector import verify
from core.embedder import embed


def _make_watermarked_pair(
    height: int = 128,
    width: int = 128,
    seed: int = 123,
) -> tuple[np.ndarray, np.ndarray]:
    """Buat citra RGB ber-watermark beserta watermark referensi acak."""
    rng = np.random.default_rng(seed)
    base = rng.integers(30, 225, size=(height, width, 3), dtype=np.uint8)
    wm = rng.integers(0, 2, size=(height, width), dtype=np.uint8)
    return embed(base, wm), wm


@pytest.mark.parametrize("kind", ATTACK_KINDS)
def test_attack_contract_shape_dtype_and_immutability(kind: str) -> None:
    rng = np.random.default_rng(7)
    img = rng.integers(0, 256, size=(64, 80, 3), dtype=np.uint8)
    snapshot = img.copy()

    out = apply_attack(img, kind)

    assert out.shape == img.shape
    assert out.dtype == np.uint8
    assert np.array_equal(img, snapshot), "Fungsi serangan tidak boleh memutasi input"


def test_deletion_localized_and_xor_zero_outside() -> None:
    wm_img, wm_ref = _make_watermarked_pair(128, 128)
    box = (20, 30, 40, 35)
    x, y, w, h = box

    attacked = apply_attack(wm_img, "deletion", box=box, color=(0, 0, 0))
    res = verify(attacked, wm_ref)

    assert res.status == "TAMPERED"
    assert res.ber > 0.0

    # Luar area serangan harus 100% identik dan xor_map == 0
    outside_mask = np.ones((128, 128), dtype=bool)
    outside_mask[y : y + h, x : x + w] = False
    assert np.all(res.xor_map[outside_mask] == 0)
    assert np.array_equal(attacked[outside_mask], wm_img[outside_mask])

    # Di dalam area serangan, mayoritas bit berubah
    inside_xor = res.xor_map[y : y + h, x : x + w]
    assert inside_xor.mean() > 0.25


def test_deletion_clamps_out_of_bounds_box() -> None:
    wm_img, wm_ref = _make_watermarked_pair(64, 64)
    attacked = apply_attack(wm_img, "deletion", box=(48, 48, 40, 40))
    res = verify(attacked, wm_ref)

    assert res.status == "TAMPERED"
    assert np.all(res.xor_map[:48, :] == 0)
    assert np.all(res.xor_map[:, :48] == 0)
    assert res.xor_map[48:, 48:].sum() > 0


def test_insertion_text_box_localized() -> None:
    wm_img, wm_ref = _make_watermarked_pair(128, 128)
    box = (16, 24, 64, 32)
    x, y, w, h = box

    attacked = apply_attack(wm_img, "insertion", box=box, text="FAKE")
    res = verify(attacked, wm_ref)

    assert res.status == "TAMPERED"
    outside_mask = np.ones((128, 128), dtype=bool)
    outside_mask[y : y + h, x : x + w] = False
    assert np.all(res.xor_map[outside_mask] == 0)
    assert res.xor_map[y : y + h, x : x + w].mean() > 0.25


def test_insertion_with_roi_patch_localized() -> None:
    wm_img, wm_ref = _make_watermarked_pair(128, 128)
    roi = np.full((20, 30, 3), 200, dtype=np.uint8)
    box = (10, 15, 50, 40)
    x, y, w, h = box

    attacked = apply_attack(wm_img, "insertion", box=box, roi=roi)
    res = verify(attacked, wm_ref)

    assert res.status == "TAMPERED"
    outside_mask = np.ones((128, 128), dtype=bool)
    outside_mask[y : y + h, x : x + w] = False
    assert np.all(res.xor_map[outside_mask] == 0)
    assert np.all(attacked[y : y + h, x : x + w] == 200)


def test_brightness_default_flips_majority_of_r_lsb_globally() -> None:
    wm_img, wm_ref = _make_watermarked_pair(128, 128)
    attacked = apply_attack(wm_img, "brightness")
    res = verify(attacked, wm_ref)

    assert res.status == "TAMPERED"
    # Mayoritas LSB kanal R berubah (BER > 50%)
    assert res.ber > 50.0

    # Kerusakan menyebar global di semua 4 kuadran (Uji 4 PRD)
    # Ambang 0.35 (bukan 0.5) memberi toleransi terhadap variasi citra uji,
    # sementara uji BER global di atas tetap memastikan mayoritas bit berubah.
    h, w = res.xor_map.shape
    quadrants = [
        res.xor_map[: h // 2, : w // 2],
        res.xor_map[: h // 2, w // 2 :],
        res.xor_map[h // 2 :, : w // 2],
        res.xor_map[h // 2 :, w // 2 :],
    ]
    for q in quadrants:
        assert q.mean() > 0.35


def test_brightness_identity_keeps_watermark_intact() -> None:
    wm_img, wm_ref = _make_watermarked_pair(64, 64)
    attacked = apply_attack(wm_img, "brightness", alpha=1.0, beta=0.0)
    res = verify(attacked, wm_ref)

    assert res.status == "VERIFIED"
    assert res.ber == 0.0


@pytest.mark.parametrize("mode", ["salt_pepper", "gaussian"])
def test_noise_spreads_globally_and_is_reproducible(mode: str) -> None:
    wm_img, wm_ref = _make_watermarked_pair(128, 128)
    a1 = apply_attack(wm_img, "noise", mode=mode, amount=0.08, seed=99)
    a2 = apply_attack(wm_img, "noise", mode=mode, amount=0.08, seed=99)

    assert np.array_equal(a1, a2)
    res = verify(a1, wm_ref)
    assert res.status == "TAMPERED"
    assert res.ber > 0.0

    h, w = res.xor_map.shape
    for q in (
        res.xor_map[: h // 2, : w // 2],
        res.xor_map[: h // 2, w // 2 :],
        res.xor_map[h // 2 :, : w // 2],
        res.xor_map[h // 2 :, w // 2 :],
    ):
        assert q.sum() > 0


def test_gaussian_sigma_overrides_amount() -> None:
    wm_img, _ = _make_watermarked_pair(64, 64)
    weak = apply_attack(wm_img, "noise", mode="gaussian", amount=0.02, sigma=1.0, seed=5)
    strong = apply_attack(wm_img, "noise", mode="gaussian", amount=0.02, sigma=40.0, seed=5)

    diff_weak = np.abs(wm_img.astype(np.int16) - weak.astype(np.int16)).mean()
    diff_strong = np.abs(wm_img.astype(np.int16) - strong.astype(np.int16)).mean()
    assert diff_strong > diff_weak


def test_invalid_color_raises_clear_error() -> None:
    img = np.zeros((32, 32, 3), dtype=np.uint8)

    with pytest.raises(ValueError):
        apply_attack(img, "deletion", box=(0, 0, 8, 8), color=(0, 0))
    with pytest.raises(ValueError):
        apply_attack(img, "deletion", box=(0, 0, 8, 8), color=(0, 0, 300))
    with pytest.raises(ValueError):
        apply_attack(img, "insertion", box=(0, 0, 8, 8), text_color="putih")


def test_noise_zero_amount_keeps_watermark_intact() -> None:
    wm_img, wm_ref = _make_watermarked_pair(64, 64)
    for mode in ("salt_pepper", "gaussian"):
        attacked = apply_attack(wm_img, "noise", mode=mode, amount=0.0, seed=1)
        res = verify(attacked, wm_ref)
        assert res.status == "VERIFIED"
        assert res.ber == 0.0


def test_invalid_inputs_raise_clear_errors() -> None:
    img = np.zeros((32, 32, 3), dtype=np.uint8)

    with pytest.raises(ValueError):
        apply_attack(img, "jpeg_compress")

    with pytest.raises(ValueError):
        apply_attack(np.zeros((32, 32), dtype=np.uint8), "deletion")

    with pytest.raises(ValueError):
        apply_attack(img.astype(np.float32), "deletion")

    with pytest.raises(ValueError):
        apply_attack(img, "deletion", box=(0, 0, -5, 10))

    with pytest.raises(ValueError):
        apply_attack(img, "deletion", box=123)

    with pytest.raises(ValueError):
        apply_attack(img, "deletion", box=(0, 0, 5))

    with pytest.raises(ValueError):
        apply_attack(img, "brightness", alpha=-0.5)

    with pytest.raises(ValueError):
        apply_attack(img, "brightness", alpha=float("nan"))

    with pytest.raises(ValueError):
        apply_attack(img, "noise", amount=1.5)

    with pytest.raises(ValueError):
        apply_attack(img, "noise", mode="uniform")

    with pytest.raises(ValueError):
        apply_attack(img, "noise", mode="salt_pepper", sigma=5.0)

    with pytest.raises(ValueError):
        apply_attack(img, "noise", mode="gaussian", sigma=-1.0)
