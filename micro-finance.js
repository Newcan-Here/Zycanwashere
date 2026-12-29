"use strict";

const microForm = document.getElementById("micro-form");
const microEditor = document.getElementById("micro-editor");
const microDocument = document.getElementById("micro-print-root");
const microDocumentSections = document.getElementById("micro-document-sections");
const microCurrency = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  maximumFractionDigits: 0
});
const microDate = new Intl.DateTimeFormat("id-ID", {
  day: "numeric",
  month: "long",
  year: "numeric",
  timeZone: "UTC"
});

function getMicroValue(id) {
  return document.getElementById(id).value.trim();
}

function formatMicroDate(value) {
  return value ? microDate.format(new Date(`${value}T00:00:00Z`)) : "";
}

function formatMicroCurrency(value) {
  return value ? microCurrency.format(Number(value)) : "";
}

function microChoiceValue(name, options) {
  const selected = new Set(
    Array.from(microForm.querySelectorAll(`input[name="${name}"]:checked`), (input) => input.value)
  );
  const group = document.createElement("span");
  group.className = "micro-print-choices";
  options.forEach((value) => {
    const choice = document.createElement("span");
    choice.className = "micro-print-choice";
    const box = document.createElement("span");
    box.className = `micro-print-box${selected.has(value) ? " checked" : ""}`;
    box.setAttribute("aria-hidden", "true");
    choice.append(box, document.createTextNode(value));
    group.appendChild(choice);
  });
  return group;
}

function appendMicroCell(row, tag, content, colSpan) {
  const cell = document.createElement(tag);
  if (colSpan) cell.colSpan = colSpan;
  if (content instanceof Node) {
    cell.appendChild(content);
  } else {
    cell.textContent = content || "";
  }
  row.appendChild(cell);
}

function appendMicroTableSection(title, rows) {
  const section = document.createElement("section");
  section.className = "micro-print-section";
  const heading = document.createElement("h3");
  heading.textContent = title;
  section.appendChild(heading);
  const table = document.createElement("table");
  table.className = "micro-print-table";
  const body = document.createElement("tbody");

  rows.forEach((rowData) => {
    const row = document.createElement("tr");
    appendMicroCell(row, "th", rowData[0]);
    appendMicroCell(row, "td", rowData[1]);
    appendMicroCell(row, "th", rowData[2]);
    appendMicroCell(row, "td", rowData[3]);
    body.appendChild(row);
  });

  table.appendChild(body);
  section.appendChild(table);
  microDocumentSections.appendChild(section);
}

function appendMicroPairedSections(leftTitle, leftRows, rightTitle, rightRows) {
  const section = document.createElement("section");
  section.className = "micro-print-section";
  const table = document.createElement("table");
  table.className = "micro-print-table micro-print-paired";
  const body = document.createElement("tbody");
  const titleRow = document.createElement("tr");
  appendMicroCell(titleRow, "th", leftTitle, 2);
  appendMicroCell(titleRow, "th", rightTitle, 2);
  body.appendChild(titleRow);

  const rowCount = Math.max(leftRows.length, rightRows.length);
  for (let index = 0; index < rowCount; index += 1) {
    const row = document.createElement("tr");
    const left = leftRows[index] || ["", ""];
    const right = rightRows[index] || ["", ""];
    appendMicroCell(row, "th", left[0]);
    appendMicroCell(row, "td", left[1]);
    appendMicroCell(row, "th", right[0]);
    appendMicroCell(row, "td", right[1]);
    body.appendChild(row);
  }

  table.appendChild(body);
  section.appendChild(table);
  microDocumentSections.appendChild(section);
}

function appendMicroDocuments() {
  const section = document.createElement("section");
  section.className = "micro-print-section";
  const heading = document.createElement("h3");
  heading.textContent = "KELENGKAPAN DOKUMEN";
  section.appendChild(heading);
  const grid = document.createElement("div");
  grid.className = "micro-print-document-grid";
  const options = Array.from(microForm.querySelectorAll('input[name="documents"]'));
  options.forEach((input) => {
    const label = document.createElement("div");
    label.className = "micro-print-choice";
    const box = document.createElement("span");
    box.className = `micro-print-box${input.checked ? " checked" : ""}`;
    box.setAttribute("aria-hidden", "true");
    label.append(box, document.createTextNode(input.value));
    grid.appendChild(label);
  });
  const other = getMicroValue("other-documents");
  const otherLabel = document.createElement("div");
  otherLabel.className = "micro-print-choice";
  const otherBox = document.createElement("span");
  otherBox.className = "micro-print-box";
  otherBox.setAttribute("aria-hidden", "true");
  otherLabel.append(otherBox, document.createTextNode(`Keterangan lainnya: ${other || "________________"}`));
  grid.appendChild(otherLabel);
  section.appendChild(grid);
  microDocumentSections.appendChild(section);
}

function renderMicroDocument() {
  microDocumentSections.replaceChildren();

  const header = document.createElement("header");
  header.className = "micro-print-header";
  const title = document.createElement("h2");
  title.textContent = "Formulir Aplikasi Pembiayaan";
  const logo = document.createElement("img");
  logo.src = "public/assets/saruma-logo.png";
  logo.alt = "Saruma Sejahtera - PT Bank Perekonomian Rakyat Syariah";
  header.append(title, logo);
  microDocumentSections.appendChild(header);

  appendMicroTableSection("INFORMASI PEMBIAYAAN", [
    ["Jenis pembiayaan", microChoiceValue("financing-type", [
      "Pembiayaan Murabahah",
      "Pembiayaan Musyarakah",
      "Pembiayaan Ijarah Multijasa"
    ]), "Tanggal aplikasi", formatMicroDate(getMicroValue("application-date"))],
    ["Plafond yang diminta", formatMicroCurrency(getMicroValue("requested-amount")), "Jangka waktu", getMicroValue("financing-term") ? `${getMicroValue("financing-term")} Tahun` : ""],
    ["Tujuan pembiayaan", getMicroValue("financing-purpose"), "", ""]
  ]);

  const applicantRows = [
    ["Nama (sesuai KTP)", getMicroValue("applicant-name")],
    ["Nama panggilan", getMicroValue("nickname")],
    ["Jenis kelamin", getMicroValue("gender")],
    ["Nomor KTP", getMicroValue("identity-number")],
    ["KTP berlaku sampai", formatMicroDate(getMicroValue("identity-expiry"))],
    ["Tempat & tanggal lahir", [getMicroValue("birth-place"), formatMicroDate(getMicroValue("birth-date"))].filter(Boolean).join(", ")],
    ["Alamat sesuai KTP", getMicroValue("identity-address")],
    ["Alamat tempat tinggal saat ini", getMicroValue("current-address")],
    ["Lama menempati rumah tinggal", getMicroValue("home-residence-years") ? `${getMicroValue("home-residence-years")} tahun` : ""],
    ["Status tempat tinggal saat ini", microChoiceValue("home-status", ["Milik sendiri", "Warisan", "Kontrakan", "Milik keluarga", "Kost", "Lainnya"])],
    ["Nama ibu kandung", getMicroValue("mother-name")],
    ["Pendidikan terakhir", getMicroValue("education")],
    ["Status perkawinan", getMicroValue("marital-status")],
    ["Jumlah tanggungan", getMicroValue("dependents") ? `${getMicroValue("dependents")} orang` : ""],
    ["No. handphone", getMicroValue("applicant-phone")]
  ];
  const businessRows = [
    ["Tempat usaha", getMicroValue("business-name")],
    ["Bidang usaha", getMicroValue("business-sector")],
    ["Alamat lokasi usaha", getMicroValue("business-address")],
    ["Jarak lokasi usaha", getMicroValue("business-distance")],
    ["Lama usaha", getMicroValue("business-years") ? `${getMicroValue("business-years")} tahun` : ""],
    ["Lama menempati lokasi", getMicroValue("business-location-years") ? `${getMicroValue("business-location-years")} tahun` : ""],
    ["No. handphone", getMicroValue("business-phone")],
    ["Omset rata-rata/bulan", formatMicroCurrency(getMicroValue("business-turnover"))],
    ["Pendapatan rata-rata/bulan", formatMicroCurrency(getMicroValue("business-income"))],
    ["Jumlah hari kerja", getMicroValue("business-workdays")],
    ["Kemampuan angsuran", formatMicroCurrency(getMicroValue("installment-capacity"))]
  ];
  appendMicroPairedSections("DATA PEMOHON", applicantRows, "DATA USAHA", businessRows);

  appendMicroPairedSections("DATA PASANGAN", [
    ["Nama pasangan", getMicroValue("spouse-name")],
    ["No. ID pasangan", getMicroValue("spouse-identity")],
    ["Nomor handphone pasangan", getMicroValue("spouse-phone")],
    ["Alamat tempat tinggal saat ini", getMicroValue("spouse-address")],
    ["Status hubungan / referensi", microChoiceValue("reference-relation", ["Orang tua", "Keluarga", "Tetangga", "Saudara", "Rekan kerja", "Lainnya"])]
  ], "AGUNAN YANG DIJAMINKAN", [
    ["Bentuk agunan", microChoiceValue("collateral-type", ["Tanah kosong", "Tanah & bangunan", "Kendaraan", "Deposito", "Surat berharga", "Lainnya"])],
    ["Hak kepemilikan", microChoiceValue("collateral-owner", ["Sendiri", "Pasangan", "Lainnya", "Orang tua", "Anak"])],
    ["Keterangan agunan", getMicroValue("collateral-details")]
  ]);

  appendMicroTableSection("INFORMASI KUNJUNGAN / REFERENSI", [
    ["Sumber kunjungan", microChoiceValue("contact-source", ["Didatangi pihak Bank", "Mendatangi pihak Bank", "Datang sendiri ke Bank", "Referensi Nasabah lama"]), "", ""]
  ]);
  appendMicroDocuments();

  const declaration = document.createElement("div");
  declaration.className = "micro-print-declarations";
  const applicantDeclaration = document.createElement("p");
  applicantDeclaration.textContent = "Dengan menandatangani aplikasi ini, saya menyatakan keterangan dalam aplikasi ini adalah lengkap dan benar. Saya tidak keberatan untuk memberi imbalan dalam bentuk apa pun kepada pihak Bank atau pihak ketiga jika permohonan pembiayaan ini disetujui.";
  const bankDeclaration = document.createElement("p");
  bankDeclaration.textContent = "Dengan menandatangani formulir ini, saya menyatakan bahwa saya telah melakukan verifikasi dan konfirmasi terhadap kelayakan data pemohon.";
  declaration.append(applicantDeclaration, bankDeclaration);
  microDocumentSections.appendChild(declaration);

  const signatures = document.createElement("div");
  signatures.className = "micro-print-signatures";
  [
    ["Pemohon", getMicroValue("applicant-name")],
    ["Suami/Istri/Penanggung", getMicroValue("guarantor-name") || getMicroValue("spouse-name")],
    ["Marketing", getMicroValue("marketing-name")]
  ].forEach(([role, name]) => {
    const block = document.createElement("div");
    block.className = "micro-print-signature";
    const roleLabel = document.createElement("strong");
    roleLabel.textContent = role;
    const nameLine = document.createElement("span");
    nameLine.className = "micro-print-signature-name";
    nameLine.textContent = name || " ";
    const dateLine = document.createElement("span");
    dateLine.className = "micro-print-signature-date";
    dateLine.textContent = "Tgl: __________________";
    block.append(roleLabel, nameLine, dateLine);
    signatures.appendChild(block);
  });
  microDocumentSections.appendChild(signatures);
}

microForm.addEventListener("submit", (event) => {
  event.preventDefault();
  if (!microForm.reportValidity()) return;
  renderMicroDocument();
  microEditor.hidden = true;
  microDocument.hidden = false;
  microDocument.scrollIntoView({ behavior: "smooth", block: "start" });
});

document.getElementById("micro-edit").addEventListener("click", () => {
  microDocument.hidden = true;
  microEditor.hidden = false;
  document.getElementById("applicant-name").focus();
});

document.getElementById("micro-confirm").addEventListener("click", () => {
  prefillCkpnFromApplication(getMicroValue("applicant-name"), getMicroValue("requested-amount"));
});

document.getElementById("micro-refresh").addEventListener("click", () => {
  microForm.reset();
  microDocumentSections.replaceChildren();
  microDocument.hidden = true;
  microEditor.hidden = false;
  microEditor.scrollIntoView({ behavior: "smooth", block: "start" });
});

document.getElementById("micro-print").addEventListener("click", () => {
  document.body.classList.add("micro-active");
  window.print();
});

window.addEventListener("afterprint", () => {
  document.body.classList.remove("micro-active");
});

document.getElementById("micro-tab").addEventListener("click", () => {
  document.body.classList.add("micro-active");
});

document.querySelectorAll(".tab-button:not(#micro-tab)").forEach((button) => {
  button.addEventListener("click", () => document.body.classList.remove("micro-active"));
});
