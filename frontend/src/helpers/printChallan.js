// src/helpers/printChallan.js
//
// Prints a delivery challan on A4 using the same shared letterhead, blue rules,
// footer and signatures as the quotation sheet. The body follows
// samples/Challan-sample.pdf.

import { useSettingStore } from '@/stores/settings'
import {
    CHALLAN_TITLE_BLUE,
    CHALLAN_UNDERLINE_BLUE,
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

const buildHtml = (challan, company = {}, options = {}) => {
    const items = challan.items ?? []
    const branding = resolveBranding(challan, company || {})
    const numberLabel = options.numberLabel ?? 'Challan No'
    const number = options.number ?? challan.challan_number

    const rows = items.map((item, index) => {
        const unit = (item.unit || item.unit_name || '').toString()
        const name = item.item_name || item.description || ''

        return `
            <tr>
                <td class="c sl">${index + 1}</td>
                <td class="desc">
                    ${escapeHtml(name)}
                    ${item.description && item.item_name ? `<br>${withBreaks(item.description)}` : ''}
                </td>
                <td class="c unit">${escapeHtml(unit)}</td>
                <td class="c qty">${qtyFormat(item.qty)}</td>
            </tr>`
    }).join('')

    const subject = challan.subject || challan.description || challan.work_order_title || ''
    // Stored challans have no dedicated PO field, so the work-order number or
    // the Notes text is shown. A quotation print passes `reference: ''` to
    // suppress that fallback.
    const refPo = options.reference !== undefined
        ? options.reference
        : challan.work_order_no || challan.notes || ''
    const footerEmail = branding.email || SAMPLE_COMPANY.email
    const footerPhone = branding.phone || SAMPLE_COMPANY.phone

    return `<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Challan ${escapeHtml(number)}</title>
<style>
    ${sharedSheetStyles}

    body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.2; color: #000; }

    /* Repeating header/footer; content stays clear of both. */
    table.layout { width: 595.32pt; border-collapse: collapse; }
    table.layout > thead > tr > td,
    table.layout > tbody > tr > td,
    table.layout > tfoot > tr > td { padding: 0 39.41pt 0 43.33pt; }
    .header-space { height: 145.33pt; }
    .footer-space { height: 67.75pt; }

    /* ---------- Content ---------- */
    .content { min-height: 628pt; display: flex; flex-direction: column; }

    .title { margin: 0 0 16.67pt; text-align: center; }
    .title span {
        display: inline-block; padding-bottom: 1pt;
        border-bottom: 1.44pt solid ${CHALLAN_UNDERLINE_BLUE};
        font-family: 'Times New Roman', Times, serif;
        font-size: 18pt; line-height: 20pt; color: ${CHALLAN_TITLE_BLUE};
    }

    .meta { display: flex; justify-content: space-between; line-height: 25.33pt; font-weight: bold; }
    .doc-block { line-height: 24pt; }
    .doc-block p { margin: 0; }
    .sub { margin-top: 2pt; line-height: 27.33pt; }
    .ref { line-height: 27.33pt; }
    .notes { margin-top: 6pt; page-break-inside: avoid; }

    /* ---------- Items table ---------- */
    table.items {
        width: 499.69pt; margin-left: 8.57pt; margin-top: 13.65pt;
        table-layout: fixed; border-collapse: collapse;
    }
    table.items th, table.items td {
        border: 0.48pt solid #000;
        font-family: 'Times New Roman', Times, serif;
        font-size: 12pt;
        line-height: 14.38pt;
        height: 14.38pt;
        vertical-align: middle;
    }
    table.items th { text-align: center; font-weight: bold; }
    table.items td { padding: 0 3pt; }
    table.items td.desc { text-align: left; padding: 0 5.38pt; }
    table.items .c { text-align: center; }
    table.items tr { page-break-inside: avoid; }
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
            <h3 class="title"><span>Challan</span></h3>

            <div class="meta">
                <div>${escapeHtml(numberLabel)}&mdash;${escapeHtml(number)}</div>
                <div>Date: ${escapeHtml(formatDate(challan.issue_date))}</div>
            </div>

            <div class="doc-block">
                <p>To</p>
                <p>${escapeHtml(challan.customer_name)}</p>
                ${challan.customer_address ? `<p>${withBreaks(challan.customer_address)}</p>` : ''}
            </div>

            ${subject ? `<div class="sub"><strong>Sub:</strong> ${withBreaks(subject)}</div>` : ''}
            ${refPo ? `<div class="ref"><strong>Ref. PO:</strong> ${withBreaks(refPo)}</div>` : ''}

            <table class="items">
                <colgroup>
                    <col style="width: 6.41%;">
                    <col style="width: 52.01%;">
                    <col style="width: 21.23%;">
                    <col style="width: 20.35%;">
                </colgroup>
                <thead>
                    <tr>
                        <th>SL</th>
                        <th>Description of Item</th>
                        <th>Unit</th>
                        <th>Qty</th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>

            ${challan.notes && challan.work_order_no ? `<div class="notes"><strong>Note:</strong> ${withBreaks(challan.notes)}</div>` : ''}

            ${buildSignatures(challan.signature_by)}
        </div>
    </td></tr></tbody>

    <tfoot><tr><td><div class="footer-space"></div></td></tr></tfoot>
</table>

${buildFooter(footerEmail, footerPhone)}

</body>
</html>`
}

/**
 * Prints one challan. A quotation's "Challan Print" / "Generate Challan" and a
 * sale's "Challan" action pass a challan-shaped object and options; no challan
 * record is stored.
 */
export function printChallan(challan, company = null, options = {}) {
    const settings = useSettingStore()
    const iframe = document.createElement('iframe')
    iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;'
    document.body.appendChild(iframe)

    const frameWindow = iframe.contentWindow
    const frameDocument = frameWindow.document

    frameDocument.open()
    frameDocument.write(buildHtml(challan, company ?? settings.company ?? {}, options))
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



