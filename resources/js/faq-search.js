export function registerFaqSearch(Alpine) {
    Alpine.data('faqSearch', initial => ({
        search: initial.search || '', category: initial.category || '', total: initial.total, loading: false, failed: false, controller: null,
        async load(page = 1) {
            this.controller?.abort();
            const controller = new AbortController(); this.controller = controller;
            this.loading = true; this.failed = false;
            const url = new URL(initial.url, window.location.origin);
            if (this.search.trim()) url.searchParams.set('q', this.search.trim());
            if (this.category) url.searchParams.set('category', this.category);
            if (page > 1) url.searchParams.set('page', String(page));
            try {
                const response = await fetch(url, {headers:{Accept:'application/json'}, signal:controller.signal, cache:'no-store'});
                if (!response.ok) throw new Error('FAQ search unavailable');
                const data = await response.json();
                if (this.controller !== controller) return;
                // Same-origin server-rendered Blade: escaped questions and strictly validated Markdown only.
                this.$refs.results.innerHTML = data.html; this.total = data.total;
                history.replaceState(null, '', url.pathname + url.search);
            } catch (error) { if (error.name !== 'AbortError' && this.controller === controller) this.failed = true; }
            finally { if (this.controller === controller) this.loading = false; }
        },
        paginate(event) {
            const link = event.target.closest('a');
            if (!link || !link.closest('[data-faq-pagination]')) return;
            event.preventDefault(); this.load(Number(new URL(link.href).searchParams.get('page') || 1));
        },
        destroy() { this.controller?.abort(); },
    }));
}
