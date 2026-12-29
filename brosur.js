(() => {
  const ANNUAL_RATE = 22.5;
  const ALL_AMOUNTS = Array.from({ length: 50 }, (_, i) => (i + 1) * 10000000);
  const ALL_TENORS = Array.from({ length: 15 }, (_, i) => (i + 1) * 12);
  const STORAGE_KEY = "saruma-brosur-settings-v1";
  const table = document.getElementById("brosur-table");
  if (!table) return;

  const monthlyRate = ANNUAL_RATE / 100 / 12;
  // Same method as the margin calculator: equal principal, margin on outstanding principal; first month is the highest.
  const installment = (principal, months) => Math.round(principal / months + principal * monthlyRate);
  const idr = new Intl.NumberFormat("id-ID");
  const rateLabel = `${String(ANNUAL_RATE).replace(".", ",")}%`;

  const defaults = () => ({
    title: "Brosur Pembiayaan Bank Syariah Saruma",
    subtitle: `Margin ${rateLabel} per tahun · angsuran bulan pertama`,
    note: "Angsuran bulan pertama dalam rupiah: pokok dibayar sama setiap bulan dan margin 22,5% per tahun dihitung dari sisa pokok, sehingga angsuran berikutnya menurun. Simulasi bersifat indikatif dan belum termasuk biaya administrasi, asuransi, serta ketentuan lain yang berlaku.",
    head: "#1f5a3a",
    headText: "#ffffff",
    stripe: "#f6f8f3",
    titleColor: "#1b2a20",
    fontSize: 12,
    tenors: [...ALL_TENORS],
    amounts: [...ALL_AMOUNTS],
  });

  let state = defaults();
  try {
    const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || "null");
    if (saved && typeof saved === "object") state = { ...state, ...saved };
  } catch {
    // Saved settings are optional.
  }

  const $ = (id) => document.getElementById(id);
  const card = document.querySelector(".brosur-card");
  const save = () => {
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch { /* storage unavailable */ }
  };

  const visibleTenors = () => ALL_TENORS.filter((m) => state.tenors.includes(m));
  const visibleAmounts = () => ALL_AMOUNTS.filter((a) => state.amounts.includes(a));

  function renderTable() {
    const tenors = visibleTenors();
    const amounts = visibleAmounts();
    const head = document.createElement("thead");
    const headRow = document.createElement("tr");
    ["Plafon (Rp)", ...tenors.map((m) => `${m} bln`)].forEach((text) => {
      const th = document.createElement("th");
      th.textContent = text;
      headRow.appendChild(th);
    });
    head.appendChild(headRow);
    const body = document.createElement("tbody");
    amounts.forEach((amount) => {
      const tr = document.createElement("tr");
      const first = document.createElement("th");
      first.scope = "row";
      first.textContent = idr.format(amount);
      tr.appendChild(first);
      tenors.forEach((months) => {
        const td = document.createElement("td");
        td.textContent = idr.format(installment(amount, months));
        tr.appendChild(td);
      });
      body.appendChild(tr);
    });
    if (!amounts.length || !tenors.length) {
      const tr = document.createElement("tr");
      const td = document.createElement("td");
      td.colSpan = Math.max(1, tenors.length + 1);
      td.textContent = "Pilih minimal satu plafon dan satu tenor.";
      tr.appendChild(td);
      body.appendChild(tr);
    }
    table.replaceChildren(head, body);
  }

  function applyStyle() {
    card.style.setProperty("--brosur-head", state.head);
    card.style.setProperty("--brosur-head-text", state.headText);
    card.style.setProperty("--brosur-stripe", state.stripe);
    card.style.setProperty("--brosur-title", state.titleColor);
    card.style.setProperty("--brosur-font", `${state.fontSize}px`);
    $("brosur-title").textContent = state.title;
    $("brosur-subtitle").textContent = state.subtitle;
    $("brosur-note").textContent = state.note;
  }

  function syncInputs() {
    $("brosur-title-input").value = state.title;
    $("brosur-subtitle-input").value = state.subtitle;
    $("brosur-note-input").value = state.note;
    $("brosur-color-head").value = state.head;
    $("brosur-color-headtext").value = state.headText;
    $("brosur-color-stripe").value = state.stripe;
    $("brosur-color-title").value = state.titleColor;
    $("brosur-font-size").value = state.fontSize;
  }

  function renderPicks(containerId, values, label, key) {
    const container = $(containerId);
    container.replaceChildren();
    values.forEach((value) => {
      const chip = document.createElement("label");
      chip.className = "brosur-chip";
      const box = document.createElement("input");
      box.type = "checkbox";
      box.checked = state[key].includes(value);
      box.addEventListener("change", () => {
        const set = new Set(state[key]);
        if (box.checked) set.add(value); else set.delete(value);
        state[key] = [...set];
        save();
        renderTable();
      });
      chip.append(box, document.createTextNode(` ${label(value)}`));
      container.appendChild(chip);
    });
  }

  function renderAllPicks() {
    renderPicks("brosur-tenor-picks", ALL_TENORS, (m) => `${m} bln`, "tenors");
    renderPicks("brosur-amount-picks", ALL_AMOUNTS, (a) => idr.format(a), "amounts");
  }

  const bind = (id, key, transform = (v) => v) => {
    $(id).addEventListener("input", (event) => {
      state[key] = transform(event.target.value);
      save();
      applyStyle();
    });
  };
  bind("brosur-title-input", "title");
  bind("brosur-subtitle-input", "subtitle");
  bind("brosur-note-input", "note");
  bind("brosur-color-head", "head");
  bind("brosur-color-headtext", "headText");
  bind("brosur-color-stripe", "stripe");
  bind("brosur-color-title", "titleColor");
  bind("brosur-font-size", "fontSize", Number);

  document.querySelectorAll("[data-pick]").forEach((button) => {
    button.addEventListener("click", () => {
      const [kind, mode] = button.dataset.pick.split("-");
      const all = kind === "tenor" ? ALL_TENORS : ALL_AMOUNTS;
      state[kind === "tenor" ? "tenors" : "amounts"] = mode === "all" ? [...all] : [];
      save();
      renderAllPicks();
      renderTable();
    });
  });

  $("reset-brosur").addEventListener("click", () => {
    state = defaults();
    save();
    syncInputs();
    applyStyle();
    renderAllPicks();
    renderTable();
  });

  const editor = $("brosur-editor");
  $("toggle-brosur-editor").addEventListener("click", (event) => {
    editor.hidden = !editor.hidden;
    event.currentTarget.textContent = editor.hidden ? "Tampilkan editor" : "Sembunyikan editor";
    event.currentTarget.setAttribute("aria-expanded", String(!editor.hidden));
  });

  $("download-brosur").addEventListener("click", () => {
    const tenors = visibleTenors();
    const amounts = visibleAmounts();
    if (!tenors.length || !amounts.length) return;
    const rows = [
      ["Plafon (Rp)", ...tenors.map((m) => `${m} bulan`)],
      ...amounts.map((amount) => [amount, ...tenors.map((m) => installment(amount, m))]),
    ];
    if (state.title) rows.push([], [state.title]);
    if (state.subtitle) rows.push([state.subtitle]);
    if (state.note) rows.push([state.note]);
    downloadExcel("brosur-simulasi-angsuran.xlsx", "Brosur", rows);
  });

  const clearPrintMode = () => document.body.classList.remove("brosur-printing");
  window.addEventListener("afterprint", clearPrintMode);
  $("print-brosur").addEventListener("click", () => {
    document.body.classList.add("brosur-printing");
    window.print();
    window.setTimeout(clearPrintMode, 1000);
  });

  syncInputs();
  applyStyle();
  renderAllPicks();
  renderTable();
})();
