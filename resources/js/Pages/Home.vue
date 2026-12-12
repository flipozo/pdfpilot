<script setup>
import { computed, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import ToolCard from '@/Components/ToolCard.vue';
import UpgradeDialog from '@/Components/UpgradeDialog.vue';

const props = defineProps({
    tools: { type: Array, default: () => [] },
    categories: { type: Object, default: () => ({}) },
});

const page = usePage();
const userPlan = computed(() => page.props.plan ?? 'guest');
const search = ref('');
const upgradeOpen = ref(false);
const selectedProTool = ref(null);

const filteredTools = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.tools;

    return props.tools.filter((tool) => {
        return tool.name.toLowerCase().includes(q) || tool.description.toLowerCase().includes(q);
    });
});

const groupedTools = computed(() => {
    const groups = [];
    for (const [key, label] of Object.entries(props.categories)) {
        const items = filteredTools.value.filter((tool) => tool.category === key);
        if (items.length > 0) {
            groups.push({ key, label, items });
        }
    }
    return groups;
});

const handleUpgradeRequired = (tool) => {
    selectedProTool.value = tool;
    upgradeOpen.value = true;
};
</script>

<template>
    <Head title="All PDF & Image Tools" />

    <AppLayout>
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">
            <div class="text-center max-w-2xl mx-auto space-y-4">
                <h1 class="text-3xl sm:text-4xl font-bold tracking-tight">
                    Every PDF &amp; Image Tool You Need
                </h1>
                <p class="text-neutral-600">
                    41 tools to merge, split, compress, convert, edit, and secure your files. Files are automatically deleted after processing.
                </p>

                <div class="relative max-w-md mx-auto">
                    <Search class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-400" />
                    <input
                        v-model="search"
                        type="search"
                        aria-label="Search tools"
                        placeholder="Search tools (e.g. merge, compress, OCR)..."
                        class="w-full rounded-xl border border-neutral-300 bg-white pl-10 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                </div>
            </div>

            <div v-if="groupedTools.length === 0" class="text-center py-12 text-neutral-500">
                No tools match "{{ search }}".
            </div>

            <div v-for="group in groupedTools" :key="group.key" class="space-y-4">
                <h2 class="text-lg font-semibold text-neutral-900">
                    {{ group.label }}
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    <ToolCard
                        v-for="tool in group.items"
                        :key="tool.slug"
                        :tool="tool"
                        :user-plan="userPlan"
                        @upgrade-required="handleUpgradeRequired"
                    />
                </div>
            </div>
        </section>

        <UpgradeDialog
            v-model:open="upgradeOpen"
            :title="selectedProTool ? `${selectedProTool.name} is a Pro tool` : 'Upgrade to PDFTools Pro'"
        />
    </AppLayout>
</template>
