import { ref } from 'vue';

export function useMapboxSearch(getToken, getLanguage = () => 'en') {
    const query = ref('');
    const results = ref([]);
    const isSearching = ref(false);
    const searchError = ref('');

    let debounceTimer = null;
    let abortController = null;

    function clearSearch() {
        query.value = '';
        results.value = [];
        searchError.value = '';
        isSearching.value = false;
        if (debounceTimer) clearTimeout(debounceTimer);
        if (abortController) abortController.abort();
    }

    function onQueryInput(value) {
        query.value = value;
        searchError.value = '';

        if (debounceTimer) clearTimeout(debounceTimer);

        const trimmed = value.trim();
        if (trimmed.length < 2) {
            results.value = [];
            isSearching.value = false;
            return;
        }

        debounceTimer = setTimeout(() => {
            executeSearch(trimmed);
        }, 300);
    }

    async function executeSearch(term) {
        const token = typeof getToken === 'function' ? getToken() : getToken;
        if (!token) {
            searchError.value = 'Mapbox API key not configured.';
            return;
        }

        if (abortController) abortController.abort();
        abortController = new AbortController();
        isSearching.value = true;

        try {
            const lang = typeof getLanguage === 'function' ? getLanguage() : getLanguage;
            const params = new URLSearchParams({
                q: term,
                access_token: token,
                language: lang || 'en',
                limit: '6',
            });

            const response = await fetch(`https://api.mapbox.com/search/geocode/v6/forward?${params.toString()}`, {
                signal: abortController.signal,
            });

            if (!response.ok) {
                throw new Error(`Erro na busca Mapbox (${response.status})`);
            }

            const data = await response.json();
            results.value = (data.features || []).map((feature) => ({
                id: feature.id,
                name: feature.properties?.name || feature.properties?.full_address || 'Local',
                subtitle: feature.properties?.place_formatted || feature.properties?.full_address || '',
                coordinates: feature.geometry?.coordinates || null,
                bbox: feature.properties?.bbox || null,
            }));
        } catch (error) {
            if (error.name === 'AbortError') return;
            searchError.value = error.message || 'Falha ao pesquisar local.';
            results.value = [];
        } finally {
            isSearching.value = false;
        }
    }

    return {
        query,
        results,
        isSearching,
        searchError,
        onQueryInput,
        executeSearch,
        clearSearch,
    };
}
