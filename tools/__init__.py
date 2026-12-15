"""Peralatan pendukung Fase 6 — matriks uji, benchmark, dan generator laporan.

``tools`` sengaja dipisah dari ``core`` (algoritma) dan ``tests`` (assertion):
harness di sini boleh melakukan I/O file (aset, screenshot, laporan), sedangkan
``core`` tetap murni tanpa I/O.
"""
