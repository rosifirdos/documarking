"""Matriks uji Fase 6 — PRD Bab 8 + benchmark NFR-2, sebagai assertion otomatis.

Skenario yang diverifikasi (sesuai IMPLEMENTATION_PLAN.md Fase 6a):

===== ================================== ====================================
Uji   Skenario                           Kriteria lulus
===== ================================== ====================================
1     Tanpa serangan (embed → verify)    BER = 0%, VERIFIED, PSNR > 40 dB
2     Deletion                           XOR nol di luar area, lokal ≥ 5%
3     Insertion                          XOR nol di luar objek, lokal ≥ 5%
4     Brightness/contrast                BER ≥ 40%, semua kuadran ≥ 25%
===== ================================== ====================================

Setiap uji dijalankan pada 4 citra uji (512² dan 1024²). Laporan
``docs/hasil_pengujian.md`` dihasilkan dari harness yang sama, dan test
terakhir memastikan angka yang terdokumentasi masih sinkron dengan eksekusi
saat ini.
"""

from __future__ import annotations

import json

import pytest

from tools.attack_matrix import (
    ATTACKS,
    BRIGHTNESS_MIN_BER,
    BRIGHTNESS_MIN_QUADRANT_BER,
    CASES,
    LOCAL_MIN_BER,
    MAX_SECONDS,
    PERF_RUNS,
    PERF_SIZE,
    PSNR_MIN_DB,
    REPORT_JSON,
    REPORT_MD,
    TEST_IMAGE_NAMES,
    MatrixCase,
    benchmark_embed_extract,
    case_by,
    evaluate,
    make_test_images,
    run_matrix,
)


# --------------------------------------------------------------------------- #
# Fixture modul — matriks dijalankan sekali, dipakai semua test
# --------------------------------------------------------------------------- #
@pytest.fixture(scope="module")
def matrix() -> list[MatrixCase]:
    return run_matrix(make_test_images())


@pytest.fixture(scope="module")
def perf():
    return benchmark_embed_extract(make_test_images()["foto_tekstur_1024"])


# --------------------------------------------------------------------------- #
# Cakupan matriks
# --------------------------------------------------------------------------- #
def test_matrix_covers_required_scenarios(matrix: list[MatrixCase]) -> None:
    """≥ 3 citra uji (512² & 1024²) × 4 skenario, tanpa duplikasi."""
    assert len(TEST_IMAGE_NAMES) >= 3
    assert {case.image for case in matrix} == set(TEST_IMAGE_NAMES)
    assert {case.attack for case in matrix} == set(CASES)
    assert len(matrix) == len(TEST_IMAGE_NAMES) * len(CASES)

    sizes = {(case.width, case.height) for case in matrix}
    assert (512, 512) in sizes, "matriks harus mencakup citra 512×512"
    assert (1024, 1024) in sizes, "matriks harus mencakup citra 1024×1024"


def test_matrix_inputs_are_deterministic() -> None:
    """Citra uji reproducible — angka laporan bisa diulang persis."""
    a = make_test_images()
    b = make_test_images()
    for name in TEST_IMAGE_NAMES:
        assert a[name].shape == b[name].shape
        assert (a[name] == b[name]).all(), f"citra {name} tidak deterministik"


# --------------------------------------------------------------------------- #
# Uji 1 — Tanpa serangan
# --------------------------------------------------------------------------- #
@pytest.mark.parametrize("image_name", TEST_IMAGE_NAMES)
def test_uji1_intact_image_verified(matrix: list[MatrixCase], image_name: str) -> None:
    case = case_by(matrix, image_name, "none")

    assert case.status == "VERIFIED"
    assert case.ber == 0.0, "watermark harus terekstraksi utuh 100%"
    assert case.xor_pixels == 0
    assert case.psnr_db > PSNR_MIN_DB, f"PSNR {case.psnr_db:.2f} dB <= {PSNR_MIN_DB} dB"
    assert case.elapsed_ms < MAX_SECONDS * 1000.0


# --------------------------------------------------------------------------- #
# Uji 2 & 3 — Serangan lokal (deletion / insertion)
# --------------------------------------------------------------------------- #
@pytest.mark.parametrize("image_name", TEST_IMAGE_NAMES)
def test_uji2_deletion_localized(matrix: list[MatrixCase], image_name: str) -> None:
    case = case_by(matrix, image_name, "deletion")

    assert case.status == "TAMPERED"
    # Tidak ada bit rusak di luar area yang dihapus...
    assert case.outside_ber == 0.0
    # ...dan area yang dihapus memang rusak.
    assert case.local_ber is not None and case.local_ber >= LOCAL_MIN_BER
    # Kerusakan terkonsentrasi: BER global jauh lebih kecil dari BER lokal.
    assert case.ber < case.local_ber


@pytest.mark.parametrize("image_name", TEST_IMAGE_NAMES)
def test_uji3_insertion_localized(matrix: list[MatrixCase], image_name: str) -> None:
    case = case_by(matrix, image_name, "insertion")

    assert case.status == "TAMPERED"
    assert case.outside_ber == 0.0
    assert case.local_ber is not None and case.local_ber >= LOCAL_MIN_BER
    assert case.ber < case.local_ber


@pytest.mark.parametrize("attack", ["deletion", "insertion"])
def test_local_attacks_touch_only_their_region(
    matrix: list[MatrixCase], attack: str
) -> None:
    """XOR benar-benar nol di luar area: tamper localization presisi piksel."""
    for case in matrix:
        if case.attack != attack:
            continue
        assert case.outside_ber == 0.0, f"{case.image}: XOR bocor di luar area"
        assert case.ber > 0.0, f"{case.image}: serangan tidak terdeteksi"


# --------------------------------------------------------------------------- #
# Uji 4 — Serangan global (brightness/contrast)
# --------------------------------------------------------------------------- #
@pytest.mark.parametrize("image_name", TEST_IMAGE_NAMES)
def test_uji4_brightness_spreads_globally(
    matrix: list[MatrixCase], image_name: str
) -> None:
    case = case_by(matrix, image_name, "brightness")

    assert case.status == "TAMPERED"
    assert case.ber >= BRIGHTNESS_MIN_BER, (
        f"BER global {case.ber:.2f}% < {BRIGHTNESS_MIN_BER}% — kerusakan kurang menyebar"
    )
    # Keempat kuadran ikut rusak (bukan terlokalisasi di satu sudut).
    assert min(case.quadrant_ber) >= BRIGHTNESS_MIN_QUADRANT_BER
    assert case.outside_ber is None, "serangan global tidak punya area lokal"


# --------------------------------------------------------------------------- #
# Semua serangan terdeteksi & tetap di bawah NFR-2
# --------------------------------------------------------------------------- #
@pytest.mark.parametrize("attack", ATTACKS)
def test_every_attack_is_detected(matrix: list[MatrixCase], attack: str) -> None:
    cases = [case for case in matrix if case.attack == attack]
    assert len(cases) == len(TEST_IMAGE_NAMES)
    assert all(case.status == "TAMPERED" for case in cases)
    assert all(case.xor_pixels > 0 for case in cases)


def test_all_cells_finish_within_nfr2(matrix: list[MatrixCase]) -> None:
    """Setiap sel matriks (serangan + verifikasi) selesai < 2 detik."""
    slowest = max(matrix, key=lambda case: case.elapsed_ms)
    assert slowest.elapsed_ms < MAX_SECONDS * 1000.0, (
        f"{slowest.image}/{slowest.attack} butuh {slowest.elapsed_ms:.1f} ms"
    )


# --------------------------------------------------------------------------- #
# Benchmark NFR-2
# --------------------------------------------------------------------------- #
def test_benchmark_nfr2_embed_extract(perf) -> None:
    assert (perf.height, perf.width) == PERF_SIZE
    assert perf.runs == PERF_RUNS
    assert perf.embed_avg_ms < MAX_SECONDS * 1000.0
    assert perf.extract_avg_ms < MAX_SECONDS * 1000.0
    assert perf.total_avg_ms < MAX_SECONDS * 1000.0
    assert perf.passed
    assert perf.embed_min_ms <= perf.embed_avg_ms <= perf.embed_max_ms


# --------------------------------------------------------------------------- #
# Kriteria & laporan terdokumentasi
# --------------------------------------------------------------------------- #
def test_all_documented_criteria_pass(matrix: list[MatrixCase], perf) -> None:
    checks = evaluate(matrix, perf)
    failed = [check.test for check in checks if not check.passed]
    assert not failed, f"Kriteria gagal: {failed}"


@pytest.mark.parametrize(
    "heading",
    [
        "# Hasil Pengujian VeriMark (Fase 6)",
        "## 3. Matriks Uji (PRD Bab 8)",
        "### Uji 1 — Tanpa Serangan",
        "### Uji 2 — Deletion Attack",
        "### Uji 3 — Insertion Attack",
        "### Uji 4 — Brightness/Contrast Attack",
        "## 5. Benchmark Performa (NFR-2)",
        "## 8. Batasan Sistem (PRD Bab 9)",
    ],
)
def test_report_documents_every_scenario(heading: str) -> None:
    assert REPORT_MD.exists(), "dokumen hasil_pengujian.md belum dibuat"
    assert heading in REPORT_MD.read_text(encoding="utf-8")


def test_documented_numbers_match_current_run(matrix: list[MatrixCase]) -> None:
    """Angka di JSON hasil pengujian harus berasal dari implementasi saat ini.

    Toleransi 0.5 poin persen dipakai karena rendering teks ``cv2.putText``
    (serangan insertion) dapat berbeda tipis antar build OpenCV, sedangkan
    status dan besaran harus tetap sama.
    """
    assert REPORT_JSON.exists(), (
        "docs/hasil_pengujian.json belum ada — jalankan `python scripts/generate_report.py`"
    )
    payload = json.loads(REPORT_JSON.read_text(encoding="utf-8"))

    documented = {(case["image"], case["attack"]): case for case in payload["cases"]}
    assert set(documented) == {(case.image, case.attack) for case in matrix}

    for case in matrix:
        doc = documented[(case.image, case.attack)]
        where = f"{case.image}/{case.attack}"
        assert doc["status"] == case.status, where
        assert doc["ber"] == pytest.approx(case.ber, abs=0.5), where
        assert doc["psnr_db"] == pytest.approx(case.psnr_db, abs=0.1), where
        if case.local_ber is not None:
            assert doc["local_ber"] == pytest.approx(case.local_ber, abs=0.5), where
        if case.outside_ber is not None:
            assert doc["outside_ber"] == pytest.approx(case.outside_ber, abs=0.5), where

    assert all(check["passed"] for check in payload["criteria"])
