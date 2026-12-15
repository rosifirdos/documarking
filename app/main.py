"""VeriMark — entry point aplikasi web Streamlit.

Tiga tab: Embed / Simulate Attack / Verify (FR-01, FR-02, FR-03).
Implementasi penuh di Fase 5 — saat ini placeholder agar struktur siap.
"""

import streamlit as st

st.set_page_config(page_title="VeriMark", page_icon="🛡️", layout="wide")

st.title("VeriMark — Integritas & Tamper Proofing Bukti Digital")
st.info(
    "Antarmuka penuh diimplementasikan pada Fase 5 (IMPLEMENTATION_PLAN.md). "
    "Saat ini modul `core/` sedang dibangun bertahap."
)

tab_embed, tab_attack, tab_verify = st.tabs(["Embed", "Simulate Attack", "Verify"])

with tab_embed:
    st.subheader("Mode Registrasi / Embed")
    st.write("Unggah citra asli + pilih logo watermark → sisipkan LSB → unduh `.png`.")

with tab_attack:
    st.subheader("Mode Simulasi Serangan")
    st.write("Pilih manipulasi: Deletion / Insertion / Brightness / Noise.")

with tab_verify:
    st.subheader("Mode Verifikasi / Detect")
    st.write("Ekstraksi LSB → status ASLI / TERMANIPULASI + tamper map.")
