"""Tema visual VeriMark — sistem desain & komponen HTML untuk Streamlit.

Arah desain: *berkas pemeriksaan*. Kanvas kertas sejuk, permukaan putih,
garis rambut tipis, judul serif editorial (Newsreader), dan angka monospace.
Warna semantik dipakai hanya untuk status: teal = integritas, hijau = asli,
crimson = termanipulasi, amber = peringatan.

Token dasar (warna, radius, font) hidup di ``.streamlit/config.toml`` sebagai
tema native Streamlit. ``CSS`` di bawah hanya menata komponen kustom dan
merapikan detail yang tidak dijangkau opsi tema.
"""

from __future__ import annotations

import html
from collections.abc import Iterable, Mapping

import streamlit as st

# Token desain — dipakai baik oleh CSS maupun komponen Python.
ACCENT = "#0e7a6a"
ACCENT_2 = "#2a5b8e"
OK = "#17795e"
BAD = "#b8324b"
WARN = "#9a6b10"

CSS = """
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:opsz,wght@6..72,500;6..72,600&family=JetBrains+Mono:wght@500;700&display=swap');

:root {
  /* Permukaan */
  --vm-canvas: #f3f7f5;
  --vm-surface: #ffffff;
  --vm-sunken: #edf2f0;

  /* Teks */
  --vm-ink: #13201d;
  --vm-muted: #5f706c;
  --vm-faint: #667570;

  /* Garis */
  --vm-line: #dfe7e4;
  --vm-line-strong: #cbd8d3;

  /* Aksen & status */
  --vm-accent: #0e7a6a;
  --vm-accent-deep: #0a5c50;
  --vm-accent-wash: #e9f4f1;
  --vm-ok: #17795e;
  --vm-ok-wash: #eaf5f0;
  --vm-bad: #b8324b;
  --vm-bad-wash: #fdeef0;
  --vm-warn: #9a6b10;
  --vm-warn-wash: #fdf4e4;
  --vm-info: #2a5b8e;
  --vm-info-wash: #edf2fa;

  /* Bentuk */
  --vm-radius: 16px;
  --vm-radius-sm: 12px;
  --vm-shadow: 0 1px 2px rgba(19, 32, 29, 0.05), 0 12px 28px -22px rgba(19, 32, 29, 0.45);

  /* Tipografi */
  --vm-font: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  --vm-display: 'Newsreader', Georgia, 'Times New Roman', serif;
  --vm-mono: 'JetBrains Mono', ui-monospace, 'Cascadia Code', Consolas, monospace;
}

/* ---------- Kanvas & tipografi dasar ---------- */
html, body, .stApp, [class*="css"] {
  font-family: var(--vm-font);
}

.stApp {
  background:
    radial-gradient(900px 420px at 8% -8%, rgba(14, 122, 106, 0.055), transparent 62%),
    radial-gradient(760px 380px at 100% 0%, rgba(42, 91, 142, 0.05), transparent 58%),
    var(--vm-canvas);
  color: var(--vm-ink);
}

[data-testid="stHeader"] {
  background: transparent;
}

.block-container {
  max-width: 1180px;
  padding-top: 1.7rem;
  padding-bottom: 3rem;
}

/* Serif hanya untuk judul besar; label antarmuka tetap sans. */
h1, h2 {
  font-family: var(--vm-display);
  color: var(--vm-ink);
  letter-spacing: -0.01em;
}

h3, h4, h5, h6 {
  font-family: var(--vm-font);
  color: var(--vm-ink);
  letter-spacing: -0.005em;
}

p, span, label, li {
  color: var(--vm-ink);
}

a {
  color: var(--vm-accent-deep);
  text-decoration: none;
  border-bottom: 1px solid rgba(14, 122, 106, 0.35);
}

a:hover {
  border-bottom-color: var(--vm-accent);
}

/* Anchor judul bawaan Streamlit: jangan diberi garis bawah tautan. */
h1 a, h2 a, h3 a, h4 a, h5 a, h6 a {
  border-bottom: 0;
}

[data-testid="stCaptionContainer"] p,
.stCaptionContainer p,
small {
  color: var(--vm-muted);
}

hr {
  border-color: var(--vm-line);
}

/* ---------- Sidebar ---------- */
[data-testid="stSidebar"] {
  background: #eff4f2;
  border-right: 1px solid var(--vm-line);
}

[data-testid="stSidebar"] .block-container {
  padding-top: 1.2rem;
}

[data-testid="stSidebar"] h4 {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--vm-muted);
  margin-bottom: 0.35rem;
}

/* ---------- Tabs sebagai segmented control ---------- */
.stTabs [role="tablist"],
.stTabs [data-baseweb="tab-list"] {
  display: flex;
  align-items: center;
  gap: 4px;
  background: var(--vm-sunken);
  border: 1px solid var(--vm-line);
  border-radius: 14px;
  padding: 5px;
  margin-bottom: 1.5rem;
}

.stTabs [data-testid="stTab"],
.stTabs [role="tab"],
.stTabs [data-baseweb="tab"] {
  display: flex;
  align-items: center;
  justify-content: center;
  height: auto;
  padding: 10px 18px;
  border-radius: 10px;
  font-weight: 600;
  font-size: 14px;
  letter-spacing: 0;
  color: var(--vm-muted);
  background: transparent;
  transition: background 0.16s ease, color 0.16s ease, box-shadow 0.16s ease;
}

.stTabs [data-testid="stTab"] p,
.stTabs [role="tab"] p {
  margin: 0;
  color: inherit !important;
  font-weight: inherit;
  font-size: inherit;
}

.stTabs [data-testid="stTab"]:hover,
.stTabs [role="tab"]:hover {
  color: var(--vm-ink);
  background: rgba(255, 255, 255, 0.7);
}

.stTabs [role="tab"][aria-selected="true"],
.stTabs [data-testid="stTab"][aria-selected="true"],
.stTabs [aria-selected="true"] {
  background: var(--vm-surface) !important;
  color: var(--vm-accent-deep) !important;
  box-shadow: 0 1px 2px rgba(19, 32, 29, 0.08);
}

.stTabs [role="tab"][aria-selected="true"] p,
.stTabs [data-testid="stTab"][aria-selected="true"] p {
  color: var(--vm-accent-deep) !important;
}

.stTabs .react-aria-SelectionIndicator,
.stTabs [data-baseweb="tab-highlight"],
.stTabs [data-baseweb="tab-border"] {
  display: none !important;
}

/* ---------- Tombol ---------- */
.stButton > button,
.stDownloadButton > button {
  border-radius: 10px;
  border: 1px solid var(--vm-line-strong);
  background: var(--vm-surface);
  color: var(--vm-ink);
  font-weight: 600;
  padding: 0.5rem 1rem;
  box-shadow: 0 1px 2px rgba(19, 32, 29, 0.04);
  transition: background 0.16s ease, border-color 0.16s ease, color 0.16s ease;
}

.stButton > button:hover,
.stDownloadButton > button:hover {
  border-color: var(--vm-accent);
  background: var(--vm-accent-wash);
  color: var(--vm-accent-deep);
}

[data-testid="stBaseButton-primary"] {
  background: var(--vm-accent) !important;
  border: 1px solid var(--vm-accent) !important;
  color: #ffffff !important;
  box-shadow: 0 10px 22px -14px rgba(14, 122, 106, 0.9);
}

[data-testid="stBaseButton-primary"]:hover {
  background: var(--vm-accent-deep) !important;
  border-color: var(--vm-accent-deep) !important;
  color: #ffffff !important;
}

/* ---------- Fokus keyboard ---------- */
button:focus-visible,
a:focus-visible,
input:focus-visible,
[role="tab"]:focus-visible,
[role="radio"]:focus-visible {
  outline: 2px solid var(--vm-accent) !important;
  outline-offset: 2px !important;
}

/* ---------- Panel berbingkai (st.container(border=True, key="vm-panel-*")) ---------- */
[class*="st-key-vm-panel"] {
  background: var(--vm-surface);
  border: 1px solid var(--vm-line) !important;
  border-radius: var(--vm-radius);
  box-shadow: var(--vm-shadow);
}

/* ---------- Input & uploader ---------- */
[data-testid="stFileUploaderDropzone"] {
  background: #fbfdfc;
  border: 1px dashed var(--vm-line-strong);
  border-radius: var(--vm-radius-sm);
  transition: border-color 0.16s ease, background 0.16s ease;
}

[data-testid="stFileUploaderDropzone"]:hover {
  border-color: var(--vm-accent);
  background: var(--vm-accent-wash);
}

[data-testid="stFileUploaderDropzone"] small {
  color: var(--vm-muted);
}

[data-baseweb="input"],
[data-baseweb="select"] > div,
[data-baseweb="base-input"],
[data-testid="stNumberInputContainer"],
[data-testid="stTextInputContainer"],
[data-testid="stSelectbox"] [role="group"],
[data-testid="stMultiSelect"] [role="group"] {
  background: var(--vm-surface) !important;
  border-color: var(--vm-line-strong) !important;
  border-radius: 10px !important;
  color: var(--vm-ink) !important;
}

[data-testid="stNumberInputContainer"] button {
  color: var(--vm-ink);
}

[data-testid="stNumberInputContainer"] button:hover {
  background: var(--vm-sunken);
}

[role="listbox"],
[data-baseweb="popover"] {
  background: var(--vm-surface) !important;
  color: var(--vm-ink) !important;
  border: 1px solid var(--vm-line) !important;
  box-shadow: 0 14px 34px -20px rgba(19, 32, 29, 0.55);
}

[role="option"] {
  color: var(--vm-ink) !important;
}

[role="option"]:hover,
[role="option"][aria-selected="true"] {
  background: var(--vm-accent-wash) !important;
  color: var(--vm-accent-deep) !important;
}

input, textarea {
  color: var(--vm-ink) !important;
}

[data-testid="stSlider"] [role="slider"] {
  box-shadow: 0 0 0 2px rgba(14, 122, 106, 0.2);
}

[data-testid="stAlert"] {
  border-radius: var(--vm-radius-sm);
}

[data-testid="stExpander"] {
  border: 1px solid var(--vm-line);
  border-radius: var(--vm-radius-sm);
  background: var(--vm-surface);
}

/* ---------- Gambar ---------- */
[data-testid="stImage"] img {
  border-radius: var(--vm-radius-sm);
  border: 1px solid var(--vm-line);
  display: block;
  background: var(--vm-surface);
}

[data-testid="stImageCaption"] {
  color: var(--vm-muted) !important;
  font-size: 12.5px;
}

/* ---------- Komponen kustom ---------- */
.vm-hero {
  position: relative;
  overflow: hidden;
  padding: 30px 32px 28px;
  border-radius: 22px;
  border: 1px solid var(--vm-line);
  background:
    radial-gradient(620px 300px at 6% 0%, rgba(14, 122, 106, 0.07), transparent 62%),
    linear-gradient(180deg, #ffffff, #fbfdfc);
  margin-bottom: 22px;
  box-shadow: var(--vm-shadow);
}

.vm-hero::after {
  content: "";
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(19, 32, 29, 0.045) 1px, transparent 1px),
    linear-gradient(90deg, rgba(19, 32, 29, 0.045) 1px, transparent 1px);
  background-size: 30px 30px;
  -webkit-mask-image: linear-gradient(180deg, rgba(0, 0, 0, 0.5), transparent 72%);
  mask-image: linear-gradient(180deg, rgba(0, 0, 0, 0.5), transparent 72%);
  pointer-events: none;
}

.vm-brandrow {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 18px;
}

.vm-mark {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: var(--vm-accent);
  color: #ffffff;
  font-weight: 700;
  font-size: 15px;
}

.vm-wordmark {
  font-weight: 700;
  font-size: 17px;
  letter-spacing: -0.01em;
}

.vm-hero h1 {
  position: relative;
  z-index: 1;
  font-family: var(--vm-display);
  font-size: clamp(27px, 3.5vw, 40px);
  line-height: 1.1;
  letter-spacing: -0.015em;
  font-weight: 600;
  margin: 0 0 10px;
  max-width: 22ch;
  text-wrap: balance;
  color: var(--vm-ink);
}

.vm-hero p {
  position: relative;
  z-index: 1;
  margin: 0;
  max-width: 68ch;
  color: var(--vm-muted);
  font-size: 15px;
  line-height: 1.6;
}

/* Alur tiga langkah: memang berurutan, jadi nomornya informatif. */
.vm-steps {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(196px, 1fr));
  gap: 10px;
  margin: 22px 0 0;
  padding: 0;
  list-style: none;
  counter-reset: vm-step;
}

.vm-steps li {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 12px 13px;
  border: 1px solid var(--vm-line);
  border-radius: var(--vm-radius-sm);
  background: rgba(255, 255, 255, 0.78);
}

.vm-steps .n {
  flex: 0 0 auto;
  width: 22px;
  height: 22px;
  border-radius: 7px;
  display: grid;
  place-items: center;
  background: var(--vm-accent-wash);
  color: var(--vm-accent-deep);
  font-family: var(--vm-mono);
  font-size: 11.5px;
  font-weight: 700;
}

.vm-steps .t {
  font-size: 13.5px;
  font-weight: 600;
  line-height: 1.35;
  color: var(--vm-ink);
}

.vm-steps .s {
  display: block;
  margin-top: 3px;
  font-size: 12px;
  font-weight: 400;
  line-height: 1.45;
  color: var(--vm-muted);
}

.vm-sec {
  margin: 2px 0 20px;
}

.vm-kicker {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-family: var(--vm-mono);
  font-size: 11.5px;
  letter-spacing: 0.02em;
  color: var(--vm-accent-deep);
  background: var(--vm-accent-wash);
  border-radius: 999px;
  padding: 3px 10px;
  margin-bottom: 10px;
}

.vm-sec h2 {
  font-family: var(--vm-display);
  font-size: 26px;
  letter-spacing: -0.01em;
  font-weight: 600;
  margin: 0 0 6px;
  color: var(--vm-ink);
}

.vm-sec p {
  margin: 0;
  max-width: 74ch;
  color: var(--vm-muted);
  font-size: 14px;
  line-height: 1.6;
}

.vm-metrics {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(158px, 1fr));
  gap: 10px;
  margin: 16px 0 8px;
}

.vm-metric {
  padding: 14px 16px;
  border-radius: var(--vm-radius-sm);
  border: 1px solid var(--vm-line);
  background: var(--vm-surface);
  box-shadow: 0 1px 2px rgba(19, 32, 29, 0.04);
}

.vm-metric .k {
  font-size: 12px;
  font-weight: 500;
  color: var(--vm-muted);
  margin-bottom: 8px;
}

.vm-metric .v {
  font-family: var(--vm-mono);
  font-size: 23px;
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1;
  color: var(--vm-ink);
  font-variant-numeric: tabular-nums;
}

.vm-metric .u {
  font-family: var(--vm-font);
  font-size: 12px;
  font-weight: 600;
  color: var(--vm-muted);
  margin-left: 3px;
}

.vm-metric .h {
  margin-top: 8px;
  font-size: 12px;
  color: var(--vm-faint);
  line-height: 1.45;
}

.vm-metric.ok .v { color: var(--vm-ok); }
.vm-metric.bad .v { color: var(--vm-bad); }
.vm-metric.warn .v { color: var(--vm-warn); }

.vm-verdict {
  display: flex;
  align-items: center;
  gap: 15px;
  padding: 18px 20px;
  border-radius: var(--vm-radius);
  border: 1px solid;
  margin: 2px 0 6px;
}

.vm-verdict .icon {
  flex: 0 0 auto;
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  font-size: 20px;
  font-weight: 700;
  background: #ffffff;
}

.vm-verdict .t {
  font-size: 18px;
  font-weight: 700;
  letter-spacing: -0.01em;
  margin-bottom: 3px;
}

.vm-verdict .s {
  font-size: 13px;
  color: var(--vm-muted);
  line-height: 1.5;
}

.vm-verdict.ok {
  background: var(--vm-ok-wash);
  border-color: #c6e6d7;
}

.vm-verdict.ok .icon {
  color: var(--vm-ok);
  border: 1px solid #c6e6d7;
}

.vm-verdict.ok .t { color: #10603f; }

.vm-verdict.bad {
  background: var(--vm-bad-wash);
  border-color: #f3cdd4;
}

.vm-verdict.bad .icon {
  color: var(--vm-bad);
  border: 1px solid #f3cdd4;
}

.vm-verdict.bad .t { color: var(--vm-bad); }

.vm-verdict.info {
  background: var(--vm-info-wash);
  border-color: #cfdff2;
}

.vm-verdict.info .icon {
  color: var(--vm-info);
  border: 1px solid #cfdff2;
}

.vm-verdict.info .t { color: var(--vm-info); }

.vm-empty {
  padding: 44px 26px;
  text-align: center;
  border: 1px dashed var(--vm-line-strong);
  border-radius: var(--vm-radius);
  background: #fbfdfc;
  color: var(--vm-muted);
}

.vm-empty .big {
  display: inline-grid;
  place-items: center;
  width: 46px;
  height: 46px;
  border-radius: 14px;
  background: var(--vm-accent-wash);
  color: var(--vm-accent-deep);
  font-size: 21px;
  margin-bottom: 14px;
}

.vm-empty .t {
  font-size: 15.5px;
  font-weight: 700;
  color: var(--vm-ink);
  margin-bottom: 5px;
}

.vm-empty .s {
  font-size: 13px;
  line-height: 1.6;
  max-width: 48ch;
  margin: 0 auto;
  color: var(--vm-muted);
}

.vm-footer {
  margin-top: 34px;
  padding-top: 16px;
  border-top: 1px solid var(--vm-line);
  display: flex;
  flex-wrap: wrap;
  gap: 8px 18px;
  justify-content: space-between;
  font-size: 12px;
  color: var(--vm-faint);
}

.vm-footer code {
  font-family: var(--vm-mono);
  font-size: 11.5px;
  color: var(--vm-accent-deep);
  background: var(--vm-accent-wash);
  border-radius: 5px;
  padding: 1px 5px;
}

.vm-session {
  display: flex;
  flex-direction: column;
  gap: 7px;
  margin: 4px 0 14px;
}

.vm-session .row {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12.5px;
  color: var(--vm-muted);
}

.vm-session .dot {
  width: 7px;
  height: 7px;
  border-radius: 99px;
  flex: 0 0 auto;
  background: #c6d3ce;
}

.vm-session .dot.on {
  background: var(--vm-ok);
  box-shadow: 0 0 0 3px rgba(23, 121, 94, 0.14);
}

.vm-sidebrand {
  display: flex;
  align-items: center;
  gap: 10px;
  padding-bottom: 14px;
  margin-bottom: 14px;
  border-bottom: 1px solid var(--vm-line);
}

.vm-sidebrand .mark {
  width: 30px;
  height: 30px;
  border-radius: 9px;
  display: grid;
  place-items: center;
  background: var(--vm-accent);
  color: #ffffff;
  font-weight: 700;
  font-size: 14px;
}

.vm-sidebrand .wm {
  font-weight: 700;
  font-size: 15.5px;
  letter-spacing: -0.01em;
  color: var(--vm-ink);
}

.vm-sidebrand .tag {
  font-family: var(--vm-mono);
  font-size: 9.5px;
  letter-spacing: 0.06em;
  color: var(--vm-muted);
}

/* Scrollbar halus */
::-webkit-scrollbar { width: 10px; height: 10px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb {
  background: #cfdbd6;
  border-radius: 99px;
  border: 2px solid transparent;
  background-clip: content-box;
}

/* Hormati preferensi pengguna */
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after {
    animation-duration: 0.001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.001ms !important;
    scroll-behavior: auto !important;
  }
}

/* Layar sempit: biarkan tab membungkus alih-alih tergeser keluar layar. */
@media (max-width: 720px) {
  .stTabs [role="tablist"] {
    flex-wrap: wrap;
    overflow-x: visible;
  }

  .stTabs [role="tab"] {
    flex: 1 1 auto;
    padding: 9px 10px;
    font-size: 13px;
  }

  .vm-hero {
    padding: 24px 20px 22px;
  }

  .vm-hero h1 {
    max-width: none;
  }
}
"""


def inject_theme() -> None:
    """Pasang stylesheet global ke halaman Streamlit."""
    st.markdown(f"<style>{CSS}</style>", unsafe_allow_html=True)


def hero() -> None:
    """Header produk: judul, penjelasan satu paragraf, dan alur tiga langkah."""
    st.markdown(
        """
        <section class="vm-hero">
          <div class="vm-brandrow">
            <span class="vm-mark" aria-hidden="true">◆</span>
            <span class="vm-wordmark">VeriMark</span>
          </div>
          <h1>Periksa keaslian bukti digital, piksel demi piksel.</h1>
          <p>
            Sisipkan watermark tak terlihat ke sebuah citra. Kalau nanti ada yang
            mengubah satu piksel saja, VeriMark menunjukkan bagian mana yang berubah
            — bukan sekadar menilai “asli” atau “palsu”.
          </p>
          <ol class="vm-steps">
            <li>
              <span class="n" aria-hidden="true">1</span>
              <span class="t">Sisipkan watermark
                <span class="s">Citra dan logo menjadi satu berkas PNG bertanda.</span>
              </span>
            </li>
            <li>
              <span class="n" aria-hidden="true">2</span>
              <span class="t">Simulasikan manipulasi
                <span class="s">Coba hapus, tempel, ubah kecerahan, atau beri noise.</span>
              </span>
            </li>
            <li>
              <span class="n" aria-hidden="true">3</span>
              <span class="t">Periksa keaslian
                <span class="s">Lihat status akhir dan peta piksel yang rusak.</span>
              </span>
            </li>
          </ol>
        </section>
        """,
        unsafe_allow_html=True,
    )


def section(kicker: str, title: str, description: str = "") -> None:
    """Judul bagian dengan penanda langkah."""
    st.markdown(
        f"""
        <div class="vm-sec">
          <div class="vm-kicker">{html.escape(kicker)}</div>
          <h2>{html.escape(title)}</h2>
          {f"<p>{html.escape(description)}</p>" if description else ""}
        </div>
        """,
        unsafe_allow_html=True,
    )


def _metric_html(card: Mapping[str, str]) -> str:
    tone = card.get("tone", "")
    unit = f'<span class="u">{html.escape(card["unit"])}</span>' if card.get("unit") else ""
    hint = f'<div class="h">{html.escape(card["hint"])}</div>' if card.get("hint") else ""
    return (
        f'<div class="vm-metric {html.escape(tone)}">'
        f'<div class="k">{html.escape(card["label"])}</div>'
        f'<div class="v">{html.escape(card["value"])}{unit}</div>'
        f"{hint}</div>"
    )


def metric_row(cards: Iterable[Mapping[str, str]]) -> str:
    """HTML grid kartu metrik (label, value, unit, hint, tone)."""
    cells = "".join(_metric_html(card) for card in cards)
    return f'<div class="vm-metrics">{cells}</div>'


def status_badge(verified: bool, title: str, subtitle: str, tone: str | None = None) -> str:
    """HTML badge verdict besar: hijau (asli), merah (tamper), atau info."""
    tone = tone or ("ok" if verified else "bad")
    icon = {"ok": "✓", "bad": "!", "info": "i"}.get(tone, "i")
    return (
        f'<div class="vm-verdict {html.escape(tone)}" role="status">'
        f'<div class="icon" aria-hidden="true">{icon}</div>'
        f'<div><div class="t">{html.escape(title)}</div>'
        f'<div class="s">{html.escape(subtitle)}</div></div></div>'
    )


def empty_state(icon: str, title: str, description: str) -> str:
    """HTML empty state untuk panel hasil yang belum berisi."""
    return (
        f'<div class="vm-empty"><div class="big" aria-hidden="true">{icon}</div>'
        f'<div class="t">{html.escape(title)}</div>'
        f'<div class="s">{html.escape(description)}</div></div>'
    )


def session_rows(items: Iterable[tuple[str, bool]]) -> str:
    """Indikator status sesi di sidebar."""
    rows = "".join(
        f'<div class="row"><span class="dot {"on" if ready else ""}" aria-hidden="true"></span>'
        f"{html.escape(label)}</div>"
        for label, ready in items
    )
    return f'<div class="vm-session">{rows}</div>'
