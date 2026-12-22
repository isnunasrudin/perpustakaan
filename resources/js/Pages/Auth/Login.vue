<script setup>
import { route } from 'ziggy-js';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Input from '@/Components/ui/Input.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const props = defineProps({
    turnstileEnabled: { type: Boolean, default: false },
    turnstileSiteKey: { type: String, default: null },
});

const page = usePage();
const widget = ref(null);
const widgetLoading = ref(false);
const widgetError = ref('');
let widgetId = null;
let script = null;
let active = true;

const form = useForm({
    username: '',
    password: '',
    remember: false,
    turnstile_token: '',
});

function clearToken() {
    form.turnstile_token = '';
}

function widgetFailed(message = 'Verifikasi keamanan gagal. Silakan coba lagi.') {
    clearToken();
    widgetLoading.value = false;
    widgetError.value = message;
    return true;
}

function renderWidget() {
    if (!active || !widget.value || widgetId !== null) return;
    if (!window.turnstile) {
        widgetFailed('Verifikasi keamanan belum dapat dimuat.');
        return;
    }
    widgetLoading.value = false;
    try {
        widgetId = window.turnstile.render(widget.value, {
            sitekey: props.turnstileSiteKey,
            action: 'login',
            theme: 'light',
            size: widget.value.clientWidth >= 300 ? 'flexible' : 'compact',
            'response-field': false,
            retry: 'never',
            callback: (token) => {
                if (!active) return;
                form.turnstile_token = token;
                widgetError.value = '';
            },
            'error-callback': () => widgetFailed(),
            'expired-callback': () => widgetFailed('Verifikasi kedaluwarsa. Silakan ulangi.'),
            'timeout-callback': () => widgetFailed('Waktu verifikasi habis. Silakan ulangi.'),
            'unsupported-callback': () => widgetFailed('Browser ini tidak mendukung verifikasi keamanan.'),
        });
    } catch {
        widgetFailed();
    }
}

function scriptFailed() {
    script?.remove();
    script = null;
    widgetFailed('Verifikasi keamanan belum dapat dimuat. Periksa koneksi Anda.');
}

function loadWidget() {
    if (!props.turnstileEnabled || !props.turnstileSiteKey) return;
    widgetError.value = '';
    widgetLoading.value = true;
    if (window.turnstile) {
        renderWidget();
        return;
    }
    script = document.querySelector('script[data-sip-turnstile]');
    if (!script) {
        script = document.createElement('script');
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.async = true;
        script.dataset.sipTurnstile = '';
        script.addEventListener('load', renderWidget, { once: true });
        script.addEventListener('error', scriptFailed, { once: true });
        document.head.appendChild(script);
    } else {
        script.addEventListener('load', renderWidget, { once: true });
        script.addEventListener('error', scriptFailed, { once: true });
    }
}

function resetWidget() {
    clearToken();
    widgetError.value = '';
    if (widgetId !== null && window.turnstile) {
        window.turnstile.reset(widgetId);
    } else {
        loadWidget();
    }
}

onMounted(loadWidget);
onBeforeUnmount(() => {
    active = false;
    script?.removeEventListener('load', renderWidget);
    script?.removeEventListener('error', scriptFailed);
    if (script && !window.turnstile) script.remove();
    if (widgetId !== null && window.turnstile) window.turnstile.remove(widgetId);
});

function submit() {
    if (props.turnstileEnabled && !form.turnstile_token) return;
    form.post(route('login.store'), {
        onFinish: () => {
            form.reset('password');
            if (active && props.turnstileEnabled) resetWidget();
        },
    });
}
</script>

<template>
    <AuthLayout title="Masuk" heading="Masuk ke akun Anda"
                description="Gunakan nama pengguna, NIS, atau NIP yang terdaftar di perpustakaan.">
        <Alert v-if="page.props.flash?.status" variant="success" class="mb-5">{{ page.props.flash.status }}</Alert>

        <form class="space-y-4" @submit.prevent="submit">
            <Input v-model="form.username" name="username" label="Nama pengguna / NIS / NIP" :error="form.errors.username"
                   required autofocus autocomplete="username" placeholder="cth. admin atau 0051234567" />

            <Input v-model="form.password" name="password" type="password" label="Kata sandi" :error="form.errors.password"
                   required autocomplete="current-password" placeholder="••••••••" />

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input v-model="form.remember" type="checkbox"
                       class="size-4 rounded border-slate-300 accent-brand-700 focus:ring-2 focus:ring-brand-500/40">
                Ingat saya di perangkat ini
            </label>

            <div v-if="turnstileEnabled" class="space-y-2" aria-live="polite">
                <template v-if="turnstileSiteKey">
                    <div ref="widget" class="w-full min-w-0" />
                    <p v-if="widgetLoading" class="text-xs text-slate-500">Memuat verifikasi keamanan…</p>
                    <div v-if="widgetError" class="space-y-1.5">
                        <p class="text-[13px] text-rose-600">{{ widgetError }}</p>
                        <Button variant="secondary" size="sm" @click="resetWidget">Ulangi verifikasi</Button>
                    </div>
                </template>
                <Alert v-else variant="danger" :dismissible="false">Verifikasi keamanan belum dikonfigurasi. Hubungi petugas perpustakaan.</Alert>
                <p v-if="form.errors.turnstile_token" class="text-[13px] text-rose-600">{{ form.errors.turnstile_token }}</p>
            </div>

            <Button type="submit" size="lg" class="w-full" :disabled="form.processing || (turnstileEnabled && !form.turnstile_token)">Masuk</Button>
        </form>

        <p class="mt-6 border-t border-slate-100 pt-4 text-center text-xs text-slate-500">
            Lupa kata sandi? Hubungi petugas perpustakaan untuk melakukan reset.
        </p>
    </AuthLayout>
</template>
