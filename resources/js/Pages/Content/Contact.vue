<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    contactConfig: { type: Object, required: true },
});

const page = usePage();
const successMessage = computed(() => page.props.flash?.success ?? null);

const form = useForm({
    name: '',
    email: '',
    subject: '',
    message: '',
});

const submit = () => {
    form.post('/contact', {
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head :title="contactConfig.title || 'Contact'" />

    <AppLayout>
        <section class="max-w-xl mx-auto px-4 py-12">
            <form @submit.prevent="submit" class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-4">
                <div>
                    <h1 class="text-2xl font-bold">{{ contactConfig.title || 'Contact Us' }}</h1>
                    <p v-if="contactConfig.subtitle" class="text-sm text-neutral-600 mt-1">{{ contactConfig.subtitle }}</p>
                </div>

                <p v-if="successMessage" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
                    {{ successMessage }}
                </p>

                <div>
                    <label for="name" class="block text-sm font-medium mb-1">Name</label>
                    <input id="name" v-model="form.name" type="text" required class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                    <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium mb-1">Email</label>
                    <input id="email" v-model="form.email" type="email" required class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                    <p v-if="form.errors.email" class="text-xs text-red-600 mt-1">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label for="subject" class="block text-sm font-medium mb-1">Subject</label>
                    <input id="subject" v-model="form.subject" type="text" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                </div>

                <div>
                    <label for="message" class="block text-sm font-medium mb-1">Message</label>
                    <textarea id="message" v-model="form.message" rows="5" required class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                    <p v-if="form.errors.message" class="text-xs text-red-600 mt-1">{{ form.errors.message }}</p>
                </div>

                <button type="submit" :disabled="form.processing" class="w-full rounded-lg bg-blue-600 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                    {{ form.processing ? 'Sending...' : 'Send Message' }}
                </button>
            </form>
        </section>
    </AppLayout>
</template>
