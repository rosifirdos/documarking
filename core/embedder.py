"""Watermark Embedder — tiling watermark biner & penyisipan LSB kanal R.

Menangani FR-01.2, FR-01.3, FR-02.2 (Fase 1).

Desain: watermark biner disisipkan 1 bit per piksel ke LSB **kanal R** saja,
sehingga mapping piksel↔bit 1:1 (tamper localization presisi) dan perubahan
intensitas maksimal ±1 (PSNR ±58 dB, jauh di atas target 40 dB).
"""

import cv2
import numpy as np
from PIL import Image

# Rasio ukuran satu tile terhadap sisi terpendek citra target.
# 1/4 → tiling 4×4 = 16 salinan pola pada citra persegi.
TILE_DIVISOR = 4
MIN_TILE_SIZE = 8


def _to_gray_array(logo: np.ndarray) -> np.ndarray:
    """Konversi logo input (grayscale / RGB / RGBA / PIL) ke array grayscale uint8."""
    if isinstance(logo, Image.Image):
        logo_img = logo.convert("L")
    else:
        arr = np.asarray(logo)
        if arr.ndim == 2:
            return np.clip(arr, 0, 255).astype(np.uint8)
        if arr.ndim != 3 or arr.shape[2] not in (3, 4):
            raise ValueError(
                f"Logo harus grayscale (H,W) atau RGB/RGBA (H,W,3/4); diterima {arr.shape}."
            )
        # Sesuai konvensi core: input RGB. PIL menangani RGBA→L dengan benar.
        mode = "RGBA" if arr.shape[2] == 4 else "RGB"
        logo_img = Image.fromarray(arr.astype(np.uint8), mode).convert("L")
    return np.asarray(logo_img, dtype=np.uint8)


def prepare_watermark(logo: np.ndarray, target_shape: tuple[int, int]) -> np.ndarray:
    """Binarisasi + resize + tiling logo watermark hingga (H, W).

    Langkah:
    1. Logo → grayscale → threshold Otsu → bit ``{0, 1}`` (piksel putih = 1).
    2. Resize ke satu tile berukuran ``max(MIN_TILE_SIZE, min(H,W)//TILE_DIVISOR)``,
       aspek rasio dipertahankan dan sisa area dipadding hitam (bit 0),
       agar pola tidak terdistorsi.
    3. Tiling berulang (anchor kiri-atas) hingga menutupi ``(H, W)``;
       tile di tepi kanan/bawah boleh terpotong.

    Parameters
    ----------
    logo:
        Citra logo sumber (grayscale atau RGB/RGBA), dtype bebas.
    target_shape:
        ``(H, W)`` citra target.

    Returns
    -------
    np.ndarray
        Watermark biner ``uint8`` shape ``(H, W)`` nilai ``{0, 1}``.
    """
    if len(target_shape) != 2:
        raise ValueError(f"target_shape harus (H, W); diterima {target_shape!r}.")
    h, w = int(target_shape[0]), int(target_shape[1])
    if h <= 0 or w <= 0:
        raise ValueError(f"target_shape harus positif; diterima {target_shape!r}.")

    gray = _to_gray_array(logo)
    if gray.size == 0:
        raise ValueError("Logo kosong.")

    # 1. Binarisasi Otsu — putih (logo) = bit 1.
    _, binary = cv2.threshold(gray, 0, 255, cv2.THRESH_BINARY + cv2.THRESH_OTSU)
    binary = (binary > 0).astype(np.uint8)

    # 2. Resize proporsional ke satu tile, padding hitam penjaga aspek rasio.
    tile_size = max(MIN_TILE_SIZE, min(h, w) // TILE_DIVISOR)
    logo_h, logo_w = binary.shape
    scale = min(tile_size / logo_h, tile_size / logo_w)
    new_h = max(1, min(tile_size, round(logo_h * scale)))
    new_w = max(1, min(tile_size, round(logo_w * scale)))
    resized = cv2.resize(binary, (new_w, new_h), interpolation=cv2.INTER_NEAREST)

    tile = np.zeros((tile_size, tile_size), dtype=np.uint8)
    top = (tile_size - new_h) // 2
    left = (tile_size - new_w) // 2
    tile[top : top + new_h, left : left + new_w] = resized

    # 3. Tiling berulang, anchor kiri-atas, crop ke ukuran target.
    reps_h = int(np.ceil(h / tile_size))
    reps_w = int(np.ceil(w / tile_size))
    tiled = np.tile(tile, (reps_h, reps_w))[:h, :w]

    return tiled.astype(np.uint8)


def _validate_image(image: np.ndarray, name: str = "image") -> np.ndarray:
    """Validasi kontrak citra: uint8, shape (H, W, 3)."""
    arr = np.asarray(image)
    if arr.ndim != 3 or arr.shape[2] != 3:
        raise ValueError(f"{name} harus RGB (H, W, 3); diterima {arr.shape}.")
    if arr.dtype != np.uint8:
        raise ValueError(f"{name} harus dtype uint8; diterima {arr.dtype}.")
    return arr


def _validate_watermark(wm: np.ndarray, shape: tuple[int, int]) -> np.ndarray:
    """Validasi kontrak watermark: uint8, shape (H, W) sama dengan target, nilai {0,1}."""
    arr = np.asarray(wm)
    if arr.ndim != 2:
        raise ValueError(f"wm harus biner (H, W); diterima {arr.shape}.")
    if arr.shape != shape:
        raise ValueError(f"Shape wm {arr.shape} != shape citra {shape}.")
    if arr.size and int(arr.max()) > 1:
        raise ValueError("wm harus bernilai {0, 1}.")
    return arr.astype(np.uint8)


def embed(image: np.ndarray, wm: np.ndarray) -> np.ndarray:
    """Sisipkan watermark biner ke bit LSB kanal R setiap piksel.

    Operasi vectorized (tanpa loop per-piksel) sesuai NFR-2:
    ``R = (R & 0b11111110) | bit_watermark``. Input tidak dimutasi.

    Parameters
    ----------
    image:
        Citra RGB ``uint8`` shape ``(H, W, 3)``.
    wm:
        Watermark biner ``uint8`` shape ``(H, W)`` nilai ``{0, 1}``.

    Returns
    -------
    np.ndarray
        Citra ber-watermark ``uint8`` shape ``(H, W, 3)``; hanya kanal R berubah.
    """
    img = _validate_image(image)
    bits = _validate_watermark(wm, img.shape[:2])

    out = img.copy()
    flat = out.reshape(-1, 3)
    mask = np.uint8(0b11111110)
    flat[:, 0] = (flat[:, 0] & mask) | bits.reshape(-1)
    return flat.reshape(out.shape)


def extract(image: np.ndarray) -> np.ndarray:
    """Ekstrak bit LSB kanal R menjadi watermark biner ``(H, W)`` ``{0, 1}``.

    Returns
    -------
    np.ndarray
        Watermark hasil ekstraksi, ``uint8`` shape ``(H, W)``.
    """
    img = _validate_image(image)
    return (img[:, :, 0] & np.uint8(0b00000001)).astype(np.uint8)
