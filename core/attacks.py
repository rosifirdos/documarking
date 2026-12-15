"""Attack Simulator — 4 skenario manipulasi citra ber-watermark.

Menangani FR-03.1. Implementasi penuh di Fase 3 (modular — hanya butuh
konvensi array RGB dari kontrak Fase 0).
"""

import numpy as np

# Jenis serangan yang didukung dispatcher apply_attack().
ATTACK_KINDS: tuple[str, ...] = ("deletion", "insertion", "brightness", "noise")


def apply_attack(image: np.ndarray, kind: str, **params) -> np.ndarray:
    """Jalankan serangan manipulasi pada citra ber-watermark.

    Parameters
    ----------
    image:
        Citra RGB ``uint8`` ``(H, W, 3)``.
    kind:
        Salah satu dari ``ATTACK_KINDS``:
        ``"deletion"`` | ``"insertion"`` | ``"brightness"`` | ``"noise"``.
    **params:
        Parameter serangan, mis. ``box=(x, y, w, h)`` untuk deletion/insertion,
        ``alpha``/``beta`` untuk brightness, ``amount`` untuk noise.

    Returns
    -------
    np.ndarray
        Citra termanipulasi ``uint8`` ``(H, W, 3)``. Tanpa re-encode JPEG.

    Raises
    ------
    NotImplementedError
        Diimplementasikan pada Fase 3.
    """
    raise NotImplementedError("Fase 3: dispatcher serangan")
