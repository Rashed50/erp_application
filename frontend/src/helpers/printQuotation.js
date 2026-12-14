// src/helpers/printQuotation.js
//
// Prints a quotation on an A4 sheet reproducing the company's sample design
// (samples/quotation pdf.pdf): letterhead (logo + wordmark + address) with a
// blue rule, underlined blue "QUOTATION" title, bold meta line, To / Sub block,
// bordered items table with the totals continued as rows (Total / VAT % /
// Grand total / In Word), Terms and Conditions, two signatures and the blue
// contact footer bar.
//
// Branding (name, address, email, phone, logo) comes from Settings; the logo
// and, when Settings has no company name, the whole letterhead fall back to the
// art extracted from the sample.

import quotationLogo from '@/assets/quotation-logo.png'
import quotationLetterhead from '@/assets/quotation-letterhead.png'
import { amountInWords } from '@/helpers/amountInWords'

// Colours sampled from the sample PDF.
const BLUE = '#0070c0'
const TITLE_BLUE = '#0563c1'
const COMPANY_BLUE = '#1f6fb2'

// The sheet is written into an about:blank iframe, so every image needs an
// absolute URL. Uploaded files are rebased on the API origin because the
// backend builds their URLs from APP_URL, which can be stale (wrong port or
// domain) or use http on an https page.
const API_ORIGIN = (() => {
    try {
        return new URL(import.meta.env.VITE_API_BASE_URL || window.location.origin).origin
    } catch {
        return window.location.origin
    }
})()

const resolveFileUrl = (value) => {
    if (!value) return ''
    try {
        const url = new URL(value, API_ORIGIN)
        // Files stored by the API live under /storage; keep them on the API origin.
        if (url.pathname.startsWith('/storage/')) {
            return `${API_ORIGIN}${url.pathname}${url.search}`
        }
        return url.href
    } catch {
        return value
    }
}

// Bundled assets are relative in the Vite manifest; make them usable in the iframe.
const absoluteAsset = (value) => new URL(value, window.location.origin).href
const FALLBACK_LOGO = absoluteAsset(quotationLogo)
const FALLBACK_LETTERHEAD = absoluteAsset(quotationLetterhead)

const SAMPLE_COMPANY = {
    company_name: 'SN ENGINEERING WORKS',
    address: 'BLUE SEA MARKET, NAUJOR, GAZIPUR',
    email: 'SNENGINEERINGW@GMAIL.COM',
    phone: '01717671536',
}

import { formatDateTime } from '@/helpers/formatDateTime';

const escapeHtml = (value) =>
    String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')

const withBreaks = (value) => escapeHtml(value).replace(/\r?\n/g, '<br>')

const money = (value) =>
    Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

const qtyFormat = (value) =>
    Number(value || 0).toLocaleString('en-US', { maximumFractionDigits: 2 })

// "2026-09-22" -> "22.09.2026"
const formatDate = (value) => {
    if (!value) return ''
    const [year, month, day] = String(value).slice(0, 10).split('-')
    return `${day}.${month}.${year}`
}

// Lakh/crore wording as on the sample sheet ("Lac"), without the "Taka" suffix.
const inWords = (value) =>
    amountInWords(value)
        .replace(/\bLakh\b/g, 'Lac')
        .replace(/\s*Taka\b/, '')
        .replace(/\s+/g, ' ')
        .trim()

// Branding for the sheet: the quotation's "Quotation For" sub-company wins, then
// the main company from Settings, then the sample letterhead.
const resolveBranding = (quotation, company) => {
    const sub = {
        name: quotation.concern_company_name,
        address: quotation.concern_company_address,
        email: quotation.concern_company_email,
        phone: quotation.concern_company_phone,
        logo: quotation.concern_company_logo_url,
    }
    const main = {
        name: company.company_name,
        address: company.address,
        email: company.email,
        phone: company.phone,
        logo: company.logo_url,
    }
    const pick = (key) => sub[key] || main[key] || ''

    return {
        name: pick('name'),
        address: pick('address'),
        email: pick('email'),
        phone: pick('phone'),
        logo: resolveFileUrl(pick('logo')),
        // Only use the sample letterhead art when nothing at all is configured.
        useSampleLetterhead: !sub.name && !main.name && !sub.logo && !main.logo,
    }
}

const buildHeader = (branding) => {
    const name = branding.name || SAMPLE_COMPANY.company_name
    const address = branding.address || SAMPLE_COMPANY.address
    const logo = branding.logo || FALLBACK_LOGO

    // No company configured at all: use the sample letterhead art so the sheet
    // still looks exactly like the reference.
    if (branding.useSampleLetterhead) {
        return `<div class="letterhead"><img src="${FALLBACK_LETTERHEAD}" alt="Letterhead"></div>`
    }

    return `
        <div class="letterhead">
            <img class="logo" src="${escapeHtml(logo)}" alt="Logo"
                onerror="this.onerror=null;this.src='${escapeHtml(FALLBACK_LOGO)}'">
            <div class="identity">
                <div class="wordmark">${escapeHtml(name)}</div>
                <div class="address">${escapeHtml(address)}</div>
            </div>
        </div>`
}

const buildHtml = (quotation, company = {}) => {
    const items = quotation.items ?? []
    const terms = quotation.terms ?? []
    const branding = resolveBranding(quotation, company || {})

    const rows = items.map((item, index) => {
        const lineTotal = (Number(item.qty) || 0) * (Number(item.unit_price) || 0)
        const unit = (item.unit_short_name || item.unit_name || '').toString()

        return `
            <tr>
                <td class="c">${index + 1}</td>
                <td class="desc">
                    <strong>${escapeHtml(item.item_name)}</strong>
                    ${item.description ? `<br>${withBreaks(item.description)}` : ''}
                </td>
                <td class="c">${escapeHtml(unit)}</td>
                <td class="c">${qtyFormat(item.qty)}</td>
                <td class="r">${money(item.unit_price)}</td>
                <td class="r">${money(lineTotal)}</td>
            </tr>`
    }).join('')

    const gross = Number(quotation.total_amount) || 0
    const discount = Number(quotation.discount_amount) || 0
    const vat = Number(quotation.vat_amount) || 0
    const netTotal = Number(quotation.net_total) || 0
    const taxable = gross - discount
    const vatPercent = taxable > 0 ? Number(((vat / taxable) * 100).toFixed(2)) : 0
    const sl = items.length

    // Totals continue the items table as rows 6,7,8,9 — exactly as in the sample.
    const totalRows = `
        ${discount > 0 ? `
        <tr class="totals-row">
            <td class="c">${sl + 1}</td>
            <td colspan="4" class="r strong">Discount</td>
            <td class="r strong">${money(discount)}</td>
        </tr>` : ''}
        <tr class="totals-row">
            <td class="c">${sl + 1 + (discount > 0 ? 1 : 0)}</td>
            <td colspan="4" class="r strong">Total</td>
            <td class="r strong">${money(gross - discount)}</td>
        </tr>
        <tr class="totals-row">
            <td class="c">${sl + 2 + (discount > 0 ? 1 : 0)}</td>
            <td colspan="4" class="r strong">VAT ${vatPercent}%</td>
            <td class="r strong">${money(vat)}</td>
        </tr>
        <tr class="totals-row">
            <td class="c">${sl + 3 + (discount > 0 ? 1 : 0)}</td>
            <td colspan="4" class="r strong">Grand total</td>
            <td class="r strong">${money(netTotal)}</td>
        </tr>
        <tr class="totals-row words-row">
            <td class="c">${sl + 4 + (discount > 0 ? 1 : 0)}</td>
            <td colspan="5"><strong>In Word:</strong> ${escapeHtml(inWords(netTotal))}</td>
        </tr>
    `

    const title = `Quotation ${quotation.invoice_number ?? ''}`.trim()

    const termsHtml = terms.length
        ? `<div class="terms">
               <h4>Terms and Conditions:</h4>
               <ul>
                   ${terms.map((term) => `<li><span class="term-star">&#9733;</span><span>${escapeHtml(term.text)}</span></li>`).join('')}
               </ul>
           </div>`
        : ''

    const notesHtml = ""; // don't use notes in quotation print
    //  quotation.notes
    //     ? `<div class="notes"><strong>Note:</strong> ${withBreaks(quotation.notes)}</div>`
    //     : ''

    const footerEmail = branding.email || SAMPLE_COMPANY.email
    const footerPhone = branding.phone || SAMPLE_COMPANY.phone

    return `<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>${escapeHtml(title)}</title>
<style>
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    html, body { margin: 0; padding: 0; }
    body { font-family: 'Times New Roman', Times, serif; font-size: 13px; color: #000; line-height: 1.35; }

    /* Repeating header/footer on every page, content kept clear of both. */
    table.layout { width: 100%; border-collapse: collapse; }
    table.layout > thead > tr > td,
    table.layout > tbody > tr > td,
    table.layout > tfoot > tr > td { padding: 0 14mm; }
    .header-space { height: 42mm; }
    .footer-space { height: 26mm; }

    /* ---------- Letterhead ---------- */
    .page-header { position: fixed; top: 0; left: 0; right: 0; padding: 8mm 14mm 0; background: #fff; }
    .letterhead { display: flex; align-items: center; gap: 10px; }
    .letterhead img.logo { height: 18mm; width: auto; object-fit: contain; }
    .letterhead img { max-width: 100%; }
    .letterhead .identity { flex: 1; text-align: center; }
    .wordmark {
        font-size: 30px; font-style: italic; font-weight: bold; letter-spacing: 2px;
        color: ${COMPANY_BLUE}; text-shadow: 0.5px 0.5px 0 rgba(0,0,0,0.15); white-space: nowrap;
    }
    .address { font-size: 11px; font-weight: bold; font-style: italic; letter-spacing: 1px; margin-top: 2mm; text-transform: uppercase; }
    .rule { height: 4px; background: ${BLUE}; margin-top: 4mm; }
    .rule-thin { border-bottom: 1px solid #000; }

    /* Content fills the sheet so the signatures sit near the bottom. */
    .content { min-height: 214mm; display: flex; flex-direction: column; }

    /* ---------- Title & meta ---------- */
    .title { text-align: center; color: ${TITLE_BLUE}; text-decoration: underline; font-size: 15px; font-weight: bold; letter-spacing: 1px; margin: 8mm 0 6mm; }
    .meta { display: flex; justify-content: space-between; font-weight: bold; margin-bottom: 5mm; }
    .to p { margin: 1px 0; }
    .to .name { font-weight: normal; }
    .sub { margin: 2mm 0 4mm; }

    /* ---------- Items table ---------- */
    table.items { width: 100%; border-collapse: collapse; margin-top: 4mm; }
    table.items th, table.items td { border: 1px solid #000; padding: 4px 6px; vertical-align: middle; overflow-wrap: anywhere; }
    table.items th { text-align: center; font-weight: bold; }
    table.items tr { page-break-inside: avoid; }
    table.items td.desc { vertical-align: top; }
    .c { text-align: center; }
    .r { text-align: right; }

    .strong { font-weight: bold; }
    tr.totals-row td { border-top: 1px solid #000; }
    tr.words-row td { font-weight: normal; }

    /* ---------- Terms / notes ---------- */
    .terms { margin-top: 10mm; page-break-inside: avoid; }
    .terms h4 { margin: 0 0 4mm; font-size: 13px; font-weight: bold; }
    .terms ul { list-style: none; margin: 0; padding: 0; }
    .terms li { display: flex; align-items: flex-start; gap: 2.5mm; margin: 0 0 2mm; page-break-inside: avoid; }
    .terms .term-star { flex: 0 0 auto; color: ${BLUE}; font-size: 11px; line-height: 1.6; }
    .notes { margin-top: 6mm; }

    /* ---------- Signatures ---------- */
    .signs { display: flex; justify-content: space-between; align-items: flex-end; margin-top: auto; padding-top: 16mm; page-break-inside: avoid; }
    .sign { width: 210px; text-align: center; }
    .sign .signer { height: 20px; font-weight: bold; }
    .sign .line { border-top: 1px solid ${BLUE}; }
    .sign .label { padding-top: 3px; font-style: italic; font-weight: bold; color: ${BLUE}; font-family: Arial, Helvetica, sans-serif; font-size: 12px; }

    /* ---------- Fixed blue footer ---------- */
    .page-footer { position: fixed; left: 0; right: 0; bottom: 0; padding: 0 14mm 8mm; background: #fff; }
    .page-footer .bar { border-top: 4px solid ${BLUE}; padding-top: 6px; display: flex; justify-content: space-between;
        font-family: Arial, Helvetica, sans-serif; font-size: 13px; font-weight: 800; letter-spacing: 0.5px; color: ${BLUE}; }

</style>
</head>
<body>

<div class="page-header">
    ${buildHeader(branding)}
    <div class="rule"></div>
    <div class="rule-thin"></div>
</div>

<table class="layout">
    <thead><tr><td><div class="header-space"></div></td></tr></thead>

    <tbody><tr><td>
        <div class="content">
        <h3 class="title">QUOTATION</h3>

        <div class="meta">
            <div>Quotation No- ${escapeHtml(quotation.invoice_number)}</div>
            <div>Date: ${escapeHtml(formatDate(quotation.issue_date))}</div>
        </div>

        <div class="to">
            <p>To</p>
            <p class="name">${escapeHtml(quotation.customer_name)}</p>
            ${quotation.customer_address ? `<p class="name">${withBreaks(quotation.customer_address)}</p>` : ''}
        </div>

        ${quotation.description ? `<div class="sub"><strong>Sub:</strong> ${withBreaks(quotation.description)}</div>` : ''}

        <table class="items">
            <thead>
                <tr>
                    <th style="width: 6%;">SL</th>
                    <th>Description</th>
                    <th style="width: 9%;">Unit</th>
                    <th style="width: 7%;">Qty</th>
                    <th style="width: 14%;">Unit rate</th>
                    <th style="width: 16%;">Total amount</th>
                </tr>
            </thead>
            <tbody>${rows}${totalRows}</tbody>
        </table>

        ${termsHtml}
        ${notesHtml}

        <div class="entry-note">
         </div>

        <div class="signs">
            <div class="sign">
                <div class="signer"></div>
                <div class="line"></div>
                <div class="label">Receiver's Signature</div>
            </div>
            <div class="sign">
                <div class="signer">${escapeHtml(quotation.signature_by)}</div>
                <div class="line"></div>
                <div class="label">Authorized Signature</div>
            </div>
        </div>
        </div>
    </td></tr></tbody>

    <tfoot><tr><td><div class="footer-space"></div></td></tr></tfoot>
</table>

<div class="page-footer">
    <div class="bar">
        <span>EMAIL: ${escapeHtml(footerEmail)}</span>
        <span>CELL PHN NO: ${escapeHtml(footerPhone)}</span>
    </div>
</div>

</body>
</html>`
}

// Poll each image until it has loaded (or failed), so the logo is painted
// before the browser snapshots the page for printing.
const waitForImages = (doc, timeout = 4000) =>
    Promise.all(
        Array.from(doc.images).map(
            (image) =>
                new Promise((resolve) => {
                    const deadline = Date.now() + timeout
                    const check = () => {
                        if (image.complete || Date.now() >= deadline) {
                            resolve()
                            return
                        }
                        setTimeout(check, 50)
                    }
                    check()
                })
        )
    )

/**
 * Prints one quotation (the object returned by GET /api/quotations/{id}) in the
 * company's sample layout. Pass the Settings company object for branding; when
 * omitted the sample letterhead/contacts are used.
 */
export function printQuotation(quotation, company = {}) {
    const iframe = document.createElement('iframe')
    iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;'
    document.body.appendChild(iframe)

    const frameWindow = iframe.contentWindow
    const frameDocument = frameWindow.document

    frameDocument.open()
    frameDocument.write(buildHtml(quotation, company || {}))
    frameDocument.close()

    const cleanup = () => setTimeout(() => iframe.remove(), 500)
    frameWindow.onafterprint = cleanup

    setTimeout(async () => {
        await waitForImages(frameDocument)
        frameWindow.focus()
        frameWindow.print()
        setTimeout(() => iframe.remove(), 60000)
    }, 300)
}
