// src/helpers/printQuotation.js
//
// Prints a quotation on A4 exactly as the reference
// `samples/quotation pdf.pdf` (page 1):
//
// - Letterhead: logo at x=50pt, the SN wordmark at x=142.76pt and the
//   address centered below it.
// - Blue rule at y=108.10pt, 6.35pt high, with a 0.48pt black outline.
// - Blue underlined QUOTATION title (#538dd3, 11.33pt Times New Roman Bold).
// - 10pt Times New Roman body text; 10pt Aptos Narrow (Arial Narrow fallback)
//   in the table; 0.48pt black table borders.
// - Fixed blue footer bar at y=744.17pt with the Bank Gothic-style contact
//   line below it.
//
// Branding comes from the selected concern company (or the main company from
// Settings). The SN-branded wordmark/address images are used when the company
// is SN ENGINEERING WORKS; other companies get the same layout with text.

import quotationLogo from '@/assets/quotation-logo.png'
import quotationWordmark from '@/assets/quotation-wordmark.png'
import quotationAddress from '@/assets/quotation-address.png'
import { amountInWords } from '@/helpers/amountInWords'

// Colours sampled from the PDF.
const BLUE = '#0070c0'
const TITLE_BLUE = '#538dd3'
const SIGNATURE_BLUE = '#006fc0'
const AUTHORIZED_LINE_BLUE = '#4a7ebb'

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
const WORDMARK_IMAGE = absoluteAsset(quotationWordmark)
const ADDRESS_IMAGE = absoluteAsset(quotationAddress)

const SAMPLE_COMPANY = {
    company_name: 'SN ENGINEERING WORKS',
    address: 'BLUE SEA MARKET, NAUJOR, GAZIPUR',
    email: 'SNENGINEERINGW@GMAIL.COM',
    phone: '01717671536',
}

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
// the main company from Settings, then the sample company.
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
    }
}

const buildHeader = (branding) => {
    const name = branding.name || SAMPLE_COMPANY.company_name
    const address = branding.address || SAMPLE_COMPANY.address
    const logo = branding.logo || FALLBACK_LOGO
    const isSampleCompany = String(name).trim().toUpperCase() === SAMPLE_COMPANY.company_name
    const useSampleAddress =
        isSampleCompany &&
        (!branding.address || String(address).trim().toUpperCase() === SAMPLE_COMPANY.address)

    const identity = isSampleCompany
        ? `<img class="wordmark-image" src="${WORDMARK_IMAGE}" alt="${escapeHtml(name)}">`
        : `<div class="wordmark">${escapeHtml(name)}</div>`

    const addressHtml = useSampleAddress
        ? `<img class="address-image" src="${ADDRESS_IMAGE}" alt="${escapeHtml(address)}">`
        : `<div class="address">${escapeHtml(address)}</div>`

    return `
        <div class="letterhead">
            <img class="logo" src="${escapeHtml(logo)}" alt="Logo"
                onerror="this.onerror=null;this.src='${escapeHtml(FALLBACK_LOGO)}'">
            ${identity}
            ${addressHtml}
        </div>`
}

const buildHtml = (quotation, company = {}) => {
    const items = quotation.items ?? []
    const terms = quotation.terms ?? []
    const branding = resolveBranding(quotation, company || {})

    const rows = items.map((item, index) => {
        const lineTotal = (Number(item.qty) || 0) * (Number(item.unit_price) || 0)
        const unit = (item.unit_short_name || item.unit_name || '').toString()
        const name = item.item_name ? `<strong>${escapeHtml(item.item_name)}</strong>` : ''
        const description = item.description ? withBreaks(item.description) : ''

        return `
            <tr>
                <td class="c sl">${index + 1}</td>
                <td class="desc">${name}${name && description ? '<br>' : ''}${description}</td>
                <td class="c unit">${escapeHtml(unit)}</td>
                <td class="c qty">${qtyFormat(item.qty)}</td>
                <td class="r rate">${money(item.unit_price)}</td>
                <td class="r amount">${money(lineTotal)}</td>
            </tr>`
    }).join('')

    const gross = Number(quotation.total_amount) || 0
    const discount = Number(quotation.discount_amount) || 0
    const vat = Number(quotation.vat_amount) || 0
    const netTotal = Number(quotation.net_total) || 0
    const taxable = gross - discount
    const vatPercent = taxable > 0 ? Number(((vat / taxable) * 100).toFixed(2)) : 0
    const sl = items.length
    let summarySl = sl + 1

    const discountRow = discount > 0
        ? `
        <tr class="summary">
            <td class="c sl">${summarySl++}</td>
            <td colspan="4" class="summary-label strong">Discount</td>
            <td class="r strong">${money(discount)}</td>
        </tr>`
        : ''

    // Totals continue the items table as rows, exactly as in the sample.
    const totalRows = `
        ${discountRow}
        <tr class="summary">
            <td class="c sl">${summarySl++}</td>
            <td colspan="4" class="summary-label strong">Total</td>
            <td class="r strong">${money(taxable)}</td>
        </tr>
        <tr class="summary">
            <td class="c sl">${summarySl++}</td>
            <td colspan="4" class="summary-label">VAT ${vatPercent}%</td>
            <td class="r">${money(vat)}</td>
        </tr>
        <tr class="summary">
            <td class="c sl">${summarySl++}</td>
            <td colspan="4" class="summary-label strong">Grand total</td>
            <td class="r strong">${money(netTotal)}</td>
        </tr>
        <tr class="summary">
            <td class="c sl">${summarySl}</td>
            <td colspan="5" class="in-word"><strong>In Word:</strong> ${escapeHtml(inWords(netTotal))}</td>
        </tr>
    `

    const termsHtml = terms.length
        ? `<div class="terms">
               <h4>Terms and Conditions:</h4>
               ${terms
                   .map(
                       (term, index) =>
                           `<div class="term">${String(index + 1).padStart(2, '0')}.${escapeHtml(term.text)}</div>`
                   )
                   .join('')}
           </div>`
        : ''

    const footerEmail = branding.email || SAMPLE_COMPANY.email
    const footerPhone = branding.phone || SAMPLE_COMPANY.phone

    return `<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Quotation ${escapeHtml(quotation.invoice_number)}</title>
<style>
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    html, body { margin: 0; padding: 0; }
    body {
        font-family: 'Times New Roman', Times, serif;
        font-size: 10pt;
        line-height: 1.2;
        color: #000;
    }

    /* Repeating header/footer; content stays clear of both. */
    table.layout { width: 595.32pt; border-collapse: collapse; }
    table.layout > thead > tr > td,
    table.layout > tbody > tr > td,
    table.layout > tfoot > tr > td { padding: 0 39.41pt 0 43.33pt; }
    .header-space { height: 131.33pt; }
    .footer-space { height: 97.75pt; }

    /* ---------- Letterhead ---------- */
    .page-header { position: fixed; top: 0; left: 0; right: 0; height: 115pt; background: #fff; }
    .letterhead { position: absolute; left: 50pt; top: 27.33pt; width: 440pt; height: 69.2pt; }
    .letterhead .logo { position: absolute; left: 0; top: 0; width: 80pt; height: 66.67pt; object-fit: contain; }
    .wordmark-image { position: absolute; left: 92.76pt; top: 21.06pt; width: 347.33pt; height: 20pt; object-fit: contain; }
    .wordmark {
        position: absolute; left: 92.76pt; top: 21.06pt; width: 347.33pt; height: 20pt;
        text-align: center; font-family: 'Times New Roman', Times, serif;
        font-size: 28pt; font-style: italic; font-weight: bold;
        line-height: 20pt; color: ${BLUE}; letter-spacing: 1.5pt; white-space: nowrap;
    }
    .address-image { position: absolute; left: 159.64pt; top: 62.53pt; width: 129.33pt; height: 6.67pt; object-fit: contain; }
    .address {
        position: absolute; left: 0; top: 60.5pt; width: 440pt; text-align: center;
        font-family: 'Times New Roman', Times, serif;
        font-size: 8pt; font-style: italic; font-weight: bold;
        letter-spacing: 1pt; text-transform: uppercase;
    }

    /* Blue rule with the thin black outline in the sample. */
    .top-rule {
        position: absolute; left: 24.93pt; top: 107.62pt;
        width: 558.09pt; height: 7.31pt;
        background: ${BLUE}; border: 0.48pt solid #000;
    }

    /* ---------- Content ---------- */
    .content { min-height: 612pt; display: flex; flex-direction: column; }

    .title { margin: 0 0 17pt; padding-right: 23.9pt; text-align: center; }
    .title span {
        display: inline-block; padding-bottom: 1pt;
        border-bottom: 1.08pt solid ${TITLE_BLUE};
        font-family: 'Times New Roman', Times, serif;
        font-size: 11.33pt; font-weight: bold; line-height: 13pt;
        color: ${TITLE_BLUE};
    }

    .meta { display: flex; justify-content: space-between; line-height: 17.33pt; }
    .doc-block { line-height: 17.33pt; }
    .doc-block p { margin: 0; }

    /* ---------- Items table ---------- */
    table.items { width: 100%; table-layout: fixed; border-collapse: collapse; margin-top: 15pt; }
    table.items th, table.items td {
        border: 0.48pt solid #000;
        font-family: 'Aptos Narrow', 'Arial Narrow', 'Fira Sans Condensed',
            'Liberation Sans Narrow', 'DejaVu Sans Condensed', Arial, sans-serif;
        font-size: 10pt;
        line-height: 12pt;
    }
    table.items th { height: 14.41pt; text-align: center; vertical-align: middle; font-weight: bold; }
    table.items td { vertical-align: middle; padding: 0 3pt; }
    table.items td.desc { vertical-align: top; padding: 0.5pt 5.38pt; }
    table.items td.sl, table.items td.unit, table.items td.qty { text-align: center; }
    table.items td.rate, table.items td.amount { text-align: right; padding-right: 1pt; }
    table.items .c { text-align: center; }
    table.items .r { text-align: right; }
    table.items .strong { font-weight: bold; }
    table.items tr { page-break-inside: avoid; }

    table.items tr.summary td { height: 14.86pt; }
    table.items td.summary-label { text-align: center; }
    table.items td.in-word { text-align: left; padding: 0 5.38pt; }

    /* ---------- Terms ---------- */
    .terms { margin-top: 33.1pt; page-break-inside: avoid; }
    .terms h4 {
        margin: 0 0 4.7pt; font-family: 'Times New Roman', Times, serif;
        font-size: 10pt; font-weight: bold; line-height: 12pt;
    }
    .terms .term { font-size: 10pt; line-height: 23.33pt; }

    /* ---------- Signatures ---------- */
    .signs {
        display: flex; justify-content: space-between; align-items: flex-end;
        width: 525pt; margin-top: auto; padding-top: 9pt;
        transform: translateY(6.66pt);
        page-break-inside: avoid;
    }
    .sign { text-align: left; }
    .sign.receiver { width: 87.9pt; }
    .sign.authorized { width: 100.25pt; text-align: center; }
    .sign .signer {
        height: 20pt; font-family: Calibri, Arial, sans-serif; font-size: 10pt; line-height: 12pt;
    }
    .sign .line { border-top: 0.75pt solid ${BLUE}; }
    .sign.authorized .line { border-top-color: ${AUTHORIZED_LINE_BLUE}; }
    .sign .label {
        padding-top: 2pt;
        font-family: 'Informal Roman', 'Brush Script MT', 'Segoe Script', cursive;
        font-size: 11.33pt; font-style: italic; font-weight: bold;
        line-height: 13pt; color: ${SIGNATURE_BLUE}; white-space: nowrap;
    }

    /* ---------- Fixed blue footer ---------- */
    .page-footer { position: fixed; left: 0; right: 0; bottom: 0; height: 97.75pt; background: #fff; }
    .footer-bar {
        position: absolute; left: 42.91pt; right: 2.72pt; top: 0; height: 6.95pt;
        background: ${BLUE}; border: 0.48pt solid #000;
    }
    .footer-text {
        position: absolute; left: 43.33pt; top: 11.83pt; width: 508.67pt;
        display: flex; justify-content: space-between;
        font-family: 'Bank Gothic', 'Fira Sans Condensed', 'Arial Narrow', 'Arial Black', sans-serif;
        font-size: 14pt; font-weight: 900; letter-spacing: 0.4pt;
        color: ${BLUE}; text-transform: uppercase; white-space: nowrap;
    }
</style>
</head>
<body>

<div class="page-header">
    ${buildHeader(branding)}
    <div class="top-rule"></div>
</div>

<table class="layout">
    <thead><tr><td><div class="header-space"></div></td></tr></thead>

    <tbody><tr><td>
        <div class="content">
            <h3 class="title"><span>QUOTATION</span></h3>

            <div class="meta">
                <div><strong>Quotation No-</strong> ${escapeHtml(quotation.invoice_number)}</div>
                <div><strong>Date:</strong> ${escapeHtml(formatDate(quotation.issue_date))}</div>
            </div>

            <div class="doc-block">
                <p>To</p>
                <p>${escapeHtml(quotation.customer_name)}</p>
                ${quotation.customer_address ? `<p>${withBreaks(quotation.customer_address)}</p>` : ''}
                ${quotation.description ? `<p><strong>Sub:</strong> ${withBreaks(quotation.description)}</p>` : ''}
            </div>

            <table class="items">
                <colgroup>
                    <col style="width: 4.353%;">
                    <col style="width: 52.6%;">
                    <col style="width: 8.766%;">
                    <col style="width: 6.124%;">
                    <col style="width: 12.279%;">
                    <col style="width: 15.879%;">
                </colgroup>
                <thead>
                    <tr>
                        <th>SL</th>
                        <th>Description</th>
                        <th>Unit</th>
                        <th>Qty</th>
                        <th>Unit rate</th>
                        <th>Total amount</th>
                    </tr>
                </thead>
                <tbody>${rows}${totalRows}</tbody>
            </table>

            ${termsHtml}

            <div class="signs">
                <div class="sign receiver">
                    <div class="signer"></div>
                    <div class="line"></div>
                    <div class="label">Receiver's Signature</div>
                </div>
                <div class="sign authorized">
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
    <div class="footer-bar"></div>
    <div class="footer-text">
        <span>Eamil:${escapeHtml(footerEmail)}</span>
        <span>Cell Phn No:${escapeHtml(footerPhone)}</span>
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
 * omitted the sample company's branding is used.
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
