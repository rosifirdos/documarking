"""Regenerasi ``docs/hasil_pengujian.md``, JSON hasil, dan bukti visual.

Jalankan dari root proyek:

    python scripts/generate_report.py

Skrip menjalankan matriks uji (PRD Bab 8) + benchmark NFR-2 pada citra uji
deterministik, lalu menulis:

- ``docs/hasil_pengujian.md``  — laporan siap pakai untuk laporan akhir
- ``docs/hasil_pengujian.json`` — angka mentah (dibandingkan oleh pytest)
- ``docs/screenshots/matrix_*.png`` — bukti tamper map per skenario

Exit code 1 bila ada kriteria yang gagal, sehingga bisa dipakai di CI.
"""

from __future__ import annotations

import json
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if str(ROOT) not in sys.path:
    sys.path.insert(0, str(ROOT))

from tools.attack_matrix import (  # noqa: E402  (import setelah sys.path)
    REPORT_JSON,
    REPORT_MD,
    benchmark_embed_extract,
    build_payload,
    evaluate,
    make_test_images,
    render_markdown,
    run_matrix,
    save_tamper_evidence,
)


def main() -> int:
    print("[1/4] Menyiapkan citra uji deterministik ...")
    images = make_test_images()

    print("[2/4] Menjalankan matriks uji (tanpa serangan + 3 serangan) ...")
    cases = run_matrix(images)

    print("[3/4] Benchmark embed/extract 1024x1024 (10 run) ...")
    perf = benchmark_embed_extract(images["foto_tekstur_1024"])

    print("[4/4] Menulis laporan, JSON, dan bukti visual ...")
    evidence = save_tamper_evidence(images)
    REPORT_MD.parent.mkdir(parents=True, exist_ok=True)
    REPORT_MD.write_text(render_markdown(cases, perf, evidence), encoding="utf-8")
    REPORT_JSON.write_text(
        json.dumps(build_payload(cases, perf, evidence), indent=2, ensure_ascii=False) + "\n",
        encoding="utf-8",
    )

    print()
    print(f"{'Uji':<34}{'Hasil':<62}{'Status'}")
    print("-" * 110)
    for check in evaluate(cases, perf):
        print(
            f"{check.test:<34}{check.result:<62}"
            f"{'LULUS' if check.passed else 'GAGAL'}"
        )

    print()
    print(f"Laporan  : {REPORT_MD.relative_to(ROOT)}")
    print(f"JSON     : {REPORT_JSON.relative_to(ROOT)}")
    for path in evidence:
        print(f"Screenshot: {path.relative_to(ROOT)}")

    failed = [c.test for c in evaluate(cases, perf) if not c.passed]
    if failed:
        print(f"\n[GAGAL] Kriteria belum lulus: {', '.join(failed)}")
        return 1
    print("\n[OK] Seluruh kriteria matriks uji & NFR-2 lulus.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
