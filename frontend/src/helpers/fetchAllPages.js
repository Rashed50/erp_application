import axios from 'axios'

// The most rows a list endpoint returns in one page (Controller::MAX_PER_PAGE on the API).
export const MAX_PER_PAGE = 200

// How many pages are requested at the same time.
const CONCURRENCY = 4

const listKey = (payload) => Object.keys(payload).find((key) => key !== 'meta' && Array.isArray(payload[key]))

/**
 * Loads `pageCount` consecutive API pages of MAX_PER_PAGE rows starting at
 * `firstPage` (every remaining page by default) and returns the first page's
 * payload with its list holding the rows of all of them, so callers read it
 * exactly as they would one big page. A payload without a list or pagination
 * meta (an unpaginated endpoint) comes back unchanged.
 */
export async function fetchPages(url, params = {}, { firstPage = 1, pageCount = Infinity } = {}) {
    const get = async (page) => {
        const response = await axios.get(url, { params: { ...params, page, per_page: MAX_PER_PAGE } })
        return response.data?.data ?? {}
    }

    const first = await get(firstPage)
    const key = first && typeof first === 'object' && !Array.isArray(first) ? listKey(first) : undefined
    const lastPage = first?.meta?.last_page
    if (!key || !lastPage) return first

    const lastWanted = Math.min(lastPage, firstPage + pageCount - 1)
    const rows = [...first[key]]
    for (let page = firstPage + 1; page <= lastWanted; page += CONCURRENCY) {
        const batch = []
        for (let next = page; next < page + CONCURRENCY && next <= lastWanted; next++) batch.push(get(next))
        for (const payload of await Promise.all(batch)) rows.push(...(payload[key] ?? []))
    }

    return { ...first, [key]: rows }
}

/**
 * Every row of a list endpoint matching `params`, e.g. for printing or a
 * report, in the same payload shape a single page has.
 */
export const fetchAllPages = (url, params = {}) => fetchPages(url, params)
