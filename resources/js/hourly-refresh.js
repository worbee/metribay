export function setupHourlyRefresh() {
    // Refresh stored dashboard data hourly, and catch up after a suspended/background tab.
    const refreshInterval = 60 * 60 * 1000;
    // While a first import runs, look again every few seconds so its charts appear by themselves.
    // An import that is still waiting after ten minutes falls back to the hourly refresh.
    const importInterval = 5 * 1000;
    const importLimit = 10 * 60 * 1000;
    const refreshTimes = new WeakMap();
    const importTimes = new WeakMap();
    function intervalFor(element) {
        if (!element.matches('[data-import-pending]') && !element.querySelector('[data-import-pending]')) {
            importTimes.delete(element);
            return refreshInterval;
        }
        if (!importTimes.has(element)) importTimes.set(element, Date.now());
        return Date.now() - importTimes.get(element) < importLimit ? importInterval : refreshInterval;
    }
    let refreshRunning = false;
    async function refreshDashboards() {
        const elements = [...document.querySelectorAll('[data-hourly-refresh]')];
        for (const element of elements) {
            if (!refreshTimes.has(element)) refreshTimes.set(element, Date.now());
        }
        if (refreshRunning || document.hidden) return;
        refreshRunning = true;
        try {
            for (const element of elements) {
                const last = refreshTimes.get(element);
                if (Date.now() - last < intervalFor(element)) continue;
                const component = window.Livewire?.find(element.getAttribute('wire:id'));
                if (!component) continue;
                // Only this component changes; project event forms and dialogs stay untouched.
                try {
                    await component.$refresh();
                    refreshTimes.set(element, Date.now());
                } catch { refreshTimes.set(element, Date.now()); }
            }
        } finally { refreshRunning = false; }
    }
    refreshDashboards();
    setInterval(refreshDashboards, importInterval);
    document.addEventListener('visibilitychange', refreshDashboards);
    document.addEventListener('livewire:navigated', refreshDashboards);
}
