import { ref } from 'vue';
import { parseApiError } from '../api/errors';
import { fetchDashboardStats } from '../api/tickets';
import type { DashboardStats } from '../types/ticket';

// Shared across the app so ticket changes on the Tickets view can refresh these numbers too.
const stats = ref<DashboardStats | null>(null);
const isLoading = ref(false);
const error = ref<string | null>(null);

async function refreshStats(): Promise<void> {
    isLoading.value = true;
    error.value = null;

    try {
        stats.value = await fetchDashboardStats();
    } catch (caught) {
        error.value = parseApiError(caught).message;
    } finally {
        isLoading.value = false;
    }
}

export function useDashboardStats() {
    return { stats, isLoading, error, refreshStats };
}
