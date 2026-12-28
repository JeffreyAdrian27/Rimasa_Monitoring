import { reactive } from 'vue';

export const loadingState = reactive({
    pendingCount: 0,
    isLoading: false,
});

function startLoading() {
    loadingState.pendingCount += 1;
    loadingState.isLoading = true;
}

function stopLoading() {
    loadingState.pendingCount = Math.max(0, loadingState.pendingCount - 1);
    if (loadingState.pendingCount === 0) {
        loadingState.isLoading = false;
    }
}

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

export async function apiRequest(url, options = {}) {
    const { silent = false, ...fetchOptions } = options;
    if (!silent) startLoading();
    try {
        const isFormData = fetchOptions.body instanceof FormData;
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': getCsrfToken(),
            ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
            ...(fetchOptions.headers || {}),
        };

        const response = await fetch(url, {
            credentials: 'same-origin',
            ...fetchOptions,
            headers,
        });

        if (response.status === 401) {
            if (window.location.pathname !== '/login') {
                window.location.href = '/login?reason=expired';
            }
            const err = await response.json().catch(() => ({ message: 'Sesi berakhir.' }));
            throw new Error(err.message || 'Sesi berakhir.');
        }

        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            const firstValidation = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            const error = new Error(firstValidation || data.message || `Request gagal (${response.status})`);
            error.status = response.status;
            throw error;
        }

        return data;
    } finally {
        if (!silent) stopLoading();
    }
}

export function formatRupiah(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value || 0));
}
