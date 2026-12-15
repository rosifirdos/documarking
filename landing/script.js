(() => {
  "use strict";

  /* ------------------------------------------------------------------ *
   * Konfigurasi: URL aplikasi Streamlit.
   * Bisa dioverride lewat query string, mis. index.html?app=http://host:8501
   * ------------------------------------------------------------------ */
  const APP_URL = new URLSearchParams(window.location.search).get("app") || "http://localhost:8501";
  document.querySelectorAll("[data-app-link]").forEach((link) => {
    link.setAttribute("href", APP_URL);
  });

  /* ------------------------------- Header ------------------------------- */
  const header = document.querySelector(".site-header");
  const navToggle = document.querySelector(".nav-toggle");
  const mobileMenu = document.getElementById("mobile-menu");

  const onScroll = () => {
    if (!header) return;
    header.classList.toggle("is-scrolled", window.scrollY > 12);
  };
  onScroll();
  window.addEventListener("scroll", onScroll, { passive: true });

  const setMenu = (open) => {
    if (!navToggle || !mobileMenu) return;
    navToggle.setAttribute("aria-expanded", String(open));
    navToggle.setAttribute("aria-label", open ? "Tutup menu navigasi" : "Buka menu navigasi");
    mobileMenu.hidden = !open;
  };

  if (navToggle && mobileMenu) {
    navToggle.addEventListener("click", () => {
      setMenu(navToggle.getAttribute("aria-expanded") !== "true");
    });

    mobileMenu.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", () => setMenu(false));
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") setMenu(false);
    });

    window.matchMedia("(min-width: 1021px)").addEventListener("change", (event) => {
      if (event.matches) setMenu(false);
    });
  }

  /* --------------------------- Demo simulator --------------------------- */
  const previewStage = document.getElementById("preview-stage");
  const previewState = document.getElementById("preview-state");
  const demoButtons = document.querySelectorAll(".demo-btn");
  const statStatus = document.getElementById("stat-status");
  const statBer = document.getElementById("stat-ber");
  const floatStatus = document.getElementById("float-status");
  const floatTitle = document.getElementById("float-status-title");
  const floatSub = document.getElementById("float-status-sub");
  const liveRegion = document.getElementById("demo-live");

  const DEMO_STATES = {
    clean: {
      chip: "ASLI · VERIFIED",
      status: "VERIFIED",
      ber: "0.000%",
      floatTitle: "STATUS: VERIFIED ✓",
      floatSub: "Keaslian terbukti 100%",
      bad: false,
      live: "Pratinjau citra asli: watermark utuh, BER 0 persen, status verified.",
    },
    attacked: {
      chip: "TERMANIPULASI",
      status: "TAMPERED",
      ber: "12.48%",
      floatTitle: "STATUS: TERMANIPULASI",
      floatSub: "Piksel rusak: 1.204 · BER 12.48%",
      bad: true,
      live: "Simulasi serangan: area edit terdeteksi, BER 12,48 persen, status termanipulasi.",
    },
  };

  const applyDemoState = (key) => {
    const state = DEMO_STATES[key];
    if (!state || !previewStage) return;

    previewStage.classList.toggle("is-attacked", state.bad);

    if (previewState) {
      const label = previewState.querySelector("span");
      if (label) label.textContent = state.chip;
    }
    if (statStatus) {
      statStatus.textContent = state.status;
      statStatus.classList.toggle("is-bad", state.bad);
      statStatus.classList.toggle("is-good", !state.bad);
    }
    if (statBer) statBer.textContent = state.ber;
    if (floatStatus) floatStatus.classList.toggle("is-bad", state.bad);
    if (floatTitle) floatTitle.textContent = state.floatTitle;
    if (floatSub) floatSub.textContent = state.floatSub;
    if (liveRegion) liveRegion.textContent = state.live;

    demoButtons.forEach((button) => {
      const active = button.dataset.demo === key;
      button.classList.toggle("is-active", active);
      button.setAttribute("aria-pressed", String(active));
    });
  };

  demoButtons.forEach((button) => {
    button.addEventListener("click", () => applyDemoState(button.dataset.demo));
  });

  /* --------------------------- Scroll reveal --------------------------- */
  const revealItems = Array.from(document.querySelectorAll(".reveal"));

  if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          entry.target.classList.add("is-visible");
          observer.unobserve(entry.target);
        });
      },
      { threshold: 0.1, rootMargin: "0px 0px -48px 0px" }
    );

    revealItems.forEach((item) => observer.observe(item));
  } else {
    revealItems.forEach((item) => item.classList.add("is-visible"));
  }

  /* ------------------------------- Misc -------------------------------- */
  const year = document.getElementById("year");
  if (year) year.textContent = String(new Date().getFullYear());
})();
