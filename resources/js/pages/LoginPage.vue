<template>
    <div class="min-h-screen bg-slate-950 flex items-center justify-center p-4">
        <div class="w-full max-w-md">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl p-8">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-11 h-11 flex items-center justify-center shrink-0">
                        <img src="/images/rimasa-icon.png?v=2" alt="Rimasa" class="w-full h-full object-contain" />
                    </div>
                    <div>
                        <h1 class="text-xl font-semibold text-white tracking-tight">Rimasa Monitoring</h1>
                        <p class="text-xs text-slate-400">Sistem Internal Crew, Dokumen & Asuransi Armada</p>
                    </div>
                </div>

                <div
                    v-if="reasonMessage"
                    class="mb-4 p-3 rounded-lg bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs"
                >
                    {{ reasonMessage }}
                </div>

                <div
                    v-if="errorMessage"
                    class="mb-4 p-3 rounded-lg bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs"
                >
                    {{ errorMessage }}
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Username atau Email</label>
                        <input
                            v-model="form.username"
                            type="text"
                            required
                            autocomplete="username"
                            placeholder="Masukkan username"
                            class="w-full px-3.5 py-2.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-sm placeholder-slate-500 focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500"
                        />
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-medium text-slate-300">Password</label>
                            <button
                                type="button"
                                @click="showForgotInfo = !showForgotInfo"
                                class="text-[11px] text-sky-400 hover:text-sky-300 cursor-pointer"
                            >
                                Lupa password?
                            </button>
                        </div>
                        <div class="relative">
                            <input
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                                class="w-full pl-3.5 pr-10 py-2.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-sm placeholder-slate-500 focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :title="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-200 cursor-pointer"
                            >
                                <EyeOff v-if="showPassword" class="w-4 h-4" />
                                <Eye v-else class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="showForgotInfo"
                        class="p-3 rounded-lg bg-sky-500/10 border border-sky-500/30 text-sky-200 text-xs leading-relaxed"
                    >
                        Untuk menjaga keamanan akun internal, reset password saat lupa dilakukan oleh <strong>Administrator</strong> melalui menu <em>User & Hak Akses</em>. Jika Anda sudah masuk, Anda dapat mengganti password sendiri lewat tombol <strong>Ganti Password</strong> di sidebar.
                    </div>

                    <button
                        type="submit"
                        :disabled="loading"
                        class="w-full py-2.5 px-4 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-60 text-white font-semibold text-sm transition-colors cursor-pointer"
                    >
                        {{ loading ? 'Memverifikasi sesi...' : 'Masuk ke Sistem' }}
                    </button>
                </form>

                <div class="mt-6 pt-5 border-t border-slate-800">
                    <div class="flex items-center gap-2 text-[11px] text-slate-400 mb-2">
                        <ShieldCheck class="w-3.5 h-3.5 text-emerald-400" />
                        <span>Dilindungi Auth Guard, Rate Limit (5x/15 mnt) & Anti-Dorking</span>
                    </div>
                    <details class="text-[11px] text-slate-400">
                        <summary class="cursor-pointer text-slate-300 hover:text-white">Akun Demo Pengujian (klik untuk lihat)</summary>
                        <div class="mt-2 space-y-1 font-mono bg-slate-950 p-2.5 rounded-lg border border-slate-800">
                            <div>Admin: <span class="text-sky-400">admin</span> / <span class="text-slate-200">password</span></div>
                            <div>Input: <span class="text-sky-400">budi</span> / <span class="text-slate-200">password</span></div>
                            <div>Acc:   <span class="text-sky-400">doni</span> / <span class="text-slate-200">password</span></div>
                        </div>
                    </details>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Anchor, Eye, EyeOff, ShieldCheck } from 'lucide-vue-next';
import { authStore } from '@/stores/auth';

const route = useRoute();
const router = useRouter();

const form = reactive({ username: '', password: '' });
const showPassword = ref(false);
const showForgotInfo = ref(false);
const loading = ref(false);
const errorMessage = ref('');

const reasonMessage = computed(() => {
    const r = route.query.reason;
    if (r === 'expired') return 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.';
    if (r === 'revoked') return 'Sesi Anda telah diputus oleh Administrator. Silakan login kembali.';
    if (r === 'account_disabled') return 'Akun Anda sedang dinonaktifkan.';
    return '';
});

async function submit() {
    errorMessage.value = '';
    loading.value = true;
    try {
        await authStore.login(form.username, form.password);
        const redirect = route.query.redirect;
        // Anti-open redirect: only allow relative internal paths
        if (typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//') && redirect !== '/login') {
            await router.replace(redirect);
        } else {
            await router.replace(authStore.firstAllowedPath());
        }
    } catch (e) {
        errorMessage.value = e.message || 'Username atau password salah.';
    } finally {
        loading.value = false;
    }
}
</script>
