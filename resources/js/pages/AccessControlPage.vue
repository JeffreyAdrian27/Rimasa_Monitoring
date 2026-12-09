<template>
    <div class="space-y-6">
        <div v-if="notice" class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium">
            {{ notice }}
        </div>

        <!-- Tambah User -->
        <form
            v-if="authStore.can('hak_akses', 'create')"
            @submit.prevent="createUser"
            class="bg-white border border-slate-200 rounded-xl p-4 grid sm:grid-cols-2 lg:grid-cols-6 gap-3"
        >
            <input v-model="newUser.name" required placeholder="Nama" class="px-3 py-2 rounded-lg border border-slate-300 text-sm" />
            <input v-model="newUser.username" required placeholder="Username" class="px-3 py-2 rounded-lg border border-slate-300 text-sm" />
            <input v-model="newUser.email" type="email" required placeholder="Email" class="px-3 py-2 rounded-lg border border-slate-300 text-sm" />
            <div class="relative">
                <input
                    v-model="newUser.password"
                    :type="showNewUserPw ? 'text' : 'password'"
                    required
                    minlength="8"
                    placeholder="Password (min 8)"
                    class="w-full pl-3 pr-9 py-2 rounded-lg border border-slate-300 text-sm"
                />
                <button
                    type="button"
                    @click="showNewUserPw = !showNewUserPw"
                    class="absolute inset-y-0 right-0 px-2.5 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer"
                >
                    <EyeOff v-if="showNewUserPw" class="w-4 h-4" />
                    <Eye v-else class="w-4 h-4" />
                </button>
            </div>
            <select v-model="newUser.role_type" class="px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="pegawai">Pegawai</option>
                <option value="admin">Admin</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer">
                + Tambah User
            </button>
        </form>

        <div class="grid lg:grid-cols-3 gap-6">
            <!-- Daftar Pegawai -->
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 font-semibold text-sm text-slate-900">
                    Daftar Akun Pegawai
                </div>
                <div class="divide-y divide-slate-100">
                    <div
                        v-for="u in users"
                        :key="u.id"
                        @click="selectUser(u)"
                        class="p-3.5 cursor-pointer flex items-center justify-between gap-2 transition-colors"
                        :class="selectedUser?.id === u.id ? 'bg-sky-50 border-l-4 border-sky-600' : 'hover:bg-slate-50'"
                    >
                        <div class="min-w-0">
                            <div class="font-medium text-sm text-slate-900 truncate">{{ u.name }}</div>
                            <div class="text-xs text-slate-500">{{ u.username }} · <span class="uppercase font-semibold">{{ u.role_type === 'admin' ? 'Admin' : 'Pegawai' }}</span></div>
                        </div>
                        <button
                            v-if="u.role_type !== 'admin'"
                            @click.stop="toggleActive(u)"
                            class="px-2 py-1 rounded text-[11px] font-semibold cursor-pointer"
                            :class="u.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                        >
                            {{ u.is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Matriks Hak Akses Halaman -->
            <div class="lg:col-span-2 bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">
                            Matriks Hak Akses Halaman — {{ selectedUser?.name || 'Pilih Pegawai' }}
                        </h3>
                        <p class="text-[11px] text-slate-500">
                            Pengecekan dilakukan di sisi server (URL langsung tanpa izin otomatis ditolak 403).
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            v-if="selectedUser && authStore.can('hak_akses', 'edit')"
                            @click="openResetPwModal(selectedUser)"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer"
                        >
                            <KeyRound class="w-3.5 h-3.5 text-amber-600" />
                            Reset Password
                        </button>
                        <button
                            v-if="selectedUser && selectedUser.role_type !== 'admin'"
                            @click="savePermissions"
                            class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer"
                        >
                            Simpan Hak Akses
                        </button>
                    </div>
                </div>

                <div v-if="selectedUser?.role_type === 'admin'" class="p-6 text-xs text-slate-600">
                    Akun dengan peran <strong>Admin</strong> otomatis memiliki akses penuh ke seluruh halaman dan tindakan.
                </div>

                <div v-else-if="selectedUser" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">Halaman</th>
                                <th class="px-3 py-2.5 text-center">Lihat</th>
                                <th class="px-3 py-2.5 text-center">Tambah</th>
                                <th class="px-3 py-2.5 text-center">Ubah</th>
                                <th class="px-3 py-2.5 text-center">Hapus</th>
                                <th class="px-3 py-2.5 text-center">Approve</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="row in editablePerms" :key="row.page_id">
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-slate-900">{{ row.name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ row.route_path }}</div>
                                </td>
                                <td class="px-3 py-2.5 text-center"><input v-model="row.can_view" type="checkbox" class="rounded" /></td>
                                <td class="px-3 py-2.5 text-center"><input v-model="row.can_create" type="checkbox" class="rounded" /></td>
                                <td class="px-3 py-2.5 text-center"><input v-model="row.can_edit" type="checkbox" class="rounded" /></td>
                                <td class="px-3 py-2.5 text-center"><input v-model="row.can_delete" type="checkbox" class="rounded" /></td>
                                <td class="px-3 py-2.5 text-center">
                                    <input
                                        v-model="row.can_approve"
                                        type="checkbox"
                                        class="rounded"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <!-- Modal Reset Password User (Admin) -->
        <div v-if="resetPwUser" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-bold text-slate-900">Reset Password User</h3>
                    <p class="text-xs text-slate-500">{{ resetPwUser.name }} ({{ resetPwUser.username }})</p>
                </div>

                <div v-if="resetPwError" class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                    {{ resetPwError }}
                </div>

                <form @submit.prevent="submitResetPassword" class="space-y-3">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Password Baru (min. 8 karakter)</label>
                        <div class="relative">
                            <input
                                v-model="resetPwValue"
                                :type="showResetPw ? 'text' : 'password'"
                                required
                                minlength="8"
                                placeholder="Masukkan password baru"
                                class="w-full pl-3 pr-9 py-2 rounded-lg border border-slate-300 text-sm"
                            />
                            <button
                                type="button"
                                @click="showResetPw = !showResetPw"
                                class="absolute inset-y-0 right-0 px-2.5 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer"
                            >
                                <EyeOff v-if="showResetPw" class="w-4 h-4" />
                                <Eye v-else class="w-4 h-4" />
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1">Semua sesi login aktif user ini akan otomatis diputus setelah reset.</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="resetPwUser = null"
                            class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-500 text-white text-xs font-semibold cursor-pointer"
                        >
                            Reset Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { Eye, EyeOff, KeyRound } from 'lucide-vue-next';
import { apiRequest } from '@/services/api';
import { authStore } from '@/stores/auth';

const users = ref([]);
const pages = ref([]);
const selectedUser = ref(null);
const editablePerms = ref([]);
const notice = ref('');
const showNewUserPw = ref(false);
const resetPwUser = ref(null);
const resetPwValue = ref('');
const showResetPw = ref(false);
const resetPwError = ref('');

const newUser = reactive({ name: '', username: '', email: '', password: '', role_type: 'pegawai' });

async function load() {
    const res = await apiRequest('/api/security/users');
    users.value = res.users;
    pages.value = res.pages;
    if (!selectedUser.value && users.value.length > 1) {
        selectUser(users.value[1]);
    } else if (selectedUser.value) {
        const refreshed = users.value.find((u) => u.id === selectedUser.value.id);
        if (refreshed) selectUser(refreshed);
    }
}

function selectUser(u) {
    selectedUser.value = u;
    editablePerms.value = pages.value.map((p) => {
        const existing = u.permissions?.[p.key] || {};
        return {
            page_id: p.id,
            name: p.name,
            route_path: p.route_path,
            can_view: Boolean(existing.can_view),
            can_create: Boolean(existing.can_create),
            can_edit: Boolean(existing.can_edit),
            can_delete: Boolean(existing.can_delete),
            can_approve: Boolean(existing.can_approve),
        };
    });
}

async function createUser() {
    const res = await apiRequest('/api/security/users', { method: 'POST', body: JSON.stringify(newUser) });
    notice.value = res.message;
    Object.assign(newUser, { name: '', username: '', email: '', password: '', role_type: 'pegawai' });
    await load();
}

async function toggleActive(u) {
    const res = await apiRequest(`/api/security/users/${u.id}`, {
        method: 'PUT',
        body: JSON.stringify({ is_active: !u.is_active }),
    });
    notice.value = `${res.message} ${!u.is_active ? '' : '(Sesi aktif user telah diputus)'}`;
    await load();
}

async function savePermissions() {
    const res = await apiRequest(`/api/security/users/${selectedUser.value.id}/permissions`, {
        method: 'PUT',
        body: JSON.stringify({ permissions: editablePerms.value }),
    });
    notice.value = res.message;
    await load();
}

function openResetPwModal(u) {
    resetPwUser.value = u;
    resetPwValue.value = '';
    showResetPw.value = false;
    resetPwError.value = '';
}

async function submitResetPassword() {
    if (!resetPwUser.value) return;
    resetPwError.value = '';
    try {
        const res = await apiRequest(`/api/security/users/${resetPwUser.value.id}`, {
            method: 'PUT',
            body: JSON.stringify({ password: resetPwValue.value }),
        });
        notice.value = `Password untuk ${resetPwUser.value.name} berhasil direset (sesi aktif user telah diputus).`;
        resetPwUser.value = null;
        resetPwValue.value = '';
        await load();
    } catch (e) {
        resetPwError.value = e.message || 'Gagal mereset password.';
    }
}

onMounted(load);
</script>
