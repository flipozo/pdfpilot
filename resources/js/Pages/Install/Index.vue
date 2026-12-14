<script setup>
import { reactive, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { CheckCircle2, Database, FileText, Loader2, Server, ShieldCheck, XCircle } from '@lucide/vue';

const props = defineProps({
    requirements: { type: Object, required: true },
    defaults: { type: Object, required: true },
});

const step = ref(1);
const testingDb = ref(false);
const dbTestResult = ref(null);
const installing = ref(false);
const installError = ref(null);

const form = reactive({
    app_name: props.defaults.app_name || 'PDFPilot',
    app_url: props.defaults.app_url || window.location.origin,
    hosting_mode: props.defaults.hosting_mode || 'shared',
    db_connection: props.defaults.db_connection || 'mysql',
    db_host: props.defaults.db_host || '127.0.0.1',
    db_port: props.defaults.db_port || '3306',
    db_database: props.defaults.db_database || 'pdfpilot',
    db_username: props.defaults.db_username || 'root',
    db_password: props.defaults.db_password || '',
    admin_name: props.defaults.admin_name || 'Admin',
    admin_email: props.defaults.admin_email || '',
    admin_password: props.defaults.admin_password || '',
});

const getXsrfToken = () => {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
};

const postJson = async (url, payload) => {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': getXsrfToken(),
        },
        body: JSON.stringify(payload),
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
        throw new Error(firstError || data.message || `Request failed (${response.status}).`);
    }

    return data;
};

const testDatabase = async () => {
    testingDb.value = true;
    dbTestResult.value = null;

    try {
        const res = await postJson('/install/test-db', {
            db_connection: form.db_connection,
            db_host: form.db_host,
            db_port: form.db_port,
            db_database: form.db_database,
            db_username: form.db_username,
            db_password: form.db_password,
        });
        dbTestResult.value = { ok: true, message: res.message };
    } catch (err) {
        dbTestResult.value = { ok: false, message: err.message };
    } finally {
        testingDb.value = false;
    }
};

const runInstall = async () => {
    installing.value = true;
    installError.value = null;

    try {
        await postJson('/install', { ...form });
        step.value = 4;
    } catch (err) {
        installError.value = err.message;
    } finally {
        installing.value = false;
    }
};
</script>

<template>
    <Head :title="'Install ' + form.app_name" />

    <div class="min-h-screen bg-neutral-50 text-neutral-900 py-10 px-4">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <FileText class="w-6 h-6 text-blue-600" />
                    <span class="text-xl font-bold tracking-tight">{{ form.app_name }} Installer</span>
                </div>
                <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                    Step {{ step }} of 4
                </span>
            </div>

            <!-- Stepper -->
            <div class="grid grid-cols-4 gap-2 text-xs font-medium">
                <div :class="step >= 1 ? 'bg-blue-600 text-white' : 'bg-white text-neutral-500 border border-neutral-200'" class="rounded-lg px-3 py-2 text-center">
                    1. Requirements
                </div>
                <div :class="step >= 2 ? 'bg-blue-600 text-white' : 'bg-white text-neutral-500 border border-neutral-200'" class="rounded-lg px-3 py-2 text-center">
                    2. Database
                </div>
                <div :class="step >= 3 ? 'bg-blue-600 text-white' : 'bg-white text-neutral-500 border border-neutral-200'" class="rounded-lg px-3 py-2 text-center">
                    3. Admin
                </div>
                <div :class="step >= 4 ? 'bg-emerald-600 text-white' : 'bg-white text-neutral-500 border border-neutral-200'" class="rounded-lg px-3 py-2 text-center">
                    4. Ready
                </div>
            </div>

            <!-- Step 1: Requirements -->
            <div v-if="step === 1" class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-5">
                <div class="flex items-center gap-2">
                    <Server class="w-5 h-5 text-blue-600" />
                    <h1 class="text-lg font-semibold">Server Requirements</h1>
                </div>

                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between py-2 border-b border-neutral-100">
                        <span>PHP Version (8.3+ required, found {{ requirements.php_version }})</span>
                        <CheckCircle2 v-if="requirements.php_ok" class="w-4 h-4 text-emerald-600" />
                        <XCircle v-else class="w-4 h-4 text-red-600" />
                    </div>

                    <div>
                        <p class="font-medium mb-2">PHP Extensions</p>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            <div
                                v-for="(ok, ext) in requirements.extensions"
                                :key="ext"
                                class="flex items-center justify-between rounded-lg border border-neutral-200 px-2.5 py-1.5 text-xs"
                            >
                                <span>{{ ext }}</span>
                                <CheckCircle2 v-if="ok" class="w-3.5 h-3.5 text-emerald-600" />
                                <XCircle v-else class="w-3.5 h-3.5 text-neutral-300" />
                            </div>
                        </div>
                    </div>

                    <div>
                        <p class="font-medium mb-2">Writable Directories</p>
                        <div class="grid grid-cols-2 gap-2">
                            <div
                                v-for="(ok, dir) in requirements.permissions"
                                :key="dir"
                                class="flex items-center justify-between rounded-lg border border-neutral-200 px-2.5 py-1.5 text-xs"
                            >
                                <span>{{ dir }}</span>
                                <CheckCircle2 v-if="ok" class="w-3.5 h-3.5 text-emerald-600" />
                                <XCircle v-else class="w-3.5 h-3.5 text-red-600" />
                            </div>
                        </div>
                    </div>

                    <div>
                        <p class="font-medium mb-1">Optional System Binaries (VPS)</p>
                        <p class="text-xs text-neutral-500 mb-2">
                            Pure-PHP fallbacks work on shared hosting even when these are absent.
                        </p>
                        <div class="grid grid-cols-3 gap-2">
                            <div
                                v-for="(ok, bin) in requirements.binaries"
                                :key="bin"
                                class="flex items-center justify-between rounded-lg border border-neutral-200 px-2.5 py-1.5 text-xs"
                            >
                                <span>{{ bin }}</span>
                                <span :class="ok ? 'text-emerald-600 font-medium' : 'text-neutral-400'">
                                    {{ ok ? 'Found' : 'Fallback' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="button"
                        :disabled="!requirements.all_passed"
                        @click="step = 2"
                        class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        Continue
                    </button>
                </div>
            </div>

            <!-- Step 2: App & Database -->
            <div v-if="step === 2" class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-4">
                <div class="flex items-center gap-2">
                    <Database class="w-5 h-5 text-blue-600" />
                    <h1 class="text-lg font-semibold">Application &amp; Database</h1>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">App Name</label>
                        <input v-model="form.app_name" type="text" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">App URL</label>
                        <input v-model="form.app_url" type="url" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Hosting Environment</label>
                        <select v-model="form.hosting_mode" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm">
                            <option value="shared">Shared Hosting (Pure-PHP fallbacks)</option>
                            <option value="vps">VPS / Dedicated Server</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Database Driver</label>
                        <select v-model="form.db_connection" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm">
                            <option value="mysql">MySQL / MariaDB</option>
                            <option value="sqlite">SQLite</option>
                        </select>
                    </div>
                </div>

                <div v-if="form.db_connection === 'mysql'" class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">DB Host</label>
                        <input v-model="form.db_host" type="text" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">DB Port</label>
                        <input v-model="form.db_port" type="text" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Database Name</label>
                        <input v-model="form.db_database" type="text" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Database Username</label>
                        <input v-model="form.db_username" type="text" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium mb-1">Database Password</label>
                        <input v-model="form.db_password" type="password" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                    </div>
                </div>

                <div v-else>
                    <label class="block text-sm font-medium mb-1">SQLite File Path (relative to database/)</label>
                    <input v-model="form.db_database" type="text" placeholder="database.sqlite" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                </div>

                <div v-if="dbTestResult" :class="dbTestResult.ok ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200'" class="rounded-lg border px-3 py-2 text-sm">
                    {{ dbTestResult.message }}
                </div>

                <div class="flex items-center justify-between pt-2">
                    <button type="button" @click="step = 1" class="text-sm text-neutral-600 hover:underline">
                        Back
                    </button>
                    <div class="flex items-center gap-2.5">
                        <button
                            type="button"
                            :disabled="testingDb"
                            @click="testDatabase"
                            class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium hover:bg-neutral-50 disabled:opacity-60 inline-flex items-center gap-1.5"
                        >
                            <Loader2 v-if="testingDb" class="w-4 h-4 animate-spin" />
                            <span>Test Connection</span>
                        </button>
                        <button
                            type="button"
                            @click="step = 3"
                            class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                        >
                            Continue
                        </button>
                    </div>
                </div>
            </div>

            <!-- Step 3: Admin Account -->
            <div v-if="step === 3" class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-4">
                <div class="flex items-center gap-2">
                    <ShieldCheck class="w-5 h-5 text-blue-600" />
                    <h1 class="text-lg font-semibold">Admin Account</h1>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Admin Name</label>
                    <input v-model="form.admin_name" type="text" required class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Admin Email</label>
                    <input v-model="form.admin_email" type="email" required placeholder="admin@yourdomain.com" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Admin Password (min 8 characters)</label>
                    <input v-model="form.admin_password" type="password" required minlength="8" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm" />
                </div>

                <div v-if="installError" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ installError }}
                </div>

                <div class="flex items-center justify-between pt-2">
                    <button type="button" :disabled="installing" @click="step = 2" class="text-sm text-neutral-600 hover:underline">
                        Back
                    </button>
                    <button
                        type="button"
                        :disabled="installing || !form.admin_email || form.admin_password.length < 8"
                        @click="runInstall"
                        class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50 inline-flex items-center gap-2"
                    >
                        <Loader2 v-if="installing" class="w-4 h-4 animate-spin" />
                        <span>{{ installing ? 'Installing...' : 'Install ' + form.app_name }}</span>
                    </button>
                </div>
            </div>

            <!-- Step 4: Complete -->
            <div v-if="step === 4" class="rounded-2xl border border-emerald-200 bg-white p-8 text-center space-y-4">
                <CheckCircle2 class="w-12 h-12 text-emerald-600 mx-auto" />
                <h1 class="text-2xl font-bold">{{ form.app_name }} is installed!</h1>
                <p class="text-sm text-neutral-600">
                    Your environment, database migrations, and admin account are ready. The installer is now locked.
                </p>
                <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                    <a href="/" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                        Open App
                    </a>
                    <a href="/login" class="rounded-lg border border-neutral-300 px-5 py-2.5 text-sm font-medium hover:bg-neutral-50">
                        Log in
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>
