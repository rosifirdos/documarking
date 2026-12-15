(function () {
  "use strict";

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

  /* ------------------------ Nav protection dropdown ------------------------ */
  const proteksiToggle = document.getElementById("nav-proteksi-toggle");
  const proteksiMenu = document.getElementById("nav-proteksi-menu");

  const setProteksiMenu = (open) => {
    if (!proteksiToggle || !proteksiMenu) return;
    proteksiToggle.setAttribute("aria-expanded", String(open));
    proteksiMenu.hidden = !open;
  };

  if (proteksiToggle && proteksiMenu) {
    proteksiToggle.addEventListener("click", (event) => {
      event.stopPropagation();
      setProteksiMenu(proteksiToggle.getAttribute("aria-expanded") !== "true");
    });

    proteksiMenu.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", () => setProteksiMenu(false));
    });

    document.addEventListener("click", (event) => {
      if (proteksiMenu.hidden) return;
      if (proteksiMenu.contains(event.target) || proteksiToggle.contains(event.target)) return;
      setProteksiMenu(false);
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") setProteksiMenu(false);
    });
  }

  /* --------------------------- Demo simulator --------------------------- */
  const previewStage = document.getElementById("preview-stage");
  const previewState = document.getElementById("preview-state");
  const previewFile = document.getElementById("preview-file");
  const demoButtons = document.querySelectorAll(".demo-btn");
  const modeButtons = document.querySelectorAll(".mode-btn");
  const demoViews = document.querySelectorAll("[data-demo-view]");
  const statStatus = document.getElementById("stat-status");
  const statBer = document.getElementById("stat-ber");
  const statLabelBer = document.getElementById("stat-label-ber");
  const statLabelExtra = document.getElementById("stat-label-extra");
  const statExtra = document.getElementById("stat-extra");
  const panelTitle = document.getElementById("app-panel-title");
  const panelFile = document.getElementById("app-panel-file");
  const demoCta = document.getElementById("demo-cta");
  const demoCtaLabel = document.getElementById("demo-cta-label");
  const demoNote = document.getElementById("demo-note");
  const floatStatus = document.getElementById("float-status");
  const floatTitle = document.getElementById("float-status-title");
  const floatSub = document.getElementById("float-status-sub");
  const liveRegion = document.getElementById("demo-live");

  const studioUrls = {
    image: previewStage ? previewStage.dataset.studioImage : "",
    document: previewStage ? previewStage.dataset.studioDocument : "",
  };

  const DEMO_STATES = {
    image: {
      clean: {
        chip: "ASLI · VERIFIED",
        status: "VERIFIED",
        ber: "0.000%",
        extra: "56.12 dB",
        file: "citra_01.png",
        panelTitle: "Watermark LSB",
        panelFile: "logo-verimark.png",
        ctaLabel: "Buka Studio Citra",
        note: "Pratinjau demo. Unggah citra Anda di studio untuk hasil nyata.",
        floatTitle: "STATUS: VERIFIED ✓",
        floatSub: "Keaslian terbukti 100%",
        bad: false,
        live: "Pratinjau citra asli: watermark utuh, BER 0 persen, status verified.",
      },
      attacked: {
        chip: "TERMANIPULASI",
        status: "TAMPERED",
        ber: "12.48%",
        extra: "56.12 dB",
        file: "citra_01.png",
        panelTitle: "Watermark LSB",
        panelFile: "logo-verimark.png",
        ctaLabel: "Buka Studio Citra",
        note: "Pratinjau demo. Unggah citra Anda di studio untuk hasil nyata.",
        floatTitle: "STATUS: TERMANIPULASI",
        floatSub: "Piksel rusak: 1.204 · BER 12.48%",
        bad: true,
        live: "Simulasi perubahan: area edit terdeteksi, BER 12,48 persen, status termanipulasi.",
      },
    },
    document: {
      clean: {
        chip: "VERIFIED · HASH COCOK",
        status: "VERIFIED",
        ber: "0.000%",
        extra: "COCOK",
        file: "kontrak_2026.pdf",
        panelTitle: "Watermark Dokumen",
        panelFile: "logo-verimark.png",
        ctaLabel: "Buka Studio Dokumen",
        note: "Pratinjau demo. Unggah PDF atau DOCX Anda di studio dokumen.",
        floatTitle: "STATUS: VERIFIED ✓",
        floatSub: "Pola utuh & hash registry cocok",
        bad: false,
        live: "Pratinjau dokumen asli: watermark utuh, BER 0 persen, hash cocok, status verified.",
      },
      attacked: {
        chip: "TERMANIPULASI",
        status: "TAMPERED",
        ber: "8.75%",
        extra: "BERUBAH",
        file: "kontrak_2026.pdf",
        panelTitle: "Watermark Dokumen",
        panelFile: "logo-verimark.png",
        ctaLabel: "Buka Studio Dokumen",
        note: "Pratinjau demo. Unggah PDF atau DOCX Anda di studio dokumen.",
        floatTitle: "STATUS: TERMANIPULASI",
        floatSub: "Pola berubah & hash registry tidak cocok",
        bad: true,
        live: "Simulasi suntingan dokumen: area edit terdeteksi, BER 8,75 persen, hash berubah, status termanipulasi.",
      },
    },
  };

  let currentMode = "image";
  let currentAttack = "clean";

  const DEMO_CYCLE = [
    { mode: "image", attack: "clean" },
    { mode: "image", attack: "attacked" },
    { mode: "document", attack: "clean" },
    { mode: "document", attack: "attacked" },
  ];
  const CYCLE_INTERVAL_MS = 2500;
  let cycleIndex = 0;
  let cycleTimer = null;

  let demoInitialized = false;

  const animateValue = (element) => {
    if (!element || !demoInitialized) return;
    element.classList.remove("demo-anim");
    void element.offsetWidth;
    element.classList.add("demo-anim");
  };

  const applyDemo = () => {
    const modeState = DEMO_STATES[currentMode];
    const state = modeState ? modeState[currentAttack] : null;
    if (!state || !previewStage) return;

    previewStage.classList.toggle("is-attacked", state.bad);

    demoViews.forEach((view) => {
      const active = view.dataset.demoView === currentMode;
      view.hidden = false;
      view.classList.toggle("is-active", active);
      view.setAttribute("aria-hidden", String(!active));
    });

    if (previewFile) previewFile.textContent = state.file;
    if (previewState) {
      const label = previewState.querySelector("span");
      if (label) label.textContent = state.chip;
    }
    if (statStatus) {
      statStatus.textContent = state.status;
      statStatus.classList.toggle("is-bad", state.bad);
      statStatus.classList.toggle("is-good", !state.bad);
    }
    if (statLabelBer) statLabelBer.textContent = "BER";
    if (statBer) statBer.textContent = state.ber;
    if (statLabelExtra) statLabelExtra.textContent = currentMode === "document" ? "SHA-256" : "PSNR";
    if (statExtra) {
      statExtra.textContent = state.extra;
      statExtra.classList.toggle("is-bad", state.bad);
      statExtra.classList.toggle("is-good", !state.bad);
    }
    if (panelTitle) panelTitle.textContent = state.panelTitle;
    if (panelFile) panelFile.textContent = state.panelFile;
    if (demoCta) {
      demoCta.href = studioUrls[currentMode] || demoCta.href;
    }
    if (demoCtaLabel) demoCtaLabel.textContent = state.ctaLabel;
    if (demoNote) demoNote.textContent = state.note;
    if (floatStatus) floatStatus.classList.toggle("is-bad", state.bad);
    if (floatTitle) floatTitle.textContent = state.floatTitle;
    if (floatSub) floatSub.textContent = state.floatSub;
    if (liveRegion) liveRegion.textContent = state.live;

    [
      previewFile,
      previewState,
      statStatus,
      statBer,
      statExtra,
      panelTitle,
      panelFile,
      demoCtaLabel,
      demoNote,
      floatTitle,
      floatSub,
    ].forEach(animateValue);

    demoInitialized = true;

    demoButtons.forEach((button) => {
      const active = button.dataset.demo === currentAttack;
      button.classList.toggle("is-active", active);
      button.setAttribute("aria-pressed", String(active));
    });

    modeButtons.forEach((button) => {
      const active = button.dataset.mode === currentMode;
      button.classList.toggle("is-active", active);
      button.setAttribute("aria-pressed", String(active));
    });
  };

  const stopCycle = () => {
    if (cycleTimer !== null) {
      window.clearInterval(cycleTimer);
      cycleTimer = null;
    }
  };

  const startCycle = () => {
    stopCycle();
    if (window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    if (DEMO_CYCLE.length < 2) return;

    cycleTimer = window.setInterval(() => {
      cycleIndex = (cycleIndex + 1) % DEMO_CYCLE.length;
      const step = DEMO_CYCLE[cycleIndex];
      currentMode = step.mode;
      currentAttack = step.attack;
      applyDemo();
    }, CYCLE_INTERVAL_MS);
  };

  const selectStep = (mode, attack) => {
    currentMode = mode;
    currentAttack = attack;
    const idx = DEMO_CYCLE.findIndex((step) => step.mode === mode && step.attack === attack);
    if (idx >= 0) cycleIndex = idx;
    applyDemo();
    startCycle();
  };

  demoButtons.forEach((button) => {
    button.addEventListener("click", () => {
      const attack = button.dataset.demo === "attacked" ? "attacked" : "clean";
      selectStep(currentMode, attack);
    });
  });

  modeButtons.forEach((button) => {
    button.addEventListener("click", () => {
      const mode = button.dataset.mode === "document" ? "document" : "image";
      selectStep(mode, currentAttack);
    });
  });

  applyDemo();
  startCycle();

  if (previewStage && "IntersectionObserver" in window) {
    const demoObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            startCycle();
          } else {
            stopCycle();
          }
        });
      },
      { threshold: 0.15 }
    );
    demoObserver.observe(previewStage);
  }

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
