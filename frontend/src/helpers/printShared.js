// Shared layout for the quotation and delivery-challan print sheets.
//
// Both documents use the same SN letterhead, blue rules, contact footer and
// signature placement as samples/quotation pdf.pdf and samples/Challan-sample.pdf.

import quotationLogo from '@/assets/quotation-logo.png'

export const BLUE = '#0070c0'
export const QUOTATION_TITLE_BLUE = '#538dd3'
export const CHALLAN_TITLE_BLUE = '#00aeee'
export const CHALLAN_UNDERLINE_BLUE = '#00aeef'
export const SIGNATURE_BLUE = '#006fc0'
export const AUTHORIZED_LINE_BLUE = '#4a7ebb'

export const SAMPLE_COMPANY = {
    company_name: 'SN ENGINEERING WORKS',
    address: 'BLUE SEA MARKET, NAUJOR, GAZIPUR',
    email: 'SNENGINEERINGW@GMAIL.COM',
    phone: '01721393543',
}

// The sheet is written into an about:blank iframe, so every image needs an
// absolute URL. Uploaded files are rebased on the API origin because the
// backend builds their URLs from APP_URL, which can be stale.
export const API_ORIGIN = (() => {
    try {
        return new URL(import.meta.env.VITE_API_BASE_URL || window.location.origin).origin
    } catch {
        return window.location.origin
    }
})()

const absoluteAsset = (value) => new URL(value, window.location.origin).href

export const FALLBACK_LOGO = absoluteAsset(quotationLogo)

export const resolveFileUrl = (value) => {
    if (!value) return ''
    try {
        const url = new URL(value, API_ORIGIN)
        if (url.pathname.startsWith('/storage/')) {
            return `${API_ORIGIN}${url.pathname}${url.search}`
        }
        return url.href
    } catch {
        return value
    }
}

export const escapeHtml = (value) =>
    String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')

export const withBreaks = (value) => escapeHtml(value).replace(/\r?\n/g, '<br>')

export const qtyFormat = (value) =>
    Number(value || 0).toLocaleString('en-US', { maximumFractionDigits: 2 })

// "2026-09-22" -> "22.09.2026"
export const formatDate = (value) => {
    if (!value) return ''
    const [year, month, day] = String(value).slice(0, 10).split('-')
    return `${day}.${month}.${year}`
}

// The "Quotation For" sub-company wins, then the main company from Settings.
export const resolveBranding = (source = {}, company = {}) => {
    const concern = {
        name: source.concern_company_name,
        address: source.concern_company_address,
        email: source.concern_company_email,
        phone: source.concern_company_phone,
        logo: source.concern_company_logo_url,
    }
    const main = {
        name: company.company_name,
        address: company.address,
        email: company.email,
        phone: company.phone,
        logo: company.logo_url,
    }
    const pick = (key) => concern[key] || main[key] || ''

    return {
        name: pick('name'),
        address: pick('address'),
        email: pick('email'),
        phone: pick('phone'),
        logo: resolveFileUrl(pick('logo')),
    }
}

export const buildLetterhead = (branding) => {
    const name = String(branding.name || SAMPLE_COMPANY.company_name).trim()
    const address = branding.address || SAMPLE_COMPANY.address
    const logo = branding.logo || FALLBACK_LOGO

    // Fit longer company names on the same one-line wordmark. The sample uses
    // 28pt for "SN ENGINEERING WORKS"; longer names step down so they never
    // overflow the letterhead.
    const length = name.length
    const wordmarkSize = length <= 20 ? 28 : length <= 24 ? 25 : length <= 28 ? 22 : length <= 34 ? 19 : 16
    const wordmarkTracking = Math.max(0.4, (wordmarkSize / 28) * 1.5)

    return `
        <div class="letterhead">
            <img class="logo" src="${escapeHtml(logo)}" alt="Logo"
                onerror="this.onerror=null;this.src='${escapeHtml(FALLBACK_LOGO)}'">
            <div class="wordmark"
                style="font-size: ${wordmarkSize}pt; letter-spacing: ${wordmarkTracking}pt;">
                ${escapeHtml(name)}
            </div>
            <div class="address">${escapeHtml(address)}</div>
        </div>`
}

export const buildSignatures = (signatureBy = '') => `
    <div class="signs">
        <div class="sign receiver">
            <div class="signer"></div>
            <div class="line"></div>
            <div class="label">Receiver's Signature</div>
        </div>
        <div class="sign authorized">
            <div class="signer">${escapeHtml(signatureBy)}</div>
            <div class="line"></div>
            <div class="label">Authorized Signature</div>
        </div>
    </div>`

export const buildFooter = (email, phone) => `
    <div class="page-footer">
        <div class="blue-bar footer-bar"></div>
        <div class="footer-text">
            <span class="footer-email">EMAIL:${escapeHtml(email)}</span>
            <span class="footer-sep">,</span>
            <span class="footer-phone">CELL PHN NO:${escapeHtml(phone)}</span>
        </div>
    </div>`

// Header, blue rules, footer and signatures shared by both sheets. The top and
// bottom blue bars use the same .blue-bar container so their left edge, width,
// height, border and colour cannot drift apart.
export const sharedSheetStyles = `
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    html, body { margin: 0; padding: 0; }

    /* ---------- Letterhead ---------- */
    .page-header { position: fixed; top: 0; left: 0; right: 0; height: 115pt; background: #fff; }
    .letterhead { position: absolute; left: 50pt; top: 27.33pt; width: 440pt; height: 69.2pt; }
    .letterhead .logo { position: absolute; left: 0; top: 0; width: 80pt; height: 66.67pt; object-fit: contain; }
    .wordmark {
        position: absolute; left: 92.76pt; top: 21pt; width: 347.33pt;
        text-align: center; font-family: 'Times New Roman', Times, serif;
        font-style: italic; font-weight: bold;
        line-height: 1; color: ${BLUE};
        text-transform: uppercase; white-space: nowrap;
    }
    .address {
        position: absolute; left: 0; top: 60.5pt; width: 440pt; text-align: center;
        font-family: 'Times New Roman', Times, serif;
        font-size: 8pt; font-style: italic; font-weight: bold;
        letter-spacing: 1pt; text-transform: uppercase;
    }

    /* Same container for the top rule and the footer bar. */
    .blue-bar {
        position: absolute; left: 24.93pt; width: 558.09pt; height: 7.31pt;
        background: ${BLUE}; border: 0.48pt solid #000;
    }
    .top-rule { top: 107.62pt; }
    .page-footer { position: fixed; left: 0; right: 0; bottom: 0; height: 67.75pt; background: #fff; }
    .footer-bar { top: 0; }
    .footer-text {
        position: absolute; left: 24.93pt; top: 11.83pt; width: 558.09pt;
        display: flex; align-items: center; padding: 0 12pt;
        font-family: 'Microgramma Extended', 'Microgramma Extd', 'MicrogrammaExtd', 'Microgramma',
            'BankGothicBT-Medium', 'BankGothicBT', 'Bank Gothic', 'URW Gothic',
            'Liberation Sans', sans-serif;
        font-size: 14pt; font-weight: 700; letter-spacing: 0.4pt;
        color: ${BLUE}; text-transform: uppercase; white-space: nowrap;
    }
    .footer-text .footer-email { flex: 1 1 0; text-align: left; }
    .footer-text .footer-sep { flex: 0 0 auto; padding: 0 6pt; }
    .footer-text .footer-phone { flex: 1 1 0; text-align: right; }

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
        min-height: 20pt; font-family: Calibri, Carlito, 'Liberation Sans', Arial, sans-serif;
        font-size: 10pt; line-height: 12pt; overflow-wrap: break-word;
    }
    .sign .line { border-top: 0.75pt solid ${BLUE}; }
    .sign.authorized .line { border-top-color: ${AUTHORIZED_LINE_BLUE}; }
    .sign .label {
        padding-top: 2pt;
        font-family: 'Informal Roman', 'URW Chancery L', Z003, 'Brush Script MT',
            'Lucida Handwriting', 'Times New Roman', serif;
        font-size: 11.33pt; font-style: italic; font-weight: bold;
        line-height: 13pt; color: ${SIGNATURE_BLUE}; white-space: nowrap;
    }`

export const waitForImages = (doc, timeout = 4000) =>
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
