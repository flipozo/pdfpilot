import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export function retention(minutes) {
    const hours = minutes % 60 === 0;
    const value = hours ? minutes / 60 : minutes;
    return value + ' ' + (hours ? 'hour' : 'minute') + (value === 1 ? '' : 's');
}

export function usePlanDetails() {
    const page = usePage();
    const brand = computed(() => page.props.siteSettings.appearance.brand_name || 'PDFPilot');
    const plans = computed(() => {
        const { plans, navigationTools } = page.props.siteSettings;
        return Object.fromEntries(Object.entries(plans).map(([key, plan]) => {
            const tools = navigationTools.filter((tool) => tool.enabled && plan.tiers.includes(tool.tier));
            return [key, { ...plan, tools, retention: retention(plan.file_ttl_minutes) }];
        }));
    });
    return { brand, plans };
}
