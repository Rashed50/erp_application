const COMPANY_CACHE_KEY = 'company_profile'

export function readCachedCompany() {
    try {
        const raw = localStorage.getItem(COMPANY_CACHE_KEY)
        return raw ? JSON.parse(raw) : null
    } catch {
        return null
    }
}

export function writeCachedCompany(company) {
    try {
        if (company) {
            localStorage.setItem(COMPANY_CACHE_KEY, JSON.stringify(company))
        } else {
            localStorage.removeItem(COMPANY_CACHE_KEY)
        }
    } catch {
        // Storage can be unavailable (private mode/quota); caching is optional.
    }
}
