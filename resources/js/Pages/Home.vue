<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, CheckCircle2, FileCheck2, Lock, Search, ShieldCheck, Sparkles, Zap } from '@lucide/vue';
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
const activeCategory = ref('all');
const upgradeOpen = ref(false);
const selectedProTool = ref(null);

const filteredTools = computed(() => {
    const q = search.value.trim().toLowerCase();

    return props.tools.filter((tool) => {
        const matchesCat = activeCategory.value === 'all' || tool.category === activeCategory.value;
        if (!matchesCat) return false;
        if (!q) return true;
        return tool.name.toLowerCase().includes(q) || tool.description.toLowerCase().includes(q);
    });
});

const handleUpgradeRequired = (tool) => {
    selectedProTool.value = tool;
    upgradeOpen.value = true;
};

const faqs = [
    {
        q: 'How long are uploaded files kept on PDFPilot?',
        a: 'Guest and free-account files are automatically deleted 60 minutes after processing. Pro accounts retain output files for 24 hours.',
    },
    {
        q: 'Are PDF passwords stored in the database?',
        a: 'No. Passwords entered for Protect PDF or Unlock PDF are passed ephemerally to the processor and never written to the database.',
    },
    {
        q: 'Do I need an account to merge, split, or compress PDFs?',
        a: 'No. All 25 free-tier tools work immediately without signing up, up to 5 jobs per day and 10 MB per file.',
    },
];
</script>

<template>
    <Head title="PDFPilot — Online PDF Tools for PDF Lovers" />

    <AppLayout>
        <!-- Hero & Flagship Tool Grid -->
        <section class="bg-[#f5f5fa] border-b border-[#e6e6ee]">
            <div class="max-w-[1320px] mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-14 space-y-8">
                <div class="text-center max-w-3xl mx-auto space-y-3">
                    <h1 class="text-[28px] sm:text-[42px] font-bold tracking-[-0.02em] text-[#33333b] leading-[1.16]">
                        Every tool you need to work with PDFs in one place
                    </h1>
                    <p class="text-[15px] sm:text-[18px] text-[#47474f] leading-[1.6] font-normal">
                        Every tool you need to use PDFs, at your fingertips. All are 100% easy to use! Merge, split, compress, convert, rotate, unlock and watermark PDFs with just a few clicks.
                    </p>
                </div>

                <!-- Category Tabs & Search -->
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center justify-center lg:justify-start gap-2">
                        <button
                            type="button"
                            @click="activeCategory = 'all'"
                            :class="activeCategory === 'all' ? 'bg-[#33333b] text-white border-[#33333b] shadow-xs' : 'bg-white text-[#47474f] border-[#e6e6ee] hover:border-[#33333b] hover:text-[#33333b]'"
                            class="rounded-full border px-4 py-1.5 text-[13px] font-medium transition-colors min-h-[36px]"
                        >
                            All ({{ tools.length }})
                        </button>
                        <button
                            v-for="(label, key) in categories"
                            :key="key"
                            type="button"
                            @click="activeCategory = key"
                            :class="activeCategory === key ? 'bg-[#33333b] text-white border-[#33333b] shadow-xs' : 'bg-white text-[#47474f] border-[#e6e6ee] hover:border-[#33333b] hover:text-[#33333b]'"
                            class="rounded-full border px-4 py-1.5 text-[13px] font-medium transition-colors min-h-[36px]"
                        >
                            {{ label }}
                        </button>
                    </div>

                    <div class="relative w-full lg:w-72 shrink-0">
                        <Search class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-[#707078]" />
                        <input
                            v-model="search"
                            type="search"
                            aria-label="Search tools"
                            placeholder="Search PDF tools..."
                            class="w-full rounded-full border border-[#dcdce4] bg-white pl-10 pr-4 py-2 text-[13px] text-[#33333b] placeholder:text-[#707078] focus:outline-none focus:ring-2 focus:ring-[#e5322d]"
                        />
                    </div>
                </div>

                <!-- Dense Color-Coded Tool Wall -->
                <div v-if="filteredTools.length === 0" class="rounded-lg border border-[#e6e6ee] bg-white p-12 text-center text-sm text-[#707078]">
                    No tools match "{{ search }}".
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3.5">
                    <ToolCard
                        v-for="tool in filteredTools"
                        :key="tool.slug"
                        :tool="tool"
                        :user-plan="userPlan"
                        @upgrade-required="handleUpgradeRequired"
                    />
                </div>
            </div>
        </section>

        <!-- Work Your Way -->
        <section class="bg-white border-b border-[#e6e6ee]">
            <div class="max-w-[1320px] mx-auto px-4 sm:px-6 lg:px-8 py-16 space-y-10">
                <div class="text-center max-w-2xl mx-auto space-y-2">
                    <h2 class="text-[26px] sm:text-[34px] font-bold tracking-[-0.02em] text-[#33333b]">Work your way</h2>
                    <p class="text-[15px] sm:text-base text-[#707078]">
                        Built for quick single-file fixes and high-volume document workflows alike.
                    </p>
                </div>

                <div class="grid md:grid-cols-3 gap-6">
                    <div class="rounded-lg border border-[#e6e6ee] bg-[#f5f5fa]/60 p-6 space-y-3">
                        <div class="w-10 h-10 rounded-lg bg-[#e5322d] text-white inline-flex items-center justify-center">
                            <Zap class="w-5 h-5" />
                        </div>
                        <h3 class="text-[17px] font-semibold text-[#33333b]">Instant Browser Processing</h3>
                        <p class="text-[13px] text-[#707078] leading-relaxed">
                            Upload, reorder pages, and download results in seconds without installing heavy desktop suites.
                        </p>
                    </div>

                    <div class="rounded-lg border border-[#e6e6ee] bg-[#f5f5fa]/60 p-6 space-y-3">
                        <div class="w-10 h-10 rounded-lg bg-[#2563eb] text-white inline-flex items-center justify-center">
                            <Sparkles class="w-5 h-5" />
                        </div>
                        <h3 class="text-[17px] font-semibold text-[#33333b]">Office &amp; OCR Conversions</h3>
                        <p class="text-[13px] text-[#707078] leading-relaxed">
                            Convert PDFs to editable Word, Excel, PowerPoint, and searchable OCR documents with clean formatting.
                        </p>
                    </div>

                    <div class="rounded-lg border border-[#e6e6ee] bg-[#f5f5fa]/60 p-6 space-y-3">
                        <div class="w-10 h-10 rounded-lg bg-[#16a34a] text-white inline-flex items-center justify-center">
                            <FileCheck2 class="w-5 h-5" />
                        </div>
                        <h3 class="text-[17px] font-semibold text-[#33333b]">Batch &amp; Image Utilities</h3>
                        <p class="text-[13px] text-[#707078] leading-relaxed">
                            Merge multiple PDFs, convert JPG/PNG/WebP galleries to PDF, or resize and watermark images in one place.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Security & Trust -->
        <section class="bg-[#f5f5fa]">
            <div class="max-w-[1320px] mx-auto px-4 sm:px-6 lg:px-8 py-16 space-y-10">
                <div class="text-center max-w-2xl mx-auto space-y-2">
                    <h2 class="text-[26px] sm:text-[34px] font-bold tracking-[-0.02em] text-[#33333b]">
                        Document security you can trust
                    </h2>
                    <p class="text-[15px] sm:text-base text-[#707078]">
                        Your files stay private and are automatically removed once your job expires.
                    </p>
                </div>

                <div class="grid md:grid-cols-3 gap-6">
                    <div class="rounded-lg border border-[#e6e6ee] bg-white p-6 flex items-start gap-4">
                        <ShieldCheck class="w-6 h-6 text-[#16a34a] shrink-0 mt-0.5" />
                        <div>
                            <h3 class="font-semibold text-[15px] text-[#33333b]">60-Minute Auto-Deletion</h3>
                            <p class="text-[13px] text-[#707078] mt-1 leading-relaxed">
                                All uploaded inputs and processed outputs are purged automatically after expiration.
                            </p>
                        </div>
                    </div>
                    <div class="rounded-lg border border-[#e6e6ee] bg-white p-6 flex items-start gap-4">
                        <Lock class="w-6 h-6 text-[#2563eb] shrink-0 mt-0.5" />
                        <div>
                            <h3 class="font-semibold text-[15px] text-[#33333b]">Ephemeral Passwords</h3>
                            <p class="text-[13px] text-[#707078] mt-1 leading-relaxed">
                                Encryption and unlock passwords are never persisted to the database or logs.
                            </p>
                        </div>
                    </div>
                    <div class="rounded-lg border border-[#e6e6ee] bg-white p-6 flex items-start gap-4">
                        <CheckCircle2 class="w-6 h-6 text-[#e5322d] shrink-0 mt-0.5" />
                        <div>
                            <h3 class="font-semibold text-[15px] text-[#33333b]">Signed Download URLs</h3>
                            <p class="text-[13px] text-[#707078] mt-1 leading-relaxed">
                                Every processed file is served through a time-limited, cryptographically signed link.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Premium Banner + FAQ -->
        <section class="bg-[#f5f5fa] pb-16">
            <div class="max-w-[1320px] mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
                <div class="rounded-lg bg-[#33333b] text-white p-8 sm:p-12 flex flex-col lg:flex-row lg:items-center justify-between gap-8">
                    <div class="space-y-3 max-w-xl">
                        <span class="inline-block rounded-full bg-[#e5322d] px-3 py-1 text-xs font-bold uppercase tracking-wider">
                            PDFPilot Pro
                        </span>
                        <h2 class="text-[26px] sm:text-[32px] font-bold tracking-[-0.02em]">
                            Get more done with PDFPilot Pro
                        </h2>
                        <p class="text-[15px] text-[#d6d6de] leading-relaxed">
                            Unlock all {{ tools.length || 41 }} tools, 100 MB file uploads, 300 jobs/day, 24-hour file retention, and an ad-free workspace.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <Link
                            href="/pricing"
                            class="pp-btn inline-flex items-center gap-2 rounded-lg bg-[#e5322d] px-6 py-3.5 text-sm font-semibold text-white hover:bg-[#c8231e]"
                        >
                            <span>Get Pro</span>
                            <ArrowRight class="w-4 h-4" />
                        </Link>
                    </div>
                </div>

                <div class="max-w-3xl mx-auto space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-bold tracking-tight text-[#33333b]">Frequently Asked Questions</h2>
                        <Link href="/faq" class="text-[13px] font-semibold text-[#e5322d] hover:underline">View all FAQs &rarr;</Link>
                    </div>
                    <div class="divide-y divide-[#e6e6ee] rounded-lg border border-[#e6e6ee] bg-white">
                        <details v-for="item in faqs" :key="item.q" class="p-5 group">
                            <summary class="font-semibold text-[15px] text-[#33333b] cursor-pointer list-none flex items-center justify-between gap-4">
                                <span>{{ item.q }}</span>
                                <span class="text-[#707078] text-lg leading-none group-open:rotate-45 transition-transform">+</span>
                            </summary>
                            <p class="mt-2.5 text-[13px] text-[#707078] leading-relaxed">
                                {{ item.a }}
                            </p>
                        </details>
                    </div>
                </div>
            </div>
        </section>

        <UpgradeDialog
            v-model:open="upgradeOpen"
            :title="selectedProTool ? `${selectedProTool.name} is a Pro tool` : 'Upgrade to PDFPilot Pro'"
        />
    </AppLayout>
</template>
