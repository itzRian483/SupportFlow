import { computed, reactive, ref } from 'vue';
import { parseApiError } from '../api/errors';
import { fetchTickets } from '../api/tickets';
import type { Ticket, TicketFilters } from '../types/ticket';

const tickets = ref<Ticket[]>([]);
const isLoading = ref(false);
const hasLoaded = ref(false);
const error = ref<string | null>(null);

// Filters live in shared state so they survive opening a ticket and coming back.
const filters = reactive<TicketFilters>({
    search: '',
    status: '',
    priority: '',
    category: '',
});
const knownCategories = ref<string[]>([]);

// Every request gets a number. If the user changes filters quickly, only the newest
// response is allowed to update the list, so slow replies cannot overwrite newer ones.
let latestRequest = 0;

const hasActiveFilters = computed(
    () =>
        filters.search !== '' ||
        filters.status !== '' ||
        filters.priority !== '' ||
        filters.category !== '',
);

function rememberCategories(items: Ticket[]): void {
    const merged = new Set(knownCategories.value);

    for (const ticket of items) {
        if (ticket.category !== '') {
            merged.add(ticket.category);
        }
    }

    if (merged.size !== knownCategories.value.length) {
        knownCategories.value = [...merged].sort((a, b) => a.localeCompare(b));
    }
}

async function loadTickets(): Promise<void> {
    const requestId = ++latestRequest;
    isLoading.value = true;
    error.value = null;

    try {
        const result = await fetchTickets(filters);

        if (requestId !== latestRequest) {
            return;
        }

        tickets.value = result;
        hasLoaded.value = true;
        rememberCategories(result);
    } catch (caught) {
        if (requestId !== latestRequest) {
            return;
        }

        error.value = parseApiError(caught).message;
    } finally {
        if (requestId === latestRequest) {
            isLoading.value = false;
        }
    }
}

function resetFilters(): void {
    filters.search = '';
    filters.status = '';
    filters.priority = '';
    filters.category = '';
}

export function useTickets() {
    return {
        tickets,
        isLoading,
        hasLoaded,
        error,
        filters,
        knownCategories,
        hasActiveFilters,
        loadTickets,
        resetFilters,
    };
}
