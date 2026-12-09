import { reactive } from 'vue';
import { apiRequest } from '@/services/api';

export const authStore = reactive({
    user: null,
    permissions: {},
    initialized: false,
    idleTimeoutMinutes: 600,

    async fetchMe() {
        try {
            const res = await fetch('/api/auth/me', {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) {
                this.user = null;
                this.permissions = {};
                this.initialized = true;
                return false;
            }
            const data = await res.json();
            this.user = data.user;
            this.permissions = data.permissions || {};
            this.idleTimeoutMinutes = data.session?.idle_timeout_minutes || 600;
            this.initialized = true;
            return true;
        } catch {
            this.user = null;
            this.permissions = {};
            this.initialized = true;
            return false;
        }
    },

    async login(username, password) {
        const data = await apiRequest('/api/auth/login', {
            method: 'POST',
            body: JSON.stringify({ username, password }),
        });
        this.user = data.user;
        this.permissions = data.permissions || {};
        this.idleTimeoutMinutes = data.session?.idle_timeout_minutes || 600;
        this.initialized = true;
        return data;
    },

    async logout() {
        try {
            await apiRequest('/api/auth/logout', { method: 'POST' });
        } finally {
            this.user = null;
            this.permissions = {};
            this.initialized = false;
            window.location.replace('/login');
        }
    },

    can(pageKey, action = 'view') {
        if (!this.user) return false;
        if (this.user.is_admin) return true;
        const perm = this.permissions[pageKey];
        if (!perm) return false;
        const map = {
            view: 'can_view',
            create: 'can_create',
            edit: 'can_edit',
            delete: 'can_delete',
            approve: 'can_approve',
        };
        return Boolean(perm[map[action] || 'can_view']);
    },

    firstAllowedPath() {
        const list = Object.values(this.permissions);
        const first = list.find((p) => p.can_view);
        return first ? first.route_path : '/dashboard';
    },
});
