(() => {
  "use strict";

  /* Nama berkas yang dipilih pada dropzone. */
  document.querySelectorAll("[data-file-input]").forEach((input) => {
    input.addEventListener("change", () => {
      const field = input.closest(".field");
      const label = field ? field.querySelector("[data-file-name]") : null;
      if (!label) return;

      const file = input.files && input.files[0];
      label.textContent = file ? `${file.name} · ${Math.max(1, Math.round(file.size / 1024))} KB` : "";
      label.hidden = !file;
    });
  });

  /* Sumber logo: sampel atau unggahan. */
  const logoRadios = Array.from(document.querySelectorAll("[data-logo-source]"));
  const logoUploadBlocks = Array.from(document.querySelectorAll("[data-logo-upload]"));

  const syncLogoUpload = () => {
    const selected = logoRadios.find((radio) => radio.checked);
    const isUpload = selected ? selected.value === "upload" : false;
    logoUploadBlocks.forEach((block) => {
      block.classList.toggle("is-visible", isUpload && block.classList.contains("logo-swatch"));
      if (block.tagName === "DIV" && !block.classList.contains("logo-swatch")) {
        block.style.display = isUpload ? "block" : "none";
      }
    });
  };

  logoRadios.forEach((radio) => radio.addEventListener("change", syncLogoUpload));
  syncLogoUpload();

  /* Skenario serangan: tampilkan parameter yang relevan. */
  const attackRadios = Array.from(document.querySelectorAll("[data-attack-kind]"));
  const attackPanels = Array.from(document.querySelectorAll("[data-attack-panel]"));

  const syncAttackPanel = () => {
    const selected = attackRadios.find((radio) => radio.checked);
    attackPanels.forEach((panel) => {
      panel.hidden = !selected || panel.dataset.attackPanel !== selected.value;
    });
  };

  attackRadios.forEach((radio) => radio.addEventListener("change", syncAttackPanel));
  if (attackRadios.length > 0) syncAttackPanel();

  /* Sinkronisasi slider dan input angka. */
  document.querySelectorAll("[data-range-target]").forEach((range) => {
    const numberInput = document.getElementById(range.dataset.rangeTarget);

    const syncFromRange = () => {
      if (numberInput) numberInput.value = range.value;
    };

    const syncFromNumber = () => {
      if (numberInput && numberInput.value !== "") range.value = numberInput.value;
    };

    range.addEventListener("input", syncFromRange);
    if (numberInput) numberInput.addEventListener("input", syncFromNumber);
  });

  /* Sumber citra uji: sesi atau unggahan. */
  const verifyRadios = Array.from(document.querySelectorAll("[data-verify-source]"));
  const verifyPanels = Array.from(document.querySelectorAll("[data-verify-panel]"));

  const syncVerifySource = () => {
    const selected = verifyRadios.find((radio) => radio.checked);
    verifyPanels.forEach((panel) => {
      panel.style.display = selected && panel.dataset.verifyPanel === selected.value ? "block" : "none";
    });
  };

  verifyRadios.forEach((radio) => radio.addEventListener("change", syncVerifySource));
  if (verifyRadios.length > 0) syncVerifySource();

  /* Panel yang mengikuti pilihan radio: sumber citra & referensi langkah 2/3. */
  const bindPanels = (radioSelector, panelSelector, key) => {
    const radios = Array.from(document.querySelectorAll(radioSelector));
    const panels = Array.from(document.querySelectorAll(panelSelector));

    if (radios.length === 0) return;

    const sync = () => {
      const selected = radios.find((radio) => radio.checked);
      panels.forEach((panel) => {
        panel.style.display = selected && panel.dataset[key] === selected.value ? "block" : "none";
      });
    };

    radios.forEach((radio) => radio.addEventListener("change", sync));
    sync();
  };

  bindPanels("[data-attack-image-source]", "[data-attack-source]", "attackSource");
  bindPanels("[data-attack-reference]", "[data-attack-reference-panel]", "attackReferencePanel");
  bindPanels("[data-verify-reference]", "[data-verify-reference-panel]", "verifyReferencePanel");

  /* Status proses: kunci tombol eksekusi dan tampilkan keterangan. */
  const busyForms = Array.from(document.querySelectorAll("[data-busy-form]"));

  const clearBusy = (form) => {
    form.classList.remove("is-busy");

    const button = form.querySelector("[data-busy-button]");
    if (button) {
      button.disabled = false;
      button.classList.remove("is-busy");
      button.removeAttribute("aria-busy");

      const text = button.querySelector("[data-busy-text]");
      if (text && button.dataset.busyIdle) text.textContent = button.dataset.busyIdle;
    }

    const note = form.querySelector("[data-busy-status]");
    if (note) note.textContent = "";
  };

  busyForms.forEach((form) => {
    const button = form.querySelector("[data-busy-button]");
    if (!button) return;

    const text = button.querySelector("[data-busy-text]");
    if (text) button.dataset.busyIdle = text.textContent.trim();

    form.addEventListener("submit", () => {
      form.classList.add("is-busy");
      button.disabled = true;
      button.setAttribute("aria-busy", "true");
      button.classList.add("is-busy");

      if (text) text.textContent = button.dataset.busyLabel || "Memproses…";

      const note = form.querySelector("[data-busy-status]");
      if (note) {
        note.textContent = "Sedang diproses… mohon tunggu, jangan tutup atau muat ulang halaman ini.";
      }
    });
  });

  /* Kembali lewat cache riwayat: buka kembali kunci tombol. */
  window.addEventListener("pageshow", () => {
    busyForms.forEach(clearBusy);
  });
})();
