// src/helpers/printQuotation.js
//
// Prints a quotation on A4 using the shared SN letterhead/footer from
// printShared.js. Body text and the table use Times New Roman, matching the
// Challan reference; Terms & Conditions are printed with literal "*" bullets.

import { amountInWords } from '@/helpers/amountInWords'
import {
    QUOTATION_TITLE_BLUE,
    SAMPLE_COMPANY,
    buildFooter,
    buildLetterhead,
    buildSignatures,
    escapeHtml,
    formatDate,
    qtyFormat,
    resolveBranding,
    sharedSheetStyles,
    waitForImages,
    withBreaks,
} from '@/helpers/printShared'

const money = (value) =>
    Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

// Lakh/crore wording as on the sample sheet ("Lac"), without the "Taka" suffix.
const inWords = (value) =>
    amountInWords(value)
        .replace(/\bLakh\b/g, 'Lac')
        .replace(/\s*Taka\b/, '')
        .replace(/\s+/g, ' ')
        .trim()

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
               ${terms.map((term) => `<div class="term">* ${escapeHtml(term.text)}</div>`).join('')}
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
    ${sharedSheetStyles}

    body { font-family: 'Times New Roman', Times, serif; font-size: 10pt; line-height: 1.2; color: #000; }

    /* Repeating header/footer; content stays clear of both. */
    table.layout { width: 595.32pt; border-collapse: collapse; }
    table.layout > thead > tr > td,
    table.layout > tbody > tr > td,
    table.layout > tfoot > tr > td { padding: 0 39.41pt 0 43.33pt; }
    .header-space { height: 131.33pt; }
    .footer-space { height: 67.75pt; }

    /* ---------- Content ---------- */
    .content { min-height: 642pt; display: flex; flex-direction: column; }

    .title { margin: 0 0 17pt; padding-right: 23.9pt; text-align: center; }
    .title span {
        display: inline-block; padding-bottom: 1pt;
        border-bottom: 1.08pt solid ${QUOTATION_TITLE_BLUE};
        font-family: 'Times New Roman', Times, serif;
        font-size: 11.33pt; font-weight: bold; line-height: 13pt;
        color: ${QUOTATION_TITLE_BLUE};
    }

    .meta { display: flex; justify-content: space-between; line-height: 17.33pt; }
    .doc-block { line-height: 17.33pt; }
    .doc-block p { margin: 0; }

    /* ---------- Items table ---------- */
    table.items { width: 100%; table-layout: fixed; border-collapse: collapse; margin-top: 15pt; }
    table.items th, table.items td {
        border: 0.48pt solid #000;
        font-family: 'Times New Roman', Times, serif;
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
</style>
</head>
<body>

<div class="page-header">
    ${buildLetterhead(branding)}
    <div class="blue-bar top-rule"></div>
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

            ${buildSignatures(quotation.signature_by)}
        </div>
    </td></tr></tbody>

    <tfoot><tr><td><div class="footer-space"></div></td></tr></tfoot>
</table>

${buildFooter(footerEmail, footerPhone)}

</body>
</html>`
}

/**
 * Prints one quotation (the object returned by GET /api/quotations/{id}).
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



