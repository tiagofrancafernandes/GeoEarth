import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { messages } from '../i18n/messages';

function resolvePath(obj, path) {
    return path.split('.').reduce((acc, part) => (acc && acc[part] !== undefined ? acc[part] : undefined), obj);
}

export function useI18n() {
    const page = usePage();
    const locale = computed(() => page.props.locale || 'en');

    function t(key, params = {}) {
        const currentDict = messages[locale.value] || messages.en;
        let template = resolvePath(currentDict, key) ?? resolvePath(messages.en, key) ?? key;

        for (const [paramKey, paramValue] of Object.entries(params)) {
            template = template.replaceAll(`{${paramKey}}`, String(paramValue));
        }

        return template;
    }

    function switchLocale(nextLocale) {
        if (!nextLocale || nextLocale === locale.value) {
            return;
        }

        router.post(
            '/locale',
            { locale: nextLocale },
            {
                preserveScroll: true,
                preserveState: true,
            }
        );
    }

    return {
        locale,
        t,
        switchLocale,
    };
}
