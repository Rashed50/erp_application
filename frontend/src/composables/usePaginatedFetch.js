import { ref, reactive, watch } from 'vue'
import axios from 'axios'
import { MAX_PER_PAGE, fetchAllPages, fetchPages } from '@/helpers/fetchAllPages'

// The API wraps list payloads as { <entityName>: [...], meta: {...} } — find
// the array without hardcoding the entity name so this stays generic across endpoints.
function unwrapListPayload(payload) {
    if (Array.isArray(payload)) return payload
    if (payload && typeof payload === 'object') {
        const key = Object.keys(payload).find(k => k !== 'meta' && Array.isArray(payload[k]))
        if (key) return payload[key]
    }
    return []
}

export function usePaginatedFetch(url, initialFilters = {}, options = {}) {
    // data
    const items = ref([])
    // The whole `data` object of the last response, for extras such as totals.
    const payload = ref({})
    const loading = ref(false)
    const error = ref(null)

    const {
        perPage = 15,
        page = 1,
    } = options

    // pagination
    const pagination = reactive({
        page,
        perPage,
        total: 0,
        lastPage: 1,
    })

    // filters
    const filters = reactive({
        ...initialFilters,
    })

    // fetch function
    const fetchData = async () => {
        loading.value = true
        error.value = null

        try {
            const showAll = pagination.perPage === 'All'
            const size = showAll ? Infinity : Number(pagination.perPage)

            // The API serves at most MAX_PER_PAGE rows a page, so "All" and the
            // larger page sizes (multiples of it) are put together from API pages.
            if (size > MAX_PER_PAGE) {
                const pagesPerScreen = showAll ? Infinity : Math.ceil(size / MAX_PER_PAGE)
                const firstPage = showAll ? 1 : (pagination.page - 1) * pagesPerScreen + 1
                payload.value = await fetchPages(url, { ...filters }, { firstPage, pageCount: pagesPerScreen })
                const meta = payload.value.meta ?? {}

                items.value = unwrapListPayload(payload.value)
                pagination.total = meta.total ?? items.value.length
                pagination.lastPage = showAll ? 1 : Math.max(1, Math.ceil(pagination.total / size))
                return
            }

            const response = await axios.get(url, {
                params: {
                    page: pagination.page,
                    per_page: pagination.perPage,
                    ...filters,
                },
            })

            payload.value = response.data?.data ?? {}
            const meta = payload.value.meta ?? {}

            items.value = unwrapListPayload(payload.value)
            pagination.total = meta.total ?? items.value.length
            pagination.lastPage = meta.last_page ?? 1
            pagination.page = meta.current_page ?? pagination.page
        } catch (err) {
            error.value = err
        } finally {
            loading.value = false
        }
    }

    // Every row matching the current filters (all pages), e.g. for printing;
    // leaves the table's own page and items untouched.
    const fetchAll = async () => unwrapListPayload(await fetchAllPages(url, { ...filters }))

    // pagination helpers
    const changePage = (page) => {
        pagination.page = page
    }

    const changePerPage = (perPage) => {
        pagination.perPage = perPage
        pagination.page = 1
    }

    const resetFilters = () => {
        Object.keys(filters).forEach(key => {
            filters[key] = ''
        })
        // pagination.page = 1
        fetchData();
    }

    // auto refetch on page/perPage change
    watch(
        () => [pagination.page, pagination.perPage],
        fetchData
    )

    return {
        items,
        payload,
        loading,
        error,

        filters,
        pagination,

        fetchData,
        fetchAll,
        changePage,
        changePerPage,
        resetFilters,
    }
}
