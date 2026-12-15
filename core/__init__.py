"""VeriMark core — algoritma fragile watermarking LSB.

Kontrak antar-fase (lihat IMPLEMENTATION_PLAN.md, Fase 0):

Konvensi global semua modul ``core``:
- Citra         : ``numpy.ndarray``, dtype ``uint8``, shape ``(H, W, 3)``, urutan RGB (bukan BGR).
- Watermark     : ``numpy.ndarray``, dtype ``uint8``, shape ``(H, W)``, nilai ``{0, 1}``
                  (1 = bit watermark, 0 = bit nol).
- Semua fungsi murni: tanpa I/O file, tanpa UI. Konversi BGR/RGB hanya di boundary.

Kontrak fungsi:
    embed(image, wm) -> NDArray uint8 (H, W, 3)
    extract(image) -> NDArray uint8 (H, W) berisi {0, 1}
    prepare_watermark(logo, target_shape) -> NDArray uint8 (H, W) berisi {0, 1}
    verify(image, wm_ref) -> VerificationResult(status, ber, wm_extracted, xor_map)
    apply_attack(image, kind, **params) -> NDArray uint8 (H, W, 3)
    render_tamper_overlay(image, xor_map) -> NDArray uint8 (H, W, 3)
    psnr(a, b) -> float
    ber(extracted, reference) -> float
"""

from core.detector import VerificationResult, verify
from core.embedder import embed, extract, prepare_watermark
from core.metrics import ber, psnr

__all__ = [
    "embed",
    "extract",
    "prepare_watermark",
    "verify",
    "VerificationResult",
    "psnr",
    "ber",
]
