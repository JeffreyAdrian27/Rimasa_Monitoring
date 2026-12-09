<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex gap-2">
                <button @click="tab = 'sessions'" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold cursor-pointer" :class="tab === 'sessions' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600'">
                    Sesi Aktif & Force Logout
                </button>
                <button @click="tab = 'audit'" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold cursor-pointer" :class="tab === 'audit' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600'">
                    Audit Log Keamanan
                </button>
            </div>
            <div v-if="notice" class="text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-lg">
                {{ notice }}
            </div>
        </div>

        <!-- TAB SESSIONS -->
        <div v-if="tab === 'sessions'" class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Pegawai</th>
                            <th class="px-4 py-2.5">IP Address</th>
                            <th class="px-4 py-2.5">Perangkat / Browser</th>
                            <th class="px-4 py-2.5">Aktivitas Terakhir</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="s in sessions" :key="s.id">
                            <td class="px-4 py-2.5">
                                <div class="font-medium text-slate-900">{{ s.user?.name }}</div>
                                <div class="text-xs text-slate-500">{{ s.user?.username }} <span v-if="s.is_current" class="text-sky-600 font-semibold">(Sesi Anda)</span></div>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ s.ip_address }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-500 max-w-xs truncate">{{ s.user_agent }}</td>
                            <td class="px-4 py-2.5 text-xs tabular-nums">{{ s.last_activity_at?.slice(0, 19).replace('T', ' ') }}</td>
                            <td class="px-4 py-2.5">
                                <span
                                    class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                    :class="s.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'"
                                >
                                    {{ s.is_active ? 'Aktif' : 'Diputus / Exp' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5">
                                <button
                                    v-if="s.is_active && !s.is_current && authStore.can('sesi_audit', 'delete')"
                                    @click="revoke(s.id)"
                                    class="px-2.5 py-1 rounded bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold cursor-pointer"
                                >
                                    Force Logout
                                </button>
                                <span v-else class="text-xs text-slate-400">-</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB AUDIT -->
        <div v-if="tab === 'audit'" class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Waktu</th>
                            <th class="px-4 py-2.5">User</th>
                            <th class="px-4 py-2.5">Modul</th>
                            <th class="px-4 py-2.5">Aksi</th>
                            <th class="px-4 py-2.5">IP</th>
                            <th class="px-4 py-2.5">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="l in logs" :key="l.id">
                            <td class="px-4 py-2.5 text-xs tabular-nums text-slate-500">{{ l.created_at?.slice(0, 19).replace('T', ' ') }}</td>
                            <td class="px-4 py-2.5 font-medium text-xs">{{ l.user?.username || 'system' }}</td>
                            <td class="px-4 py-2.5 text-xs uppercase text-slate-500">{{ l.module }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs font-semibold text-slate-800">{{ l.action }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-500">{{ l.ip_address }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-600 max-w-sm truncate">{{ JSON.stringify(l.new_values || {}) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { apiRequest } from '@/services/api';
import { authStore } from '@/stores/auth';

const tab = ref('sessions');
const sessions = ref([]);
const logs = ref([]);
const notice = ref('');

async function load() {
    const [sRes, lRes] = await Promise.all([
        apiRequest('/api/security/sessions'),
        apiRequest('/api/security/audit-logs'),
    ]);
    sessions.value = sRes.sessions;
    logs.value = lRes.logs;
}

async function revoke(id) {
    const res = await apiRequest(`/api/security/sessions/${id}/revoke`, { method: 'POST' });
    notice.value = res.message;
    await load();
}

onMounted(load);
</script>
