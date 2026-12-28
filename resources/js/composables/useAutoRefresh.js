import { onBeforeUnmount, onMounted } from 'vue';

/**
 * Silent background auto-refresh while the tab is visible.
 * - Polls every `intervalMs` (default 10s) when tab is visible and `pauseWhen()` is false.
 * - Also triggers an immediate silent refresh on window focus / tab becoming visible.
 * - Guards against overlapping in-flight requests and swallows transient network errors.
 */
export function useAutoRefresh(refreshFn, options = {}) {
    const {
        intervalMs = 10000,
        pauseWhen = () => false,
    } = options;

    let timerId = null;
    let inFlight = false;
    let unmounted = false;

    async function tick() {
        if (unmounted || inFlight) return;
        if (typeof document !== 'undefined' && document.visibilityState === 'hidden') return;
        try {
            if (pauseWhen()) return;
        } catch {
            return;
        }

        inFlight = true;
        try {
            await refreshFn({ silent: true });
        } catch {
            // Silent background refresh ignores transient errors
        } finally {
            inFlight = false;
        }
    }

    function handleVisibility() {
        if (document.visibilityState === 'visible') {
            tick();
        }
    }

    function handleFocus() {
        tick();
    }

    onMounted(() => {
        timerId = window.setInterval(tick, intervalMs);
        document.addEventListener('visibilitychange', handleVisibility);
        window.addEventListener('focus', handleFocus);
    });

    onBeforeUnmount(() => {
        unmounted = true;
        if (timerId !== null) {
            window.clearInterval(timerId);
            timerId = null;
        }
        document.removeEventListener('visibilitychange', handleVisibility);
        window.removeEventListener('focus', handleFocus);
    });
}
