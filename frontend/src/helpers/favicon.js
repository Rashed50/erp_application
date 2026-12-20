const DEFAULT_FAVICON = '/favicon.ico'

/**
 * Point the browser tab icon at the company logo, or back to the default
 * favicon when the company has no logo. The type/sizes attributes are dropped
 * so PNG, JPG, WEBP and SVG uploads all work.
 */
export function setFavicon(url) {
    if (typeof document === 'undefined') return

    let link = document.querySelector('link[rel="icon"]')
    if (!link) {
        link = document.createElement('link')
        link.rel = 'icon'
        document.head.appendChild(link)
    }

    link.removeAttribute('type')
    link.removeAttribute('sizes')
    link.href = url || DEFAULT_FAVICON
}
