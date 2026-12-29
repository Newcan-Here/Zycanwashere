"use strict";

const consumerForm = document.getElementById("consumer-form");
const consumerEditor = document.getElementById("consumer-editor");
const consumerDocument = document.getElementById("consumer-print-root");
const consumerDocumentSections = document.getElementById("consumer-document-sections");
const consumerCurrency = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  maximumFractionDigits: 0
});
const consumerDate = new Intl.DateTimeFormat("id-ID", {
  day: "numeric",
  month: "long",
  year: "numeric",
  timeZone: "UTC"
});

function getConsumerValue(id) {
  return document.getElementById(id).value.trim();
}

function getConsumerChoices(name) {
  return Array.from(consumerForm.querySelectorAll(`input[name="${name}"]:checked`), (input) => input.value);
}

function formatConsumerDate(value) {
  return value ? consumerDate.format(new Date(`${value}T00:00:00Z`)) : "";
}

function formatConsumerMoney(value) {
  return value ? consumerCurrency.format(Number(value)) : "";
}

function appendConsumerChoiceOptions(name, options) {
  const selected = new Set(getConsumerChoices(name));
  const group = document.createElement("span");
  group.className = "consumer-print-choices";
  options.forEach((value) => {
    const choice = document.createElement("span");
    choice.className = "consumer-print-choice";
    const box = document.createElement("span");
    box.className = `consumer-print-box${selected.has(value) ? " checked" : ""}`;
    box.setAttribute("aria-hidden", "true");
    choice.append(box, document.createTextNode(value));
    group.appendChild(choice);
  });
  return group;
}

function appendConsumerLine(parent, label, content) {
  const row = document.createElement("div");
  row.className = "consumer-line-row";
  const bullet = document.createElement("span");
  bullet.className = "consumer-line-bullet";
  bullet.textContent = "•";
  const term = document.createElement("span");
  term.className = "consumer-line-label";
  term.textContent = label;
  const value = document.createElement("span");
  value.className = "consumer-line-value";
  if (content instanceof Node) {
    value.appendChild(content);
  } else {
    value.textContent = content || "";
  }
  row.append(bullet, term, value);
  parent.appendChild(row);
}

function appendConsumerSection(parent, title, rows) {
  const section = document.createElement("section");
  section.className = "consumer-print-section";
  const heading = document.createElement("h3");
  heading.textContent = title;
  section.appendChild(heading);
  rows.forEach(([label, content, options]) => appendConsumerLine(section, label, content, options));
  parent.appendChild(section);
}

function appendConsumerDocumentList(parent) {
  const section = document.createElement("section");
  section.className = "consumer-print-section consumer-document-list";
  const heading = document.createElement("h3");
  heading.textContent = "Sebagai bahan pertimbangan bersama ini saya lampirkan:";
  section.appendChild(heading);
  const options = Array.from(consumerForm.querySelectorAll('input[name="consumer-documents"]'));
  options.forEach((input) => {
    const item = document.createElement("div");
    item.className = "consumer-document-item";
    const marker = document.createElement("span");
    marker.className = `consumer-print-box${input.checked ? " checked" : ""}`;
    marker.setAttribute("aria-hidden", "true");
    const text = document.createElement("span");
    text.textContent = input.value;
    item.append(marker, text);
    section.appendChild(item);
  });
  parent.appendChild(section);
}

function createConsumerPage(className) {
  const page = document.createElement("div");
  page.className = `consumer-print-page ${className}`;
  consumerDocumentSections.appendChild(page);
  return page;
}

function renderConsumerDocument() {
  consumerDocumentSections.replaceChildren();
  const applicantName = getConsumerValue("consumer-name");
  const firstPage = createConsumerPage("consumer-print-page-first");
  const header = document.createElement("header");
  header.className = "consumer-print-header";
  const logo = document.createElement("img");
  logo.src = "public/assets/saruma-logo.png";
  logo.alt = "Saruma Sejahtera, PT Bank Perekonomian Rakyat Syariah";
  const title = document.createElement("div");
  title.className = "consumer-print-title";
  const invocation = document.createElement("strong");
  invocation.textContent = "BISMILLAAHIRRAHMAANIRRAHIIM";
  const formTitle = document.createElement("h1");
  formTitle.textContent = "FORMULIR PERMOHONAN PEMBIAYAAN";
  title.append(invocation, formTitle);
  header.append(logo, title);
  firstPage.appendChild(header);

  const opening = document.createElement("p");
  opening.className = "consumer-opening";
  opening.textContent = "Saya yang bertanda tangan di bawah ini:";
  firstPage.appendChild(opening);

  appendConsumerSection(firstPage, "DATA PRIBADI", [
    ["Nama", applicantName],
    ["No. KTP / Masa berlaku s/d", [getConsumerValue("consumer-identity"), formatConsumerDate(getConsumerValue("consumer-identity-expiry"))].filter(Boolean).join(" / ")],
    ["Tempat dan tanggal lahir", [getConsumerValue("consumer-birth-place"), formatConsumerDate(getConsumerValue("consumer-birth-date"))].filter(Boolean).join(", ")],
    ["Jenis kelamin", appendConsumerChoiceOptions("consumer-gender", ["Laki-laki", "Perempuan"])],
    ["Alamat tinggal (saat ini)", [getConsumerValue("consumer-current-address"), getConsumerValue("consumer-current-postal-code") ? `Kode pos ${getConsumerValue("consumer-current-postal-code")}` : ""].filter(Boolean).join(" / ")],
    ["Alamat tinggal (sesuai KTP)", [getConsumerValue("consumer-identity-address"), getConsumerValue("consumer-identity-postal-code") ? `Kode pos ${getConsumerValue("consumer-identity-postal-code")}` : ""].filter(Boolean).join(" / ")],
    ["Nomor HP / Email pribadi", [getConsumerValue("consumer-phone"), getConsumerValue("consumer-email")].filter(Boolean).join(" / ")],
    ["Agama", getConsumerValue("consumer-religion")],
    ["Nama gadis ibu kandung", getConsumerValue("consumer-mother-name")],
    ["No. kartu keluarga", getConsumerValue("consumer-family-card")],
    ["Pendidikan", appendConsumerChoiceOptions("consumer-education", ["SD", "SMP", "SMU", "D3", "S1", "S2", "S3"])],
    ["Status perkawinan", appendConsumerChoiceOptions("consumer-marital-status", ["Menikah", "Belum menikah", "Janda/Duda"])],
    ["Jumlah tanggungan", getConsumerValue("consumer-dependents") ? `${getConsumerValue("consumer-dependents")} orang (istri + anak)` : ""],
    ["Status rumah", appendConsumerChoiceOptions("consumer-home-status", ["Milik sendiri", "Milik keluarga", "Kontrakan", "Perusahaan", "Lainnya"])],
    ["Lama menempati rumah", getConsumerValue("consumer-home-years") ? `${getConsumerValue("consumer-home-years")} tahun` : ""]
  ]);

  const workDuration = [
    getConsumerValue("consumer-work-years") ? `${getConsumerValue("consumer-work-years")} tahun` : "",
    getConsumerValue("consumer-work-months") ? `${getConsumerValue("consumer-work-months")} bulan` : ""
  ].filter(Boolean).join(" ");
  appendConsumerSection(firstPage, "DATA PEKERJAAN & PENGHASILAN", [
    ["Nama perusahaan/instansi", getConsumerValue("consumer-employer")],
    ["Nomor pegawai", getConsumerValue("consumer-employee-number")],
    ["Divisi/bagian", getConsumerValue("consumer-division")],
    ["Pangkat/jabatan", getConsumerValue("consumer-position")],
    ["Masa kerja", workDuration],
    ["Alamat / Telp Kantor", [getConsumerValue("consumer-office-address"), getConsumerValue("consumer-office-phone")].filter(Boolean).join(" / ")],
    ["Penghasilan per bulan", formatConsumerMoney(getConsumerValue("consumer-income"))],
    ["Biaya hidup per bulan", formatConsumerMoney(getConsumerValue("consumer-living-cost"))]
  ]);

  const secondPage = createConsumerPage("consumer-print-page-second");
  appendConsumerSection(secondPage, "DATA TAMBAHAN", [
    ["Nama", getConsumerValue("consumer-additional-name")],
    ["Status Hubungan", appendConsumerChoiceOptions("consumer-relationship", ["Suami/Istri", "Anak", "Saudara/i", "Ayah", "Ibu", "Lainnya"])],
    ["Pekerjaan", getConsumerValue("consumer-additional-job")],
    ["No. KTP / Masa berlaku s/d", [getConsumerValue("consumer-additional-identity"), formatConsumerDate(getConsumerValue("consumer-additional-expiry"))].filter(Boolean).join(" / ")],
    ["No. HP", getConsumerValue("consumer-additional-phone")],
    ["Tempat dan tanggal lahir", [getConsumerValue("consumer-additional-birth-place"), formatConsumerDate(getConsumerValue("consumer-additional-birth-date"))].filter(Boolean).join(", ")]
  ]);

  const institution = getConsumerValue("consumer-institution");
  const request = document.createElement("p");
  request.className = "consumer-request-intro";
  request.textContent = `Dengan ini mengajukan permohonan fasilitas pembiayaan kepada PT BPRS Saruma Sejahtera melalui Instansi ${institution || "................................................"} sebagai berikut:`;
  secondPage.appendChild(request);
  appendConsumerSection(secondPage, "RINCIAN PERMOHONAN", [
    ["Jumlah Pembiayaan", formatConsumerMoney(getConsumerValue("consumer-financing-amount"))],
    ["Jangka Waktu", getConsumerValue("consumer-financing-term")],
    ["Tujuan Pembiayaan", getConsumerValue("consumer-purpose")],
    ["Angsuran yang dimohonkan", formatConsumerMoney(getConsumerValue("consumer-installment"))]
  ]);

  appendConsumerDocumentList(secondPage);
  const declaration = document.createElement("p");
  declaration.className = "consumer-declaration";
  declaration.textContent = "Demikian data ini kami sampaikan dengan sebenar-benarnya.";
  secondPage.appendChild(declaration);

  const signature = document.createElement("div");
  signature.className = "consumer-signature";
  const date = document.createElement("p");
  date.className = "consumer-signing-date";
  date.textContent = [getConsumerValue("consumer-signing-city"), formatConsumerDate(getConsumerValue("consumer-signing-date"))]
    .filter(Boolean)
    .join(", ") || " ";
  const role = document.createElement("strong");
  role.textContent = "Pemohon";
  const name = document.createElement("span");
  name.className = "consumer-signature-name";
  name.textContent = applicantName;
  signature.append(date, role, name);
  secondPage.appendChild(signature);
}

function downloadConsumerWordDocument() {
  if (!consumerDocumentSections.children.length) {
    showToast("Buat formulir terlebih dahulu sebelum menyimpan.", true);
    return;
  }

  const wordContent = consumerDocumentSections.cloneNode(true);
  const header = wordContent.querySelector(".consumer-print-header");
  if (header) {
    const headerTable = document.createElement("table");
    headerTable.style.width = "100%";
    const row = document.createElement("tr");
    const titleCell = document.createElement("td");
    titleCell.style.width = "70%";
    titleCell.style.textAlign = "center";
    const logoCell = document.createElement("td");
    logoCell.style.width = "30%";
    logoCell.style.textAlign = "right";
    const title = header.querySelector(".consumer-print-title");
    const logo = header.querySelector("img");
    if (title) titleCell.appendChild(title.cloneNode(true));
    if (logo) {
      const wordLogo = logo.cloneNode(true);
      wordLogo.style.width = "185px";
      logoCell.appendChild(wordLogo);
    }
    row.append(titleCell, logoCell);
    headerTable.appendChild(row);
    header.replaceWith(headerTable);
  }

  let logoIncluded = true;
  wordContent.querySelectorAll("img").forEach((image) => {
    if (!image.complete || image.naturalWidth === 0) {
      logoIncluded = false;
      image.replaceWith(document.createTextNode(image.alt));
      return;
    }

    const canvas = document.createElement("canvas");
    canvas.width = image.naturalWidth;
    canvas.height = image.naturalHeight;
    const context = canvas.getContext("2d");
    if (!context) {
      showToast("Browser tidak dapat menyiapkan logo untuk dokumen Word.", true);
      return;
    }
    context.drawImage(image, 0, 0);
    try {
      image.src = canvas.toDataURL("image/png");
    } catch (error) {
      if (!error || error.name !== "SecurityError") throw error;
      console.error("Logo tidak dapat disertakan dalam dokumen Word.", error);
      logoIncluded = false;
      image.replaceWith(document.createTextNode(image.alt));
    }
  });

  wordContent.querySelectorAll(".consumer-print-box").forEach((box) => {
    box.textContent = box.classList.contains("checked") ? "☑" : "☐";
    box.classList.remove("checked");
  });

  const styles = `
    @page { size: A4 portrait; margin: 11mm 12mm; }
    body { color: #111; font-family: "Times New Roman", serif; font-size: 10pt; line-height: 1.2; }
    table { border-collapse: collapse; }
    .consumer-print-page { width: 100%; margin: 0; padding: 0; border: 0; color: #111; background: #fff; font-family: "Times New Roman", serif; page-break-inside: avoid; }
    .consumer-print-page-second { page-break-before: always; }
    .consumer-print-header { margin-bottom: 8px; }
    .consumer-print-header img { width: 185px; height: auto; }
    .consumer-print-title { text-align: center; }
    .consumer-print-title strong { display: block; font-size: 12pt; }
    .consumer-print-title h1 { margin: 2px 0 0; color: #111; font-size: 14pt; letter-spacing: 0; line-height: 1.2; }
    .consumer-opening, .consumer-request-intro, .consumer-declaration { margin: 6px 0; font-size: 10pt; }
    .consumer-print-section { margin: 6px 0; }
    .consumer-print-section h3 { margin: 5px 0 2px; font-size: 10pt; }
    .consumer-line-row { display: table; width: 100%; table-layout: fixed; min-height: 19px; font-size: 9.5pt; }
    .consumer-line-bullet, .consumer-line-label, .consumer-line-value { display: table-cell; padding: 2px; vertical-align: bottom; }
    .consumer-line-bullet { width: 14px; }
    .consumer-line-label { width: 205px; }
    .consumer-line-value { border-bottom: 1px dotted #222; overflow-wrap: anywhere; }
    .consumer-print-choice, .consumer-document-item { display: inline-block; margin: 2px 8px 2px 0; font-size: 9pt; }
    .consumer-print-box { display: inline-block; margin-right: 4px; }
    .consumer-signature { width: 270px; margin-top: 8px; }
    .consumer-signing-date { margin-bottom: 4px; }
    .consumer-signature-name { display: block; width: 100%; height: 78px; padding-bottom: 2px; border-bottom: 1px solid #111; text-align: center; }
  `;
  const html = `<!doctype html><html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" lang="id"><head><meta charset="utf-8"><style>${styles}</style></head><body>${wordContent.outerHTML}</body></html>`;
  const blob = new Blob(["\uFEFF", html], { type: "application/msword;charset=utf-8" });
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  const safeName = getConsumerValue("consumer-name")
    .replace(/[<>:"/\\|?*\x00-\x1f]/g, "-")
    .trim()
    .replace(/\s+/g, "-") || "nasabah";
  link.href = url;
  link.download = `formulir-pembiayaan-${safeName}.doc`;
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.setTimeout(() => URL.revokeObjectURL(url), 1000);
  showToast(
    logoIncluded ? "Formulir Word berhasil disimpan." : "Formulir Word tersimpan, tetapi logo tidak dapat disertakan.",
    !logoIncluded
  );
}

consumerForm.addEventListener("submit", (event) => {
  event.preventDefault();
  if (!consumerForm.reportValidity()) return;
  renderConsumerDocument();
  consumerEditor.hidden = true;
  consumerDocument.hidden = false;
  consumerDocument.scrollIntoView({ behavior: "smooth", block: "start" });
});

document.getElementById("consumer-edit").addEventListener("click", () => {
  consumerDocument.hidden = true;
  consumerEditor.hidden = false;
  document.getElementById("consumer-name").focus();
});

document.getElementById("consumer-confirm").addEventListener("click", () => {
  prefillCkpnFromApplication(getConsumerValue("consumer-name"), getConsumerValue("consumer-financing-amount"));
});

document.getElementById("consumer-refresh").addEventListener("click", () => {
  consumerForm.reset();
  consumerDocumentSections.replaceChildren();
  consumerDocument.hidden = true;
  consumerEditor.hidden = false;
  consumerEditor.scrollIntoView({ behavior: "smooth", block: "start" });
});

document.getElementById("consumer-save-as").addEventListener("click", downloadConsumerWordDocument);

document.getElementById("consumer-print").addEventListener("click", () => {
  document.body.classList.add("consumer-active");
  window.print();
});

window.addEventListener("afterprint", () => {
  document.body.classList.remove("consumer-active");
});

document.getElementById("consumer-tab").addEventListener("click", () => {
  document.body.classList.add("consumer-active");
});

document.querySelectorAll(".tab-button:not(#consumer-tab)").forEach((button) => {
  button.addEventListener("click", () => document.body.classList.remove("consumer-active"));
});
