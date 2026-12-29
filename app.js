"use strict";

const currency = new Intl.NumberFormat("id-ID", {style:"currency",currency:"IDR",maximumFractionDigits:0});
const nominal = new Intl.NumberFormat("id-ID", {maximumFractionDigits:0});
const number = new Intl.NumberFormat("id-ID", {maximumFractionDigits:2});
const periodDate = new Intl.DateTimeFormat("id-ID", {day:"numeric",month:"long",year:"numeric",timeZone:"UTC"});
const STORAGE_KEY = "saruma-ckpn-portfolio-v1";

const marginForm = document.getElementById("margin-form");
const ckpnForm = document.getElementById("ckpn-form");
const scheduleBody = document.getElementById("schedule-body");
const scheduleTotal = document.getElementById("schedule-total");
const portfolioBody = document.getElementById("portfolio-body");
let currentSchedule = [];
let currentCalculation = null;
let portfolio = readPortfolio();
let toastTimeout;

function formatCurrency(value){ return currency.format(Math.round(value)); }
function parseNominal(value){ const digits=String(value).replace(/\D/g,""); return digits ? Number(digits) : NaN; }
function formatNominalInput(input){
  const formatValue=()=>{ const digits=input.value.replace(/\D/g,""); input.value=digits ? nominal.format(Number(digits)) : ""; };
  formatValue(); input.addEventListener("input",formatValue);
}
function formatPeriod(date){ return periodDate.format(date); }
function showToast(message,isError){
  const toast=document.getElementById("toast"); toast.textContent=message;
  toast.style.borderLeftColor=isError ? "#b64d43":"#d78a37";
  toast.classList.add("visible"); window.clearTimeout(toastTimeout);
  toastTimeout=window.setTimeout(()=>toast.classList.remove("visible"),3000);
}
function prefillCkpnFromApplication(name,financingLimit){
  const facilityName=String(name||"").trim();
  const amount=Number(financingLimit);
  if(!facilityName){showToast("Nama debitur wajib diisi sebelum konfirmasi.",true);return false;}
  if(facilityName.length>80){showToast("Nama debitur tidak boleh lebih dari 80 karakter.",true);return false;}
  if(!Number.isSafeInteger(amount)||amount<=0){showToast("Isi plafon pembiayaan dengan nilai rupiah lebih dari nol.",true);return false;}
  document.getElementById("facility-name").value=facilityName;
  document.getElementById("financing-limit").value=nominal.format(amount);
  document.getElementById("ckpn-tab").click();
  document.getElementById("financing-margin").focus();
  showToast("Nama dan plafon siap di Estimasi CKPN. Lengkapi margin lalu hitung CKPN.");
  return true;
}
function readPortfolio(){
  try{
    const stored=JSON.parse(localStorage.getItem(STORAGE_KEY)||"[]");
    return Array.isArray(stored)?stored.filter(item=>item&&typeof item.id==="string"&&typeof item.name==="string"&&Number.isFinite(item.ecl)):[];
  }catch(error){ console.error("Tidak dapat membaca rekap CKPN.",error); return []; }
}
function savePortfolio(){
  try{ localStorage.setItem(STORAGE_KEY,JSON.stringify(portfolio)); renderPortfolio(); return true; }
  catch(error){ console.error("Tidak dapat menyimpan rekap CKPN.",error); showToast("Rekap tidak dapat disimpan di browser ini.",true); return false; }
}
function dueDateForPeriod(startDate,period){
  const [startYear,startMonth,startDay]=startDate.split("-").map(Number);
  const monthIndex=startYear*12+startMonth-1+period;
  const year=Math.floor(monthIndex/12);
  const month=monthIndex-year*12;
  const lastDay=new Date(Date.UTC(year,month+1,0)).getUTCDate();
  return new Date(Date.UTC(year,month,Math.min(startDay,lastDay)));
}
function buildSchedule(principal,monthlyRate,periods,startDate){
  const principalPerMonth=principal/periods;let balance=principal;
  const rows=[];
  for(let month=1;month<=periods;month++){
    const opening=balance;
    const principalPaid=month===periods?balance:principalPerMonth;
    const margin=opening*monthlyRate;
    const actualPayment=principalPaid+margin;balance=Math.max(0,opening-principalPaid);
    const date=dueDateForPeriod(startDate,month);
    rows.push({month,date,opening,payment:actualPayment,margin,principal:principalPaid,closing:balance});
  }
  return rows;
}
function renderSchedule(rows){
  scheduleBody.replaceChildren();
  rows.forEach(row=>{
    const tr=document.createElement("tr");
    [formatPeriod(row.date),formatCurrency(row.principal),formatCurrency(row.margin),formatCurrency(row.payment),formatCurrency(row.closing)].forEach(value=>{
      const td=document.createElement("td");td.textContent=value;tr.appendChild(td);
    });
    scheduleBody.appendChild(tr);
  });
  const totals=["principal","margin","payment"].map(key=>rows.reduce((total,row)=>total+row[key],0));
  totals.push(rows[rows.length-1].closing);
  scheduleTotal.querySelectorAll("td").forEach((cell,index)=>{cell.textContent=formatCurrency(totals[index]);});
  scheduleTotal.hidden=false;
}
function refreshMargin(){
  marginForm.querySelectorAll("input").forEach(input=>{input.value="";});
  currentSchedule=[];currentCalculation=null;
  ["annual-rate","sale-price-total","monthly-payment","last-payment","total-margin"].forEach(id=>{document.getElementById(id).textContent="—";});
  const tr=document.createElement("tr");tr.className="empty-row";
  const td=document.createElement("td");td.colSpan=5;td.textContent="Masukkan data pembiayaan untuk melihat jadwal.";
  tr.appendChild(td);scheduleBody.replaceChildren(tr);
  scheduleTotal.hidden=true;
  document.getElementById("download-schedule").disabled=true;
  document.getElementById("principal").focus();
}
function calculateMargin(event){
  event.preventDefault();if(!marginForm.reportValidity())return;
  const principal=parseNominal(document.getElementById("principal").value);
  const annualRatePercent=Number(document.getElementById("margin-rate").value);
  const startDate=document.getElementById("start-date").value;
  const periods=Number(document.getElementById("tenor").value);
  if(!Number.isSafeInteger(principal)||principal<=0||!Number.isFinite(annualRatePercent)||annualRatePercent<0){showToast("Isi plafon dan persentase margin tahunan yang valid.",true);return;}
  if(!Number.isSafeInteger(periods)||periods<1){showToast("Tenor harus berupa jumlah bulan bulat.",true);return;}
  try{
    const monthlyRate=annualRatePercent/1200;
    const schedule=buildSchedule(principal,monthlyRate,periods,startDate);
    const totalMargin=schedule.reduce((total,row)=>total+row.margin,0);
    const salePrice=principal+totalMargin;
    if(!Number.isSafeInteger(Math.round(salePrice))||salePrice<=0||!Number.isFinite(annualRatePercent)||!Number.isFinite(totalMargin))throw new Error("Harga jual berada di luar rentang perhitungan.");
    currentSchedule=schedule;
    currentCalculation={principal,annualRatePercent,periods,startDate,totalMargin,salePrice};
    document.getElementById("annual-rate").textContent=`${number.format(annualRatePercent)}%`;
    document.getElementById("sale-price-total").textContent=formatCurrency(salePrice);
    document.getElementById("monthly-payment").textContent=formatCurrency(schedule[0].payment);
    document.getElementById("last-payment").textContent=formatCurrency(schedule[schedule.length-1].payment);
    document.getElementById("total-margin").textContent=formatCurrency(totalMargin);
    renderSchedule(schedule);document.getElementById("download-schedule").disabled=false;
  }catch(error){showToast(error.message||"Perhitungan margin gagal.",true);}
}
function calculateCkpn(event){
  event.preventDefault();if(!ckpnForm.reportValidity())return;
  const name=document.getElementById("facility-name").value.trim();
  const stage=Number(document.getElementById("stage").value);
  const financingLimit=parseNominal(document.getElementById("financing-limit").value);
  const margin=parseNominal(document.getElementById("financing-margin").value);
  const ead=parseNominal(document.getElementById("ead").value);
  const pdPercent=Number(document.getElementById("pd").value);
  const lgdPercent=Number(document.getElementById("lgd").value);
  const annualRatePercent=Number(document.getElementById("discount-rate").value);
  const timingMonths=Number(document.getElementById("loss-timing").value);
  if(!name){showToast("Nama nasabah atau referensi wajib diisi.",true);return;}
  if(![financingLimit,margin,ead,pdPercent,lgdPercent,annualRatePercent,timingMonths].every(Number.isFinite)||financingLimit<=0||margin<0||ead<=0||pdPercent<0||pdPercent>100||lgdPercent<0||lgdPercent>100||annualRatePercent<0||timingMonths<0||timingMonths>360){showToast("Periksa kembali nilai input CKPN.",true);return;}
  const pd=pdPercent/100,lgd=lgdPercent/100,undiscounted=ead*pd*lgd;
  const discountFactor=Math.pow(1+annualRatePercent/100,-(timingMonths/12));
  const ecl=undiscounted*discountFactor;
  const exposure={id:`${Date.now()}-${Math.random().toString(36).slice(2,8)}`,name,stage,financingLimit,margin,ead,pd:pdPercent,lgd:lgdPercent,ecl};
  document.getElementById("ckpn-amount").textContent=formatCurrency(ecl);
  document.getElementById("undiscounted-loss").textContent=formatCurrency(undiscounted);
  document.getElementById("discount-factor").textContent=number.format(discountFactor);
  document.getElementById("result-stage").textContent=`Stage ${stage}`;
  portfolio.push(exposure);
  if(savePortfolio())showToast("Perhitungan berhasil. Nasabah otomatis ditambahkan ke rekap CKPN.");
  else portfolio.pop();
}
function renderPortfolio(){
  portfolioBody.replaceChildren();
  if(portfolio.length===0){
    [[portfolioBody,9,"Belum ada eksposur. Isi dan hitung formulir CKPN untuk menambahkan data secara otomatis."]].forEach(([body,colSpan,message])=>{
      const tr=document.createElement("tr");tr.className="empty-row";const td=document.createElement("td");td.colSpan=colSpan;td.textContent=message;tr.appendChild(td);body.appendChild(tr);
    });
  }
  else portfolio.forEach(item=>{
    const tr=document.createElement("tr");
    [item.name,`Stage ${item.stage}`,Number.isFinite(item.financingLimit)?formatCurrency(item.financingLimit):"—",Number.isFinite(item.margin)?formatCurrency(item.margin):"—",formatCurrency(item.ead),`${number.format(item.pd)}%`,`${number.format(item.lgd)}%`,formatCurrency(item.ecl)].forEach(value=>{const td=document.createElement("td");td.textContent=value;tr.appendChild(td);});
    const action=document.createElement("td");const remove=document.createElement("button");remove.type="button";remove.className="button-danger-quiet";remove.textContent="Hapus";remove.addEventListener("click",()=>{portfolio=portfolio.filter(entry=>entry.id!==item.id);savePortfolio();});action.appendChild(remove);tr.appendChild(action);portfolioBody.appendChild(tr);

  });
  document.getElementById("portfolio-total").textContent=formatCurrency(portfolio.reduce((total,item)=>total+item.ecl,0));
  document.getElementById("download-portfolio").disabled=portfolio.length===0;
  document.getElementById("clear-portfolio").disabled=portfolio.length===0;
}
function escapeXml(value){
  return String(value??"").replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F\uFFFE\uFFFF]/g,"")
    .replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&apos;");
}
function excelColumn(index){
  let name="";
  for(let value=index+1;value>0;value=Math.floor((value-1)/26))name=String.fromCharCode(65+(value-1)%26)+name;
  return name;
}
const crc32Table=new Uint32Array(256);
for(let index=0;index<256;index++){
  let value=index;
  for(let bit=0;bit<8;bit++)value=(value&1)?0xEDB88320^(value>>>1):value>>>1;
  crc32Table[index]=value>>>0;
}
function crc32(bytes){
  let checksum=0xFFFFFFFF;
  for(let index=0;index<bytes.length;index++)checksum=(checksum>>>8)^crc32Table[(checksum^bytes[index])&0xFF];
  return (checksum^0xFFFFFFFF)>>>0;
}
function createExcelWorkbook(sheetName,rows){
  if(rows.length>1048576||rows.some(row=>row.length>16384))throw new Error("Data melebihi batas ukuran lembar Excel.");
  const encoder=new TextEncoder();
  const safeSheetName=String(sheetName).replace(/[\\/?*:[\]]/g,"_").slice(0,31)||"Data";
  const sheetRows=rows.map((row,rowIndex)=>{
    const cells=row.map((value,columnIndex)=>{
      const reference=`${excelColumn(columnIndex)}${rowIndex+1}`;
      if(value&&typeof value==="object"&&typeof value.formula==="string"){
        if(!Number.isFinite(value.cachedValue))throw new Error("Nilai formula Excel tidak valid.");
        return `<c r="${reference}" s="1"><f>${escapeXml(value.formula)}</f><v>${value.cachedValue}</v></c>`;
      }
      if(typeof value==="number"&&Number.isFinite(value))return `<c r="${reference}" s="1"><v>${value}</v></c>`;
      const style=rowIndex===0?' s="2"':"";
      return `<c r="${reference}" t="inlineStr"${style}><is><t xml:space="preserve">${escapeXml(value)}</t></is></c>`;
    }).join("");
    return `<row r="${rowIndex+1}">${cells}</row>`;
  }).join("");
  const files=[
    {name:"[Content_Types].xml",content:'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>'},
    {name:"_rels/.rels",content:'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>'},
    {name:"xl/workbook.xml",content:`<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="${escapeXml(safeSheetName)}" sheetId="1" r:id="rId1"/></sheets><calcPr calcId="191029" calcMode="auto" fullCalcOnLoad="1" forceFullCalc="1"/></workbook>`},
    {name:"xl/_rels/workbook.xml.rels",content:'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>'},
    {name:"xl/styles.xml",content:'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.##"/></numFmts><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFDDEBF7"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>'},
    {name:"xl/worksheets/sheet1.xml",content:`<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>${sheetRows}</sheetData></worksheet>`}
  ];
  const localParts=[],centralParts=[];
  let localOffset=0;
  files.forEach(file=>{
    const name=encoder.encode(file.name);
    const data=encoder.encode(file.content);
    const checksum=crc32(data);
    const localHeader=new Uint8Array(30+name.length);
    const localView=new DataView(localHeader.buffer);
    localView.setUint32(0,0x04034B50,true);localView.setUint16(4,20,true);localView.setUint16(6,0x0800,true);
    localView.setUint16(8,0,true);localView.setUint16(10,0,true);localView.setUint16(12,0x0021,true);
    localView.setUint32(14,checksum,true);localView.setUint32(18,data.length,true);localView.setUint32(22,data.length,true);
    localView.setUint16(26,name.length,true);localView.setUint16(28,0,true);localHeader.set(name,30);
    localParts.push(localHeader,data);
    const centralHeader=new Uint8Array(46+name.length);
    const centralView=new DataView(centralHeader.buffer);
    centralView.setUint32(0,0x02014B50,true);centralView.setUint16(4,20,true);centralView.setUint16(6,20,true);
    centralView.setUint16(8,0x0800,true);centralView.setUint16(10,0,true);centralView.setUint16(12,0,true);
    centralView.setUint16(14,0x0021,true);centralView.setUint32(16,checksum,true);
    centralView.setUint32(20,data.length,true);centralView.setUint32(24,data.length,true);
    centralView.setUint16(28,name.length,true);centralView.setUint16(30,0,true);centralView.setUint16(32,0,true);
    centralView.setUint16(34,0,true);centralView.setUint16(36,0,true);centralView.setUint32(38,0,true);
    centralView.setUint32(42,localOffset,true);centralHeader.set(name,46);centralParts.push(centralHeader);
    localOffset+=localHeader.length+data.length;
  });
  const centralSize=centralParts.reduce((total,part)=>total+part.length,0);
  const endRecord=new Uint8Array(22);
  const endView=new DataView(endRecord.buffer);
  endView.setUint32(0,0x06054B50,true);endView.setUint16(4,0,true);endView.setUint16(6,0,true);
  endView.setUint16(8,files.length,true);endView.setUint16(10,files.length,true);
  endView.setUint32(12,centralSize,true);endView.setUint32(16,localOffset,true);endView.setUint16(20,0,true);
  return new Blob([...localParts,...centralParts,endRecord],{type:"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"});
}
function downloadExcel(filename,sheetName,rows){
  try{
    const url=URL.createObjectURL(createExcelWorkbook(sheetName,rows));
    const link=document.createElement("a");link.href=url;link.download=filename;document.body.appendChild(link);link.click();link.remove();
    window.setTimeout(()=>URL.revokeObjectURL(url),1000);
  }catch(error){console.error("Tidak dapat membuat file Excel.",error);showToast(error.message||"File Excel tidak dapat dibuat.",true);}
}
function formulaCell(formula,cachedValue){return {formula,cachedValue};}
function buildScheduleExcelRows(calculation,schedule){
  const assumptions=[
    ["Plafon pembiayaan (Rp)",calculation.principal],
    ["Margin efektif per tahun (%)",calculation.annualRatePercent],
    ["Tenor (bulan)",calculation.periods],
    ["Tanggal mulai",calculation.startDate]
  ];
  const rows=[["Tanggal angsuran","Pokok angsuran (Rp)","Margin efektif (Rp)","Angsuran total (Rp)","Sisa outstanding pokok (Rp)","","Asumsi perhitungan","Nilai"]];
  schedule.forEach((row,index)=>{
    const rowNumber=index+2;
    const assumption=assumptions[index]||["",""];
    rows.push([
      formatPeriod(row.date),
      formulaCell(index===schedule.length-1?(index===0?"$H$2":`E${rowNumber-1}`):`MIN($H$2/$H$4,${index===0?"$H$2":`E${rowNumber-1}`})`,row.principal),
      formulaCell(`${index===0?"$H$2":`E${rowNumber-1}`}*$H$3/100/12`,row.margin),
      formulaCell(`B${rowNumber}+C${rowNumber}`,row.payment),
      formulaCell(`MAX(0,${index===0?"$H$2":`E${rowNumber-1}`}-B${rowNumber})`,row.closing),
      "",
      assumption[0],
      assumption[1]
    ]);
  });
  while(rows.length<5){
    const assumption=assumptions[rows.length-1]||["",""];
    rows.push(["","","","","","",assumption[0],assumption[1]]);
  }
  const lastScheduleRow=schedule.length+1;
  rows.push([
    "TOTAL",
    formulaCell(`SUM(B2:B${lastScheduleRow})`,schedule.reduce((total,row)=>total+row.principal,0)),
    formulaCell(`SUM(C2:C${lastScheduleRow})`,calculation.totalMargin),
    formulaCell(`SUM(D2:D${lastScheduleRow})`,schedule.reduce((total,row)=>total+row.payment,0)),
    formulaCell(`E${lastScheduleRow}`,schedule[schedule.length-1].closing),
    "","",""
  ]);
  return rows;
}
function updateStageNote(){
  const stage=Number(document.getElementById("stage").value);const label=document.getElementById("pd-label");const note=document.getElementById("stage-note");
  if(stage===1){label.firstChild.textContent="PD 12 bulan ";note.textContent="Stage 1: estimasi menggunakan PD gagal bayar 12 bulan.";}
  else{label.firstChild.textContent="PD sepanjang umur ";note.textContent=stage===2?"Stage 2: gunakan PD sepanjang umur eksposur.":"Stage 3: aset telah mengalami penurunan nilai.";}
}
document.querySelectorAll(".tab-button").forEach(button=>{
  button.addEventListener("click",()=>{
    document.querySelectorAll(".tab-button").forEach(tab=>{const active=tab===button;tab.classList.toggle("active",active);tab.setAttribute("aria-selected",String(active));tab.tabIndex=active?0:-1;});
    document.querySelectorAll(".calculator-panel").forEach(panel=>{panel.hidden=panel.id!==button.dataset.panel;});
  });
});
marginForm.addEventListener("submit",calculateMargin);ckpnForm.addEventListener("submit",calculateCkpn);
document.getElementById("refresh-margin").addEventListener("click",refreshMargin);
document.getElementById("stage").addEventListener("change",updateStageNote);
["principal","financing-limit","financing-margin","ead"].forEach(id=>formatNominalInput(document.getElementById(id)));
document.getElementById("clear-portfolio").addEventListener("click",()=>{if(!window.confirm("Hapus semua eksposur dari rekap di browser ini?"))return;portfolio=[];savePortfolio();});
document.getElementById("download-schedule").addEventListener("click",()=>{if(!currentSchedule.length||!currentCalculation)return;downloadExcel("jadwal-margin-efektif.xlsx","Jadwal Margin",buildScheduleExcelRows(currentCalculation,currentSchedule));});
document.getElementById("download-portfolio").addEventListener("click",()=>{if(!portfolio.length)return;downloadExcel("rekap-estimasi-ckpn.xlsx","Rekap CKPN",[["Nasabah/referensi","Stage","Plafon (Rp)","Margin kontrak (Rp)","EAD (Rp)","PD (%)","LGD (%)","CKPN estimasi (Rp)"],...portfolio.map(item=>[item.name,item.stage,item.financingLimit??"",item.margin??"",item.ead,item.pd,item.lgd,item.ecl])]);});
document.getElementById("current-year")?.remove();
const startDateInput=document.getElementById("start-date");
if(!startDateInput.value){
  const today=new Date();
  startDateInput.value=`${today.getFullYear()}-${String(today.getMonth()+1).padStart(2,"0")}-${String(today.getDate()).padStart(2,"0")}`;
}
renderPortfolio();calculateMargin(new Event("submit",{cancelable:true}));
