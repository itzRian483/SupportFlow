<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import CreateTicketForm from '../components/CreateTicketForm.vue';
import PriorityBadge from '../components/PriorityBadge.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { useDashboardStats } from '../composables/useDashboardStats';
import { useTickets } from '../composables/useTickets';
import {
    PRIORITY_LABELS,
    STATUS_LABELS,
    TICKET_PRIORITIES,
    TICKET_STATUSES,
    isTicketPriority,
    isTicketStatus,
    type Ticket,
    type TicketFilters,
    type TicketPriority,
    type TicketStatus,
} from '../types/ticket';
import { formatDate } from '../utils/format';

const {
    tickets,
    isLoading,
    hasLoaded,
    error,
    filters,
    knownCategories,
    hasActiveFilters,
    loadTickets,
    resetFilters,
} = useTickets();
const { refreshStats } = useDashboardStats();

const isFormOpen = ref(false);
const createdTicket = ref<Ticket | null>(null);
const isRefreshing = ref(false);

// Typed text lives in local drafts and is only sent to the API after a short pause.
const searchDraft = ref(filters.search);
const statusDraft = ref<TicketStatus | ''>(filters.status);
const priorityDraft = ref<TicketPriority | ''>(filters.priority);
const categoryDraft = ref(filters.category);

const DEBOUNCE_MS = 350;
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

const showSkeleton = computed(() => isLoading.value && !hasLoaded.value);
const ticketCountLabel = computed(() => {
    const count = tickets.value.length;
    const noun = count === 1 ? 'ticket' : 'tickets';
    const base = hasActiveFilters.value
        ? `${count} matching ${noun}`
        : `${count} ${noun} · newest first`;

    return isLoading.value && hasLoaded.value ? `${base} · updating…` : base;
});
const hasAnyFilterInput = computed(
    () =>
        hasActiveFilters.value ||
        searchDraft.value.trim() !== '' ||
        statusDraft.value !== '' ||
        priorityDraft.value !== '' ||
        categoryDraft.value.trim() !== '',
);
const activeFilterChips = computed<{ key: keyof TicketFilters; label: string }[]>(() => {
    const chips: { key: keyof TicketFilters; label: string }[] = [];

    if (filters.search !== '') {
        chips.push({ key: 'search', label: `Search: “${filters.search}”` });
    }

    if (filters.status !== '') {
        chips.push({ key: 'status', label: `Status: ${STATUS_LABELS[filters.status]}` });
    }

    if (filters.priority !== '') {
        chips.push({ key: 'priority', label: `Priority: ${PRIORITY_LABELS[filters.priority]}` });
    }

    if (filters.category !== '') {
        chips.push({ key: 'category', label: `Category: ${filters.category}` });
    }

    return chips;
});

function cancelDebounce(): void {
    if (debounceTimer !== null) {
        clearTimeout(debounceTimer);
        debounceTimer = null;
    }
}

/**
 * Copy the draft inputs into the shared filters.
 * Returns true when something changed, so the caller knows to fetch fresh results.
 */
function applyDraftFilters(): boolean {
    cancelDebounce();

    const next: TicketFilters = {
        search: searchDraft.value.trim(),
        status: statusDraft.value,
        priority: priorityDraft.value,
        category: categoryDraft.value.trim(),
    };

    if (
        next.search === filters.search &&
        next.status === filters.status &&
        next.priority === filters.priority &&
        next.category === filters.category
    ) {
        return false;
    }

    filters.search = next.search;
    filters.status = next.status;
    filters.priority = next.priority;
    filters.category = next.category;

    return true;
}

function submitFilters(): void {
    if (applyDraftFilters()) {
        void loadTickets();
    }
}

function scheduleDebouncedSubmit(): void {
    cancelDebounce();
    debounceTimer = setTimeout(() => {
        debounceTimer = null;
        submitFilters();
    }, DEBOUNCE_MS);
}

function isTextDraftApplied(): boolean {
    return (
        searchDraft.value.trim() === filters.search &&
        categoryDraft.value.trim() === filters.category
    );
}

function onStatusFilterChange(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;
    statusDraft.value = isTicketStatus(value) ? value : '';
    submitFilters();
}

function onPriorityFilterChange(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;
    priorityDraft.value = isTicketPriority(value) ? value : '';
    submitFilters();
}

function clearSingleFilter(key: keyof TicketFilters): void {
    cancelDebounce();

    switch (key) {
        case 'search':
            searchDraft.value = '';
            break;
        case 'status':
            statusDraft.value = '';
            break;
        case 'priority':
            priorityDraft.value = '';
            break;
        case 'category':
            categoryDraft.value = '';
            break;
    }

    if (applyDraftFilters()) {
        void loadTickets();
    }
}

function clearFilters(): void {
    cancelDebounce();
    searchDraft.value = '';
    statusDraft.value = '';
    priorityDraft.value = '';
    categoryDraft.value = '';

    const hadAppliedFilters = hasActiveFilters.value;
    resetFilters();

    if (hadAppliedFilters) {
        void loadTickets();
    }
}

async function refreshAll(): Promise<void> {
    applyDraftFilters();
    isRefreshing.value = true;

    try {
        await Promise.all([loadTickets(), refreshStats()]);
    } finally {
        isRefreshing.value = false;
    }
}

function toggleForm(): void {
    isFormOpen.value = !isFormOpen.value;

    if (isFormOpen.value) {
        createdTicket.value = null;
    }
}

async function handleCreated(ticket: Ticket): Promise<void> {
    isFormOpen.value = false;
    createdTicket.value = ticket;
    applyDraftFilters();
    await Promise.all([loadTickets(), refreshStats()]);
}

watch([searchDraft, categoryDraft], () => {
    if (isTextDraftApplied()) {
        cancelDebounce();
        return;
    }

    scheduleDebouncedSubmit();
});

onMounted(() => {
    void loadTickets();
});

onBeforeUnmount(() => {
    cancelDebounce();
});
</script>

<template>
    <section aria-labelledby="tickets-title">
        <div class="page-heading">
            <div>
                <p class="eyebrow">Workspace</p>
                <h1 id="tickets-title">Tickets</h1>
                <p class="page-description">
                    Review every customer request, open a ticket to see its full details, and keep
                    status and priority up to date.
                </p>
            </div>

            <div class="page-actions">
                <button type="button" class="btn btn--primary" @click="toggleForm">
                    {{ isFormOpen ? 'Close form' : 'New ticket' }}
                </button>
            </div>
        </div>

        <div v-if="createdTicket" class="alert alert--success" role="status">
            <p>
                Ticket #{{ createdTicket.id }} &ldquo;{{ createdTicket.subject }}&rdquo; was created.
            </p>
            <a class="btn btn--sm btn--secondary" :href="`#/tickets/${createdTicket.id}`">
                View ticket
            </a>
        </div>

        <CreateTicketForm v-if="isFormOpen" @created="handleCreated" @cancel="isFormOpen = false" />

        <form
            class="filter-bar"
            role="search"
            aria-label="Search and filter tickets"
            @submit.prevent="submitFilters"
        >
            <div class="filter-field filter-field--search">
                <label for="ticket-search">Search</label>
                <input
                    id="ticket-search"
                    v-model="searchDraft"
                    type="search"
                    name="search"
                    autocomplete="off"
                    placeholder="Subject, customer name, or email"
                />
            </div>

            <div class="filter-field">
                <label for="ticket-filter-status">Status</label>
                <select
                    id="ticket-filter-status"
                    name="status"
                    :value="statusDraft"
                    @change="onStatusFilterChange"
                >
                    <option value="">All statuses</option>
                    <option v-for="status in TICKET_STATUSES" :key="status" :value="status">
                        {{ STATUS_LABELS[status] }}
                    </option>
                </select>
            </div>

            <div class="filter-field">
                <label for="ticket-filter-priority">Priority</label>
                <select
                    id="ticket-filter-priority"
                    name="priority"
                    :value="priorityDraft"
                    @change="onPriorityFilterChange"
                >
                    <option value="">All priorities</option>
                    <option v-for="priority in TICKET_PRIORITIES" :key="priority" :value="priority">
                        {{ PRIORITY_LABELS[priority] }}
                    </option>
                </select>
            </div>

            <div class="filter-field">
                <label for="ticket-filter-category">Category</label>
                <input
                    id="ticket-filter-category"
                    v-model="categoryDraft"
                    type="text"
                    name="category"
                    autocomplete="off"
                    list="ticket-category-options"
                    placeholder="All categories"
                />
                <datalist id="ticket-category-options">
                    <option v-for="category in knownCategories" :key="category" :value="category"></option>
                </datalist>
            </div>

            <button
                type="button"
                class="btn btn--ghost btn--sm filter-clear"
                :disabled="!hasAnyFilterInput"
                @click="clearFilters"
            >
                Clear filters
            </button>
        </form>

        <div v-if="activeFilterChips.length > 0" class="filter-summary">
            <span class="filter-summary-label">Active filters:</span>
            <span v-for="chip in activeFilterChips" :key="chip.key" class="filter-chip">
                {{ chip.label }}
                <button
                    type="button"
                    :aria-label="`Remove ${chip.label}`"
                    @click="clearSingleFilter(chip.key)"
                >
                    &times;
                </button>
            </span>
        </div>

        <div class="toolbar">
            <p class="toolbar-meta" aria-live="polite">{{ ticketCountLabel }}</p>
            <div class="toolbar-actions">
                <button
                    type="button"
                    class="btn btn--secondary btn--sm"
                    :disabled="isLoading || isRefreshing"
                    @click="refreshAll"
                >
                    <span v-if="isLoading || isRefreshing" class="spinner" aria-hidden="true"></span>
                    {{ isLoading || isRefreshing ? 'Refreshing…' : 'Refresh' }}
                </button>
            </div>
        </div>

        <div v-if="showSkeleton" class="ticket-table" aria-hidden="true">
            <div class="ticket-table-head">
                <span>ID</span>
                <span>Subject</span>
                <span>Customer</span>
                <span>Category</span>
                <span>Priority</span>
                <span>Status</span>
                <span>Created</span>
            </div>
            <div v-for="row in 5" :key="row" class="ticket-row">
                <span class="skeleton skeleton-row"></span>
                <span class="skeleton skeleton-row"></span>
                <span class="skeleton skeleton-row"></span>
                <span class="skeleton skeleton-row"></span>
                <span class="skeleton skeleton-row"></span>
                <span class="skeleton skeleton-row"></span>
                <span class="skeleton skeleton-row"></span>
            </div>
        </div>
        <p v-if="showSkeleton" class="visually-hidden" role="status">Loading tickets…</p>

        <template v-else>
            <div v-if="error" class="alert alert--error" role="alert">
                <p>{{ error }}</p>
                <button type="button" class="btn btn--sm btn--secondary" @click="refreshAll">
                    Try again
                </button>
            </div>

            <div
                v-if="hasLoaded && !error && !isLoading && tickets.length === 0 && hasActiveFilters"
                class="state-card"
            >
                <span class="state-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M10.5 17a6.5 6.5 0 1 0 0-13 6.5 6.5 0 0 0 0 13Z M20 20l-4.9-4.9"
                        />
                    </svg>
                </span>
                <h3>No tickets match your search</h3>
                <p>
                    Try a different keyword or loosen the filters. Search looks at subjects,
                    customer names, and customer emails.
                </p>
                <button type="button" class="btn btn--secondary" @click="clearFilters">
                    Clear filters
                </button>
            </div>

            <div
                v-else-if="hasLoaded && !error && !isLoading && tickets.length === 0"
                class="state-card"
            >
                <span class="state-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M4 7.5A1.5 1.5 0 0 1 5.5 6h13A1.5 1.5 0 0 1 20 7.5v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 16.5v-9Z M8 10.5h8 M8 14h5"
                        />
                    </svg>
                </span>
                <h3>No tickets yet</h3>
                <p>
                    When customers reach out, their requests will show up here. Create the first
                    ticket to get started.
                </p>
                <button type="button" class="btn btn--primary" @click="isFormOpen = true">
                    Create the first ticket
                </button>
            </div>

            <div v-else-if="tickets.length > 0" class="ticket-table" :aria-busy="isLoading">
                <div class="ticket-table-head" aria-hidden="true">
                    <span>ID</span>
                    <span>Subject</span>
                    <span>Customer</span>
                    <span>Category</span>
                    <span>Priority</span>
                    <span>Status</span>
                    <span>Created</span>
                </div>

                <a
                    v-for="ticket in tickets"
                    :key="ticket.id"
                    class="ticket-row"
                    :href="`#/tickets/${ticket.id}`"
                    :aria-label="`Open ticket ${ticket.id}: ${ticket.subject}`"
                >
                    <span class="ticket-cell ticket-cell--id" data-label="Ticket">#{{ ticket.id }}</span>
                    <span class="ticket-cell ticket-cell--subject" data-label="Subject">
                        {{ ticket.subject }}
                    </span>
                    <span class="ticket-cell" data-label="Customer">{{ ticket.customer_name }}</span>
                    <span class="ticket-cell" data-label="Category">{{ ticket.category }}</span>
                    <span class="ticket-cell" data-label="Priority">
                        <PriorityBadge :priority="ticket.priority" />
                    </span>
                    <span class="ticket-cell" data-label="Status">
                        <StatusBadge :status="ticket.status" />
                    </span>
                    <span class="ticket-cell ticket-cell--created" data-label="Created">
                        {{ formatDate(ticket.created_at) }}
                    </span>
                </a>
            </div>
        </template>
    </section>
</template>
