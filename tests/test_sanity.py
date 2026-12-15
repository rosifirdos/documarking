"""Sanity check Fase 0: paket terpasang, kontrak core bisa diimpor, APIStreamlit terdefinisi."""

import importlib

import pytest


@pytest.mark.parametrize(
    "package",
    ["numpy", "PIL", "cv2", "streamlit", "pytest"],
)
def test_dependencies_installed(package: str) -> None:
    importlib.import_module(package)


@pytest.mark.parametrize(
    "module,attr",
    [
        ("core.embedder", "prepare_watermark"),
        ("core.embedder", "embed"),
        ("core.embedder", "extract"),
        ("core.detector", "verify"),
        ("core.detector", "VerificationResult"),
        ("core.metrics", "psnr"),
        ("core.metrics", "ber"),
        ("core.attacks", "apply_attack"),
        ("core.attacks", "ATTACK_KINDS"),
        ("core.visualize", "render_tamper_overlay"),
    ],
)
def test_core_contract_exists(module: str, attr: str) -> None:
    mod = importlib.import_module(module)
    assert hasattr(mod, attr), f"Kontrak hilang: {module}.{attr}"


def test_core_package_exports_contract() -> None:
    import core

    for name in ("embed", "extract", "prepare_watermark", "verify", "psnr", "ber"):
        assert hasattr(core, name), f"core.__init__ tidak mengekspor {name}"


def test_attack_kinds_match_prd() -> None:
    from core.attacks import ATTACK_KINDS

    assert set(ATTACK_KINDS) == {"deletion", "insertion", "brightness", "noise"}


def test_stub_contract_types() -> None:
    """Stub Fase 0 harus tetap menaati kontrak: NotImplementedError saat dipanggil."""
    import numpy as np

    from core.attacks import apply_attack
    from core.detector import verify
    from core.embedder import embed, extract, prepare_watermark
    from core.metrics import ber, psnr
    from core.visualize import render_tamper_overlay

    img = np.zeros((4, 4, 3), dtype=np.uint8)
    wm = np.zeros((4, 4), dtype=np.uint8)
    fns = [
        (prepare_watermark, (img, (4, 4))),
        (embed, (img, wm)),
        (extract, (img,)),
        (verify, (img, wm)),
        (apply_attack, (img, "noise")),
        (render_tamper_overlay, (img, wm)),
        (psnr, (img, img)),
        (ber, (wm, wm)),
    ]
    for fn, args in fns:
        with pytest.raises(NotImplementedError):
            fn(*args)
