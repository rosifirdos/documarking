"""Watermark Detector — verifikasi integritas & deteksi manipulasi.

Menangani FR-02.3, FR-02.4 (Fase 2). Tamper map visual (overlay merah)
diimplementasikan terpisah di ``core/visualize.py`` (Fase 4).
"""

from dataclasses import dataclass

import numpy as np

from core.embedder import _validate_image, _validate_watermark, extract

STATUS_VERIFIED = "VERIFIED"
STATUS_TAMPERED = "TAMPERED"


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

    @property
    def is_verified(self) -> bool:
        """True jika citra dinyatakan asli (BER = 0%)."""
        return self.status == STATUS_VERIFIED

    @property
    def tamper_rate(self) -> float:
        """Alias eksplisit untuk ``ber`` sesuai istilah PRD (Tamper Rate)."""
        return self.ber


def verify(image: np.ndarray, wm_ref: np.ndarray) -> VerificationResult:
    """Bandingkan watermark hasil ekstraksi dengan referensi via XOR.

    Langkah (FR-02.3/FR-02.4):
    1. Ekstrak bit LSB kanal R citra uji → ``wm_extracted``.
    2. XOR dengan referensi → ``xor_map`` (1 = piksel dimodifikasi).
    3. Tamper Rate/BER = jumlah bit berbeda / total piksel × 100%.
    4. Status ``VERIFIED`` hanya jika BER tepat 0.0%, selain itu ``TAMPERED``.

    Parameters
    ----------
    image:
        Citra uji RGB ``uint8`` ``(H, W, 3)``.
    wm_ref:
        Watermark referensi biner ``(H, W)`` ``{0, 1}`` — biasanya hasil
        ``prepare_watermark(logo, image.shape[:2])``.

    Returns
    -------
    VerificationResult
        Status, BER (persen), watermark hasil ekstraksi, dan xor_map per piksel.
    """
    img = _validate_image(image, name="image uji")
    ref = _validate_watermark(wm_ref, img.shape[:2])

    wm_extracted = extract(img)
    xor_map = (wm_extracted != ref).astype(np.uint8)

    tamper_rate = float(xor_map.mean() * 100.0)
    status = STATUS_VERIFIED if tamper_rate == 0.0 else STATUS_TAMPERED

    return VerificationResult(
        status=status,
        ber=tamper_rate,
        wm_extracted=wm_extracted,
        xor_map=xor_map,
    )
