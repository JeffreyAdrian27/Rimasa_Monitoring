<template>
    <div class="space-y-6">
        <div v-if="notice" class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium">
            {{ notice }}
        </div>

        <!-- Tambah User -->
        <form
            v-if="authStore.can('hak_akses', 'create')"
            @submit.prevent="createUser"
            class="bg-white border border-slate-200 rounded-xl p-4 space-y-3"
        >
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <input v-model="newUser.name" required placeholder="Nama" class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                <input v-model="newUser.username" required placeholder="Username" class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                <div class="relative">
                    <input
                        v-model="newUser.password"
                        :type="showNewUserPw ? 'text' : 'password'"
                        required
                        minlength="8"
                        placeholder="Password (min 8, A-z & 0-9)"
                        class="w-full pl-3 pr-9 h-[38px] rounded-lg border border-slate-300 text-sm"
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
                <select v-model="newUser.role_type" class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm bg-white">
                    <option value="pegawai">Pegawai</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="flex justify-end pt-1 border-t border-slate-100">
                <button type="submit" class="px-5 h-[38px] rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer whitespace-nowrap">
                    + Tambah User
                </button>
            </div>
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
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button
                                v-if="authStore.can('hak_akses', 'edit')"
                                type="button"
                                @click.stop="openEditUserModal(u)"
                                title="Edit Nama & Username"
                                class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-100/70 transition-colors cursor-pointer"
                            >
                                <Pencil class="w-3.5 h-3.5" />
                            </button>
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
            </div>

            <!-- Matriks Hak Akses Halaman -->
            <div class="lg:col-span-2 bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-semibold text-slate-900">
                            Matriks Hak Akses Halaman — {{ selectedUser?.name || 'Pilih Pegawai' }}
                        </h3>
                        <p class="text-[11px] text-slate-500">
                            Pengecekan dilakukan di sisi server (URL langsung tanpa izin otomatis ditolak 403).
                        </p>
                    </div>
                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0">
                        <button
                            v-if="selectedUser && authStore.can('hak_akses', 'edit')"
                            type="button"
                            @click="openEditUserModal(selectedUser)"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold whitespace-nowrap cursor-pointer"
                        >
                            <Pencil class="w-3.5 h-3.5 text-sky-600" />
                            Edit User
                        </button>
                        <button
                            v-if="selectedUser && authStore.can('hak_akses', 'edit')"
                            @click="openResetPwModal(selectedUser)"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold whitespace-nowrap cursor-pointer"
                        >
                            <KeyRound class="w-3.5 h-3.5 text-amber-600" />
                            Reset Password
                        </button>
                        <button
                            v-if="selectedUser && selectedUser.role_type !== 'admin'"
                            @click="savePermissions"
                            class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold whitespace-nowrap cursor-pointer"
                        >
                            Simpan Hak Akses
                        </button>
                    </div>
                </div>

                <div v-if="selectedUser?.role_type === 'admin'" class="p-6 text-xs text-slate-600">
                    Akun dengan peran <strong>Admin</strong> otomatis memiliki akses penuh ke seluruh halaman dan tindakan.
                </div>

                <div v-else-if="selectedUser" class="divide-y divide-slate-100">
                    <div class="px-5 py-2.5 bg-slate-50 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="text-slate-600 font-medium tabular-nums">
                            <strong class="text-slate-900">{{ enabledPageCount }}</strong> / {{ editablePerms.length }} halaman diaktifkan
                        </span>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="setAllPages(true)"
                                class="px-2.5 py-1 rounded-md border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold cursor-pointer"
                            >
                                Aktifkan Semua
                            </button>
                            <button
                                type="button"
                                @click="setAllPages(false)"
                                class="px-2.5 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 font-semibold cursor-pointer"
                            >
                                Nonaktifkan Semua
                            </button>
                        </div>
                    </div>

                    <div
                        v-for="row in editablePerms"
                        :key="row.page_id"
                        @click="togglePageAccess(row)"
                        class="px-3.5 sm:px-5 py-3 flex items-center justify-between gap-3 sm:gap-4 hover:bg-slate-50/80 transition-colors cursor-pointer"
                    >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                <span class="font-medium text-sm text-slate-900">{{ row.name }}</span>
                                <span v-if="row.group_name && row.group_name !== 'Standalone'" class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-medium">
                                    {{ row.group_name }}
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-400 font-mono">{{ row.route_path }}</div>
                        </div>

                        <div class="flex items-center gap-2.5 shrink-0">
                            <span
                                class="text-[11px] font-semibold w-14 text-right"
                                :class="row.enabled ? 'text-emerald-700' : 'text-slate-400'"
                            >
                                {{ row.enabled ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="row.enabled"
                                :aria-label="`Toggle akses ${row.name}`"
                                @click.stop="togglePageAccess(row)"
                                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-1 cursor-pointer"
                                :class="row.enabled ? 'bg-emerald-500' : 'bg-slate-300'"
                            >
                                <span
                                    class="inline-block h-4 w-4 transform rounded-full bg-white shadow-sm transition-transform duration-200 ease-in-out"
                                    :class="row.enabled ? 'translate-x-6' : 'translate-x-1'"
                                />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Modal Edit Nama & Username User -->
        <div v-if="editUserTarget" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-xl max-w-md w-full max-h-[90vh] overflow-y-auto p-4 sm:p-6 shadow-2xl space-y-4">
                <div class="border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-bold text-slate-900">Edit Nama &amp; Username</h3>
                    <p class="text-xs text-slate-500">Perbarui identitas akun {{ editUserTarget.name }} ({{ editUserTarget.username }})</p>
                </div>

                <div v-if="editUserError" class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                    {{ editUserError }}
                </div>

                <form @submit.prevent="submitEditUser" class="space-y-3">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Lengkap</label>
                        <input
                            v-model="editUserForm.name"
                            type="text"
                            required
                            maxlength="120"
                            placeholder="Nama user"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Username</label>
                        <input
                            v-model="editUserForm.username"
                            type="text"
                            required
                            maxlength="60"
                            placeholder="username"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                        />
                        <p class="text-[11px] text-slate-400 mt-1">Hanya huruf, angka, tanda hubung (-), atau garis bawah (_).</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="editUserTarget = null"
                            class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="editUserSaving"
                            class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                        >
                            {{ editUserSaving ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Reset Password User (Admin) -->
        <div v-if="resetPwUser" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-xl max-w-md w-full max-h-[90vh] overflow-y-auto p-4 sm:p-6 shadow-2xl space-y-4">
                <div class="border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-bold text-slate-900">Reset Password User</h3>
                    <p class="text-xs text-slate-500">{{ resetPwUser.name }} ({{ resetPwUser.username }})</p>
                </div>

                <div v-if="resetPwError" class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                    {{ resetPwError }}
                </div>

                <form @submit.prevent="submitResetPassword" class="space-y-3">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Password Baru (min. 8 karakter, huruf besar, kecil &amp; angka)</label>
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
import { computed, onMounted, reactive, ref } from 'vue';
import { Eye, EyeOff, KeyRound, Pencil } from 'lucide-vue-next';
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

const editUserTarget = ref(null);
const editUserForm = reactive({ name: '', username: '' });
const editUserError = ref('');
const editUserSaving = ref(false);

const newUser = reactive({ name: '', username: '', password: '', role_type: 'pegawai' });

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

const enabledPageCount = computed(() => editablePerms.value.filter((r) => r.enabled).length);

function selectUser(u) {
    selectedUser.value = u;
    editablePerms.value = pages.value.map((p) => {
        const existing = u.permissions?.[p.key] || {};
        const enabled = Boolean(existing.can_view);
        return {
            page_id: p.id,
            name: p.name,
            group_name: p.group_name,
            route_path: p.route_path,
            enabled,
        };
    });
}

function togglePageAccess(row) {
    row.enabled = !row.enabled;
}

function setAllPages(val) {
    editablePerms.value.forEach((r) => {
        r.enabled = val;
    });
}

async function createUser() {
    const res = await apiRequest('/api/security/users', { method: 'POST', body: JSON.stringify(newUser) });
    notice.value = res.message;
    Object.assign(newUser, { name: '', username: '', password: '', role_type: 'pegawai' });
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
    const payload = editablePerms.value.map((r) => ({
        page_id: r.page_id,
        can_view: r.enabled,
        can_create: r.enabled,
        can_edit: r.enabled,
        can_delete: r.enabled,
        can_approve: r.enabled,
    }));
    const res = await apiRequest(`/api/security/users/${selectedUser.value.id}/permissions`, {
        method: 'PUT',
        body: JSON.stringify({ permissions: payload }),
    });
    notice.value = res.message;
    await load();
}

function openEditUserModal(u) {
    editUserTarget.value = u;
    editUserForm.name = u.name || '';
    editUserForm.username = u.username || '';
    editUserError.value = '';
}

async function submitEditUser() {
    if (!editUserTarget.value) return;
    editUserError.value = '';
    editUserSaving.value = true;
    try {
        const editedId = editUserTarget.value.id;
        await apiRequest(`/api/security/users/${editedId}`, {
            method: 'PUT',
            body: JSON.stringify({
                name: editUserForm.name.trim(),
                username: editUserForm.username.trim(),
            }),
        });
        notice.value = `Data user ${editUserForm.name.trim()} (${editUserForm.username.trim().toLowerCase()}) berhasil diperbarui.`;
        editUserTarget.value = null;
        await load();
        if (authStore.user?.id === editedId) {
            await authStore.fetchMe();
        }
    } catch (e) {
        editUserError.value = e.message || 'Gagal memperbarui data user.';
    } finally {
        editUserSaving.value = false;
    }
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
