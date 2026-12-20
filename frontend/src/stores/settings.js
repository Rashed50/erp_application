import axios from "axios";
import { defineStore } from "pinia";
import { setFavicon } from "@/helpers/favicon";
import { readCachedCompany, writeCachedCompany } from "@/helpers/brandingCache";

export const useSettingStore = defineStore('setting', {
    state: () => ({
        static_image_path : '/../contents/image/',
        image_path : '',
        // Company branding from GET /api/settings (name, contact info, logo_url).
        company: {},
        companyLoaded: false,
    }),

    actions: {
        async fetchCompany() {
            // Paint the header/favicon from the last known profile first, then
            // refresh from the API in the background.
            if (!this.companyLoaded) {
                const cached = readCachedCompany()
                if (cached) {
                    this.company = cached
                    setFavicon(cached.logo_url)
                }
            }

            try {
                const { data } = await axios.get('/api/settings')
                if (data.success) {
                    this.company = data.data
                    writeCachedCompany(data.data)
                    setFavicon(data.data.logo_url)
                }
            } catch {
                // Keep the cached company when the refresh fails.
            } finally {
                this.companyLoaded = true
            }
        },

        setCompany(company) {
            this.company = company
            writeCachedCompany(company)
            setFavicon(company?.logo_url)
        },
    }
});
