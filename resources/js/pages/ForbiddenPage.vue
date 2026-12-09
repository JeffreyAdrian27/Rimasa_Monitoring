<template>
    <div class="max-w-lg mx-auto mt-16 bg-white border border-slate-200 rounded-xl p-8 text-center shadow-sm">
        <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-4">
            <ShieldAlert class="w-6 h-6" />
        </div>
        <h2 class="text-lg font-semibold text-slate-900 mb-1">403 — Akses Halaman Ditolak</h2>
        <p class="text-sm text-slate-600 mb-5">
            Akun Anda tidak memiliki izin untuk membuka halaman ini. Hubungi Administrator untuk mengatur hak akses halaman.
        </p>
        <router-link
            :to="authStore.firstAllowedPath()"
            class="inline-flex items-center px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800"
        >
            Kembali ke Halaman Diizinkan
        </router-link>
    </div>
</template>

<script setup>
import { ShieldAlert } from 'lucide-vue-next';
import { authStore } from '@/stores/auth';
</script>
