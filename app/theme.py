"""Tema visual VeriMark — sistem desain & komponen HTML untuk Streamlit.

Semua warna, radius, dan tipografi dikunci sebagai token di ``CSS`` agar
tampilan konsisten. Komponen kecil (hero, kartu metrik, badge status, empty
state) dirender sebagai HTML agar tidak bergantung pada komponen bawaan
Streamlit.
"""

from __future__ import annotations

import html
from collections.abc import Iterable, Mapping

import streamlit as st

# Token desain — dipakai baik oleh CSS maupun komponen Python.
ACCENT = "#2dd4bf"
ACCENT_2 = "#38bdf8"
OK = "#34d399"
BAD = "#fb7185"
WARN = "#fbbf24"

CSS = """
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap');

:root {
  --vm-bg: #070b13;
  --vm-text: #e8eef8;
  --vm-muted: #95a4bd;
  --vm-border: rgba(255, 255, 255, 0.09);
  --vm-panel: rgba(255, 255, 255, 0.035);
  --vm-panel-2: rgba(255, 255, 255, 0.06);
  --vm-accent: #2dd4bf;
  --vm-accent-2: #38bdf8;
  --vm-indigo: #818cf8;
  --vm-ok: #34d399;
  --vm-bad: #fb7185;
  --vm-warn: #fbbf24;
  --vm-radius: 18px;
  --vm-font: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  --vm-mono: 'JetBrains Mono', ui-monospace, 'Cascadia Code', Consolas, monospace;
}

/* ---------- Kanvas & tipografi dasar ---------- */
html, body, .stApp, [class*="css"] {
  font-family: var(--vm-font);
}

.stApp {
  background:
    radial-gradient(1100px 560px at 12% -10%, rgba(45, 212, 191, 0.10), transparent 60%),
    radial-gradient(900px 480px at 100% 0%, rgba(129, 140, 248, 0.12), transparent 55%),
    linear-gradient(180deg, #070b13 0%, #0a101d 100%);
  color: var(--vm-text);
}

[data-testid="stHeader"] {
  background: transparent;
}

.block-container {
  max-width: 1240px;
  padding-top: 1.6rem;
  padding-bottom: 3.5rem;
}

h1, h2, h3, h4, h5, h6, p, span, label, li {
  color: var(--vm-text);
}

a { color: var(--vm-accent); }

[data-testid="stCaptionContainer"] p,
.stCaptionContainer p,
small {
  color: var(--vm-muted);
}

hr {
  border-color: var(--vm-border);
}

/* ---------- Sidebar ---------- */
[data-testid="stSidebar"] {
  background: rgba(255, 255, 255, 0.018);
  border-right: 1px solid var(--vm-border);
}

[data-testid="stSidebar"] .block-container {
  padding-top: 1.2rem;
}

/* ---------- Tabs sebagai segmented control ---------- */
.stTabs [role="tablist"],
.stTabs [data-baseweb="tab-list"] {
  display: flex;
  align-items: center;
  gap: 6px;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid var(--vm-border);
  border-radius: 14px;
  padding: 6px;
  margin-bottom: 1.4rem;
}

.stTabs [data-testid="stTab"],
.stTabs [role="tab"],
.stTabs [data-baseweb="tab"] {
  display: flex;
  align-items: center;
  justify-content: center;
  height: auto;
  padding: 10px 22px;
  border-radius: 10px;
  font-weight: 600;
  font-size: 14px;
  letter-spacing: 0.01em;
  color: var(--vm-muted);
  background: transparent;
  transition: background 0.18s ease, color 0.18s ease;
}

.stTabs [data-testid="stTab"] p,
.stTabs [role="tab"] p {
  margin: 0;
  color: inherit !important;
  font-weight: inherit;
}

.stTabs [data-testid="stTab"]:hover,
.stTabs [role="tab"]:hover {
  color: var(--vm-text);
  background: rgba(255, 255, 255, 0.04);
}

.stTabs [role="tab"][aria-selected="true"],
.stTabs [data-testid="stTab"][aria-selected="true"],
.stTabs [aria-selected="true"] {
  background: linear-gradient(135deg, var(--vm-accent), var(--vm-accent-2)) !important;
  color: #04121a !important;
}

.stTabs [role="tab"][aria-selected="true"] p,
.stTabs [data-testid="stTab"][aria-selected="true"] p {
  color: #04121a !important;
}

.stTabs .react-aria-SelectionIndicator,
.stTabs [data-baseweb="tab-highlight"],
.stTabs [data-baseweb="tab-border"] {
  display: none !important;
}

/* ---------- Tombol ---------- */
.stButton > button,
.stDownloadButton > button {
  border-radius: 12px;
  border: 1px solid var(--vm-border);
  background: rgba(255, 255, 255, 0.05);
  color: var(--vm-text);
  font-weight: 600;
  padding: 0.55rem 1.1rem;
  transition: background 0.18s ease, border-color 0.18s ease, transform 0.18s ease;
}

.stButton > button:hover,
.stDownloadButton > button:hover {
  border-color: rgba(45, 212, 191, 0.55);
  background: rgba(45, 212, 191, 0.10);
  color: #d6fff8;
  transform: translateY(-1px);
}

[data-testid="stBaseButton-primary"] {
  background: linear-gradient(135deg, var(--vm-accent), var(--vm-accent-2)) !important;
  border: 1px solid transparent !important;
  color: #04121a !important;
  box-shadow: 0 10px 26px rgba(45, 212, 191, 0.18);
}

[data-testid="stBaseButton-primary"]:hover {
  filter: brightness(1.05);
  color: #04121a !important;
}

/* ---------- Fokus keyboard (jangan hilangkan outline tanpa pengganti) ---------- */
button:focus-visible,
a:focus-visible,
input:focus-visible,
[role="tab"]:focus-visible,
[role="radio"]:focus-visible {
  outline: 2px solid var(--vm-accent) !important;
  outline-offset: 2px !important;
}

/* ---------- Kontainer berbingkai ---------- */
div[data-testid="stVerticalBlockBorderWrapper"] {
  background: linear-gradient(165deg, rgba(255, 255, 255, 0.045), rgba(255, 255, 255, 0.012));
  border: 1px solid var(--vm-border) !important;
  border-radius: var(--vm-radius);
}

/* ---------- Input & uploader ---------- */
[data-testid="stFileUploaderDropzone"] {
  background: rgba(255, 255, 255, 0.025);
  border: 1px dashed rgba(255, 255, 255, 0.18);
  border-radius: 14px;
  transition: border-color 0.18s ease, background 0.18s ease;
}

[data-testid="stFileUploaderDropzone"]:hover {
  border-color: rgba(45, 212, 191, 0.5);
  background: rgba(45, 212, 191, 0.05);
}

[data-baseweb="input"],
[data-baseweb="select"] > div,
[data-baseweb="base-input"],
[data-testid="stNumberInputContainer"],
[data-testid="stTextInputContainer"],
[data-testid="stSelectbox"] [role="group"],
[data-testid="stMultiSelect"] [role="group"] {
  background: rgba(255, 255, 255, 0.04) !important;
  border-color: var(--vm-border) !important;
  border-radius: 10px !important;
  color: var(--vm-text) !important;
}

[data-testid="stNumberInputContainer"] button {
  color: var(--vm-text);
}

[data-testid="stNumberInputContainer"] button:hover {
  background: rgba(255, 255, 255, 0.08);
}

[role="listbox"],
[data-baseweb="popover"] {
  background: #0f1522 !important;
  color: var(--vm-text) !important;
  border: 1px solid var(--vm-border) !important;
}

[role="option"] {
  color: var(--vm-text) !important;
}

[role="option"]:hover,
[role="option"][aria-selected="true"] {
  background: rgba(45, 212, 191, 0.16) !important;
}

input, textarea {
  color: var(--vm-text) !important;
}

[data-testid="stSlider"] [role="slider"] {
  box-shadow: 0 0 0 2px rgba(45, 212, 191, 0.25);
}

[data-testid="stAlert"] {
  border-radius: 14px;
  border: 1px solid var(--vm-border);
}

[data-testid="stExpander"] {
  border: 1px solid var(--vm-border);
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.02);
}

/* ---------- Gambar ---------- */
[data-testid="stImage"] img {
  border-radius: 14px;
  border: 1px solid var(--vm-border);
  display: block;
}

/* ---------- Komponen kustom ---------- */
.vm-hero {
  position: relative;
  overflow: hidden;
  padding: 30px 32px 26px;
  border-radius: 24px;
  border: 1px solid var(--vm-border);
  background:
    radial-gradient(600px 300px at 8% 0%, rgba(45, 212, 191, 0.14), transparent 60%),
    radial-gradient(520px 260px at 92% 10%, rgba(129, 140, 248, 0.12), transparent 55%),
    linear-gradient(160deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.012));
  margin-bottom: 22px;
}

.vm-hero::after {
  content: "";
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(255, 255, 255, 0.035) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
  background-size: 34px 34px;
  -webkit-mask-image: linear-gradient(180deg, rgba(0, 0, 0, 0.55), transparent 78%);
  mask-image: linear-gradient(180deg, rgba(0, 0, 0, 0.55), transparent 78%);
  pointer-events: none;
}

.vm-brandrow {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 16px;
}

.vm-mark {
  width: 36px;
  height: 36px;
  border-radius: 11px;
  display: grid;
  place-items: center;
  background: linear-gradient(135deg, var(--vm-accent), var(--vm-accent-2));
  color: #04121a;
  font-weight: 800;
  font-size: 17px;
  box-shadow: 0 8px 20px rgba(45, 212, 191, 0.25);
}

.vm-wordmark {
  font-weight: 800;
  font-size: 18px;
  letter-spacing: -0.02em;
}

.vm-pill {
  font-family: var(--vm-mono);
  font-size: 10px;
  letter-spacing: 0.16em;
  text-transform: uppercase;
  color: var(--vm-muted);
  border: 1px solid var(--vm-border);
  padding: 5px 11px;
  border-radius: 999px;
}

.vm-hero h1 {
  position: relative;
  z-index: 1;
  font-size: clamp(26px, 3.6vw, 40px);
  line-height: 1.08;
  letter-spacing: -0.03em;
  font-weight: 800;
  margin: 0 0 10px;
  text-wrap: balance;
}

.vm-grad {
  background: linear-gradient(92deg, var(--vm-accent), var(--vm-accent-2) 55%, var(--vm-indigo));
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

.vm-hero p {
  position: relative;
  z-index: 1;
  margin: 0;
  max-width: 76ch;
  color: var(--vm-muted);
  font-size: 15px;
  line-height: 1.65;
}

.vm-chips {
  position: relative;
  z-index: 1;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 18px;
}

.vm-chip {
  font-size: 12px;
  font-weight: 500;
  color: var(--vm-text);
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid var(--vm-border);
  border-radius: 999px;
  padding: 6px 12px;
}

.vm-chip b {
  color: var(--vm-accent);
  font-weight: 600;
}

.vm-sec {
  margin: 2px 0 18px;
}

.vm-kicker {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-family: var(--vm-mono);
  font-size: 11px;
  letter-spacing: 0.16em;
  text-transform: uppercase;
  color: var(--vm-accent);
  margin-bottom: 9px;
}

.vm-kicker::before {
  content: "";
  width: 18px;
  height: 1px;
  background: var(--vm-accent);
  opacity: 0.7;
}

.vm-sec h2 {
  font-size: 22px;
  letter-spacing: -0.02em;
  font-weight: 700;
  margin: 0 0 6px;
}

.vm-sec p {
  margin: 0;
  max-width: 82ch;
  color: var(--vm-muted);
  font-size: 14px;
  line-height: 1.6;
}

.vm-metrics {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 12px;
  margin: 16px 0 6px;
}

.vm-metric {
  padding: 15px 17px;
  border-radius: 16px;
  border: 1px solid var(--vm-border);
  background: linear-gradient(160deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.012));
}

.vm-metric .k {
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--vm-muted);
  margin-bottom: 9px;
}

.vm-metric .v {
  font-family: var(--vm-mono);
  font-size: 25px;
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1;
  color: var(--vm-text);
  font-variant-numeric: tabular-nums;
}

.vm-metric .u {
  font-family: var(--vm-font);
  font-size: 12px;
  font-weight: 600;
  color: var(--vm-muted);
  margin-left: 4px;
}

.vm-metric .h {
  margin-top: 9px;
  font-size: 12px;
  color: var(--vm-muted);
  line-height: 1.4;
}

.vm-metric.ok .v { color: var(--vm-ok); }
.vm-metric.bad .v { color: var(--vm-bad); }
.vm-metric.warn .v { color: var(--vm-warn); }

.vm-verdict {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 20px 22px;
  border-radius: 18px;
  border: 1px solid;
  margin: 2px 0 4px;
}

.vm-verdict .icon {
  flex: 0 0 auto;
  width: 50px;
  height: 50px;
  border-radius: 15px;
  display: grid;
  place-items: center;
  font-size: 23px;
}

.vm-verdict .t {
  font-size: 20px;
  font-weight: 800;
  letter-spacing: -0.02em;
  margin-bottom: 3px;
}

.vm-verdict .s {
  font-size: 13px;
  color: var(--vm-muted);
  line-height: 1.5;
}

.vm-verdict.ok {
  border-color: rgba(52, 211, 153, 0.38);
  background: linear-gradient(120deg, rgba(52, 211, 153, 0.14), rgba(52, 211, 153, 0.02));
}

.vm-verdict.ok .icon {
  background: rgba(52, 211, 153, 0.16);
  color: var(--vm-ok);
}

.vm-verdict.ok .t { color: var(--vm-ok); }

.vm-verdict.bad {
  border-color: rgba(251, 113, 133, 0.38);
  background: linear-gradient(120deg, rgba(251, 113, 133, 0.14), rgba(251, 113, 133, 0.02));
}

.vm-verdict.bad .icon {
  background: rgba(251, 113, 133, 0.16);
  color: var(--vm-bad);
}

.vm-verdict.bad .t { color: var(--vm-bad); }

.vm-verdict.info {
  border-color: rgba(45, 212, 191, 0.38);
  background: linear-gradient(120deg, rgba(45, 212, 191, 0.14), rgba(45, 212, 191, 0.02));
}

.vm-verdict.info .icon {
  background: rgba(45, 212, 191, 0.16);
  color: var(--vm-accent);
}

.vm-verdict.info .t { color: var(--vm-accent); }

.vm-empty {
  padding: 48px 26px;
  text-align: center;
  border: 1px dashed rgba(255, 255, 255, 0.15);
  border-radius: 18px;
  background: rgba(255, 255, 255, 0.015);
  color: var(--vm-muted);
}

.vm-empty .big {
  font-size: 34px;
  margin-bottom: 12px;
  opacity: 0.85;
}

.vm-empty .t {
  font-size: 16px;
  font-weight: 700;
  color: var(--vm-text);
  margin-bottom: 6px;
}

.vm-empty .s {
  font-size: 13px;
  line-height: 1.6;
  max-width: 46ch;
  margin: 0 auto;
}

.vm-footer {
  margin-top: 34px;
  padding-top: 18px;
  border-top: 1px solid var(--vm-border);
  display: flex;
  flex-wrap: wrap;
  gap: 8px 18px;
  justify-content: space-between;
  font-size: 12px;
  color: var(--vm-muted);
}

.vm-footer code {
  font-family: var(--vm-mono);
  color: var(--vm-accent);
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
  width: 8px;
  height: 8px;
  border-radius: 99px;
  flex: 0 0 auto;
  background: rgba(255, 255, 255, 0.2);
}

.vm-session .dot.on {
  background: var(--vm-ok);
  box-shadow: 0 0 8px rgba(52, 211, 153, 0.6);
}

.vm-sidebrand {
  display: flex;
  align-items: center;
  gap: 10px;
  padding-bottom: 14px;
  margin-bottom: 14px;
  border-bottom: 1px solid var(--vm-border);
}

.vm-sidebrand .mark {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: linear-gradient(135deg, var(--vm-accent), var(--vm-accent-2));
  color: #04121a;
  font-weight: 800;
}

.vm-sidebrand .wm {
  font-weight: 800;
  font-size: 16px;
  letter-spacing: -0.02em;
}

.vm-sidebrand .tag {
  font-family: var(--vm-mono);
  font-size: 9.5px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--vm-muted);
}

/* Scrollbar halus */
::-webkit-scrollbar { width: 10px; height: 10px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.12);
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
"""


def inject_theme() -> None:
    """Pasang stylesheet global ke halaman Streamlit."""
    st.markdown(f"<style>{CSS}</style>", unsafe_allow_html=True)


def hero() -> None:
    """Header besar dengan identitas produk dan ringkasan fitur."""
    st.markdown(
        """
        <section class="vm-hero">
          <div class="vm-brandrow">
            <span class="vm-mark" aria-hidden="true">◆</span>
            <span class="vm-wordmark">VeriMark</span>
            <span class="vm-pill">Fragile LSB Watermarking</span>
          </div>
          <h1>Bukti digital yang <span class="vm-grad">bisa dibuktikan keasliannya.</span></h1>
          <p>
            Sisipkan watermark tak kasat mata, simulasikan manipulasi, lalu lacak
            piksel mana yang berubah. Satu alur kerja untuk arsip bukti digital
            yang tamper-evident.
          </p>
          <div class="vm-chips">
            <span class="vm-chip"><b>1 bit</b> per piksel · kanal R</span>
            <span class="vm-chip"><b>PSNR</b> &gt; 40 dB</span>
            <span class="vm-chip"><b>Tamper</b> localization per piksel</span>
          </div>
        </section>
        """,
        unsafe_allow_html=True,
    )


def section(kicker: str, title: str, description: str = "") -> None:
    """Judul bagian dengan kicker bergaya monospace."""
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
