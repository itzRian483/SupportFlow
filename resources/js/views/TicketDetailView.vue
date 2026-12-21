<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { parseApiError } from '../api/errors';
import { deleteTicket, fetchTicket, generateTicketSummary, updateTicket } from '../api/tickets';
import ConfirmDialog from '../components/ConfirmDialog.vue';
import PriorityBadge from '../components/PriorityBadge.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { useDashboardStats } from '../composables/useDashboardStats';
import { useTickets } from '../composables/useTickets';
import { useNavigation } from '../navigation';
import {
    PRIORITY_LABELS,
    STATUS_LABELS,
    TICKET_PRIORITIES,
    TICKET_STATUSES,
    isTicketPriority,
    isTicketStatus,
    type Ticket,
    type TicketPriority,
    type TicketStatus,
    type TicketUpdatePayload,
} from '../types/ticket';
import { formatDateTime } from '../utils/format';

const EDITABLE_FIELDS = [
    'subject',
    'customer_name',
    'customer_email',
    'description',
    'category',
    'priority',
    'status',
] as const;

type EditableField = (typeof EDITABLE_FIELDS)[number];

const props = defineProps<{ ticketId: number }>();

const { tickets, loadTickets } = useTickets();
const { refreshStats } = useDashboardStats();
const { navigate } = useNavigation();

// Show cached data immediately when available; the fresh copy is fetched on mount.
const ticket = ref<Ticket | null>(tickets.value.find((item) => item.id === props.ticketId) ?? null);
const isLoading = ref(false);
const loadError = ref<string | null>(null);
const notFound = ref(false);

const isEditing = ref(false);
const editForm = reactive({
    subject: '',
    customer_name: '',
    customer_email: '',
    description: '',
    category: '',
    priority: 'medium' as TicketPriority,
    status: 'open' as TicketStatus,
});

const isSaving = ref(false);
const saveError = ref<string | null>(null);
const saveSuccess = ref(false);
const saveFieldErrors = ref<Record<string, string[]>>({});

const showDeleteDialog = ref(false);
const isDeleting = ref(false);
const deleteError = ref<string | null>(null);

const summary = ref<string | null>(null);
const summaryError = ref<string | null>(null);
const isGeneratingSummary = ref(false);
let summaryRequestToken = 0;

const summaryActionLabel = computed(() => {
    if (isGeneratingSummary.value) {
        return summary.value ? 'Regenerating…' : 'Generating summary…';
    }

    if (summary.value) {
        return 'Regenerate';
    }

    if (summaryError.value) {
        return 'Try again';
    }

    return 'Generate AI Summary';
});

const isDirty = computed(() => {
    const current = ticket.value;

    return current !== null && Object.keys(buildUpdatePayload(current)).length > 0;
});
const deleteMessage = computed(() =>
    ticket.value
        ? `Ticket #${ticket.value.id} “${ticket.value.subject}” will be permanently removed. This action cannot be undone.`
        : '',
);

function fieldError(field: EditableField): string | null {
    return saveFieldErrors.value[field]?.[0] ?? null;
}

function clearFieldError(field: EditableField): void {
    if (!saveFieldErrors.value[field]) {
        return;
    }

    const nextErrors = { ...saveFieldErrors.value };
    delete nextErrors[field];
    saveFieldErrors.value = nextErrors;
}

function syncEditForm(value: Ticket): void {
    editForm.subject = value.subject;
    editForm.customer_name = value.customer_name;
    editForm.customer_email = value.customer_email;
    editForm.description = value.description;
    editForm.category = value.category;
    editForm.priority = value.priority;
    editForm.status = value.status;
}

function applyTicket(value: Ticket): void {
    ticket.value = value;
    syncEditForm(value);
}

/**
 * Only fields the user actually changed are sent, so untouched values stay as stored.
 */
function buildUpdatePayload(current: Ticket): TicketUpdatePayload {
    const payload: TicketUpdatePayload = {};

    if (editForm.subject !== current.subject) {
        payload.subject = editForm.subject.trim();
    }

    if (editForm.customer_name !== current.customer_name) {
        payload.customer_name = editForm.customer_name.trim();
    }

    if (editForm.customer_email !== current.customer_email) {
        payload.customer_email = editForm.customer_email.trim();
    }

    if (editForm.description !== current.description) {
        payload.description = editForm.description.trim();
    }

    if (editForm.category !== current.category) {
        payload.category = editForm.category.trim();
    }

    if (editForm.priority !== current.priority) {
        payload.priority = editForm.priority;
    }

    if (editForm.status !== current.status) {
        payload.status = editForm.status;
    }

    return payload;
}

async function load(): Promise<void> {
    isLoading.value = true;
    loadError.value = null;
    notFound.value = false;

    try {
        applyTicket(await fetchTicket(props.ticketId));
    } catch (caught) {
        const parsed = parseApiError(caught);

        if (parsed.status === 404) {
            notFound.value = true;
            ticket.value = null;
        } else {
            loadError.value = parsed.message;
        }
    } finally {
        isLoading.value = false;
    }
}

function beginEdit(): void {
    if (!ticket.value) {
        return;
    }

    syncEditForm(ticket.value);
    saveFieldErrors.value = {};
    saveError.value = null;
    saveSuccess.value = false;
    isEditing.value = true;
}

function cancelEdit(): void {
    if (isSaving.value || !ticket.value) {
        return;
    }

    syncEditForm(ticket.value);
    saveFieldErrors.value = {};
    saveError.value = null;
    isEditing.value = false;
}

function onEditStatusChange(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;

    if (isTicketStatus(value)) {
        editForm.status = value;
        clearFieldError('status');
    }
}

function onEditPriorityChange(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;

    if (isTicketPriority(value)) {
        editForm.priority = value;
        clearFieldError('priority');
    }
}

async function saveChanges(): Promise<void> {
    const current = ticket.value;

    if (!current || isSaving.value) {
        return;
    }

    const payload = buildUpdatePayload(current);

    if (Object.keys(payload).length === 0) {
        return;
    }

    isSaving.value = true;
    saveError.value = null;
    saveSuccess.value = false;
    saveFieldErrors.value = {};

    try {
        const updated = await updateTicket(current.id, payload);

        applyTicket(updated);
        resetSummaryState();
        isEditing.value = false;
        saveSuccess.value = true;
        isSaving.value = false;
        await Promise.all([loadTickets(), refreshStats()]);
    } catch (caught) {
        const parsed = parseApiError(caught);
        saveFieldErrors.value = parsed.errors;

        const errorKeys = Object.keys(parsed.errors);
        const unmatchedKeys = errorKeys.filter(
            (key) => !(EDITABLE_FIELDS as readonly string[]).includes(key),
        );

        if (unmatchedKeys.length > 0) {
            saveError.value = parsed.errors[unmatchedKeys[0]]?.[0] ?? parsed.message;
        } else {
            saveError.value = errorKeys.length === 0 ? parsed.message : null;
        }
    } finally {
        isSaving.value = false;
    }
}

function openDeleteDialog(): void {
    deleteError.value = null;
    showDeleteDialog.value = true;
}

function closeDeleteDialog(): void {
    if (isDeleting.value) {
        return;
    }

    showDeleteDialog.value = false;
    deleteError.value = null;
}

async function confirmDelete(): Promise<void> {
    if (!ticket.value || isDeleting.value) {
        return;
    }

    isDeleting.value = true;
    deleteError.value = null;

    try {
        await deleteTicket(ticket.value.id);
        showDeleteDialog.value = false;
        await Promise.all([loadTickets(), refreshStats()]);
        navigate('tickets');
    } catch (caught) {
        deleteError.value = parseApiError(caught).message;
    } finally {
        isDeleting.value = false;
    }
}

function resetSummaryState(): void {
    summaryRequestToken += 1;
    summary.value = null;
    summaryError.value = null;
    isGeneratingSummary.value = false;
}

async function generateSummary(): Promise<void> {
    if (!ticket.value || isGeneratingSummary.value) {
        return;
    }

    const ticketId = ticket.value.id;
    const requestToken = ++summaryRequestToken;

    isGeneratingSummary.value = true;
    summaryError.value = null;

    try {
        const result = await generateTicketSummary(ticketId);

        if (requestToken !== summaryRequestToken) {
            return;
        }

        summary.value = result.summary;
    } catch (caught) {
        if (requestToken !== summaryRequestToken) {
            return;
        }

        summaryError.value = parseApiError(caught).message;
    } finally {
        if (requestToken === summaryRequestToken) {
            isGeneratingSummary.value = false;
        }
    }
}

watch(
    () => props.ticketId,
    () => {
        resetSummaryState();
    },
);

onMounted(() => {
    void load();
});
</script>

<template>
    <section aria-labelledby="ticket-title">
        <a class="back-link" href="#/tickets">&larr; Back to tickets</a>

        <div v-if="notFound" class="state-card" role="alert">
            <span class="state-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M12 9v4 M12 16.5h.01 M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"
                    />
                </svg>
            </span>
            <h3>Ticket not found</h3>
            <p>
                Ticket #{{ ticketId }} does not exist. It may have been deleted already.
            </p>
            <a class="btn btn--primary" href="#/tickets">Back to tickets</a>
        </div>

        <div v-else-if="!ticket && isLoading" class="state-card" role="status">
            <span class="state-icon" aria-hidden="true">
                <span class="spinner"></span>
            </span>
            <h3>Loading ticket</h3>
            <p>Fetching ticket #{{ ticketId }} from SupportFlow.</p>
        </div>

        <div v-else-if="!ticket" class="state-card" role="alert">
            <span class="state-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M12 9v4 M12 16.5h.01 M10.3 3.9 2.6 17.2A1.5 1.5 0 0 0 3.9 19.5h16.2a1.5 1.5 0 0 0 1.3-2.3L13.7 3.9a1.9 1.9 0 0 0-3.4 0Z"
                    />
                </svg>
            </span>
            <h3>Could not load ticket</h3>
            <p>{{ loadError ?? 'Something went wrong. Please try again.' }}</p>
            <button type="button" class="btn btn--secondary" @click="load">Try again</button>
        </div>

        <template v-else>
            <div class="detail-header">
                <div>
                    <p class="eyebrow">Ticket #{{ ticket.id }}</p>
                    <h1 id="ticket-title" class="detail-title">{{ ticket.subject }}</h1>
                    <div class="detail-subtitle">
                        <StatusBadge :status="ticket.status" />
                        <PriorityBadge :priority="ticket.priority" />
                        <span>Created {{ formatDateTime(ticket.created_at) }}</span>
                    </div>
                </div>

                <div v-if="!isEditing" class="page-actions">
                    <button type="button" class="btn btn--secondary" @click="beginEdit">
                        Edit ticket
                    </button>
                </div>
            </div>

            <div v-if="loadError" class="alert alert--error" role="alert">
                <p>{{ loadError }}</p>
                <button type="button" class="btn btn--sm btn--secondary" @click="load">
                    Try again
                </button>
            </div>

            <div v-if="saveSuccess && !isEditing" class="alert alert--success" role="status">
                <p>Ticket updated successfully.</p>
            </div>

            <section
                v-if="isEditing"
                class="detail-panel detail-edit-panel"
                aria-labelledby="edit-ticket-title"
            >
                <h2 id="edit-ticket-title">Edit ticket</h2>

                <form novalidate @submit.prevent="saveChanges">
                    <div v-if="saveError" class="alert alert--error" role="alert">
                        <p>{{ saveError }}</p>
                    </div>

                    <div class="form-grid">
                        <div class="field field--full">
                            <label for="edit-subject">Subject</label>
                            <input
                                id="edit-subject"
                                v-model="editForm.subject"
                                type="text"
                                name="subject"
                                autocomplete="off"
                                required
                                :class="{ 'is-invalid': fieldError('subject') }"
                                :aria-invalid="Boolean(fieldError('subject'))"
                                @input="clearFieldError('subject')"
                            />
                            <p v-if="fieldError('subject')" class="field-error">
                                {{ fieldError('subject') }}
                            </p>
                        </div>

                        <div class="field">
                            <label for="edit-customer-name">Customer name</label>
                            <input
                                id="edit-customer-name"
                                v-model="editForm.customer_name"
                                type="text"
                                name="customer_name"
                                autocomplete="name"
                                required
                                :class="{ 'is-invalid': fieldError('customer_name') }"
                                :aria-invalid="Boolean(fieldError('customer_name'))"
                                @input="clearFieldError('customer_name')"
                            />
                            <p v-if="fieldError('customer_name')" class="field-error">
                                {{ fieldError('customer_name') }}
                            </p>
                        </div>

                        <div class="field">
                            <label for="edit-customer-email">Customer email</label>
                            <input
                                id="edit-customer-email"
                                v-model="editForm.customer_email"
                                type="email"
                                name="customer_email"
                                autocomplete="email"
                                required
                                :class="{ 'is-invalid': fieldError('customer_email') }"
                                :aria-invalid="Boolean(fieldError('customer_email'))"
                                @input="clearFieldError('customer_email')"
                            />
                            <p v-if="fieldError('customer_email')" class="field-error">
                                {{ fieldError('customer_email') }}
                            </p>
                        </div>

                        <div class="field">
                            <label for="edit-category">Category</label>
                            <input
                                id="edit-category"
                                v-model="editForm.category"
                                type="text"
                                name="category"
                                autocomplete="off"
                                required
                                :class="{ 'is-invalid': fieldError('category') }"
                                :aria-invalid="Boolean(fieldError('category'))"
                                @input="clearFieldError('category')"
                            />
                            <p v-if="fieldError('category')" class="field-error">
                                {{ fieldError('category') }}
                            </p>
                            <p v-else class="field-hint">
                                A short label such as billing, technical, or account.
                            </p>
                        </div>

                        <div class="field">
                            <label for="edit-priority">Priority</label>
                            <select
                                id="edit-priority"
                                :value="editForm.priority"
                                name="priority"
                                :class="{ 'is-invalid': fieldError('priority') }"
                                :aria-invalid="Boolean(fieldError('priority'))"
                                @change="onEditPriorityChange"
                            >
                                <option
                                    v-for="priority in TICKET_PRIORITIES"
                                    :key="priority"
                                    :value="priority"
                                >
                                    {{ PRIORITY_LABELS[priority] }}
                                </option>
                            </select>
                            <p v-if="fieldError('priority')" class="field-error">
                                {{ fieldError('priority') }}
                            </p>
                        </div>

                        <div class="field">
                            <label for="edit-status">Status</label>
                            <select
                                id="edit-status"
                                :value="editForm.status"
                                name="status"
                                :class="{ 'is-invalid': fieldError('status') }"
                                :aria-invalid="Boolean(fieldError('status'))"
                                @change="onEditStatusChange"
                            >
                                <option
                                    v-for="status in TICKET_STATUSES"
                                    :key="status"
                                    :value="status"
                                >
                                    {{ STATUS_LABELS[status] }}
                                </option>
                            </select>
                            <p v-if="fieldError('status')" class="field-error">
                                {{ fieldError('status') }}
                            </p>
                        </div>

                        <div class="field field--full">
                            <label for="edit-description">Description</label>
                            <textarea
                                id="edit-description"
                                v-model="editForm.description"
                                name="description"
                                rows="5"
                                required
                                :class="{ 'is-invalid': fieldError('description') }"
                                :aria-invalid="Boolean(fieldError('description'))"
                                @input="clearFieldError('description')"
                            ></textarea>
                            <p v-if="fieldError('description')" class="field-error">
                                {{ fieldError('description') }}
                            </p>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button
                            type="button"
                            class="btn btn--ghost"
                            :disabled="isSaving"
                            @click="cancelEdit"
                        >
                            Cancel editing
                        </button>
                        <button
                            type="submit"
                            class="btn btn--primary"
                            :disabled="isSaving || !isDirty"
                        >
                            <span v-if="isSaving" class="spinner" aria-hidden="true"></span>
                            {{ isSaving ? 'Saving…' : 'Save changes' }}
                        </button>
                    </div>
                </form>
            </section>

            <div v-else class="detail-grid">
                <div class="detail-main">
                    <section class="detail-panel" aria-labelledby="description-title">
                        <h2 id="description-title">Description</h2>
                        <p class="ticket-description">{{ ticket.description }}</p>
                    </section>

                    <section
                        class="detail-panel ai-summary-panel"
                        aria-labelledby="ai-summary-title"
                        :aria-busy="isGeneratingSummary"
                    >
                        <div class="ai-summary-head">
                            <h2 id="ai-summary-title">AI Summary</h2>
                            <button
                                type="button"
                                class="btn btn--primary btn--sm"
                                :disabled="isGeneratingSummary"
                                @click="generateSummary"
                            >
                                <span
                                    v-if="isGeneratingSummary"
                                    class="spinner"
                                    aria-hidden="true"
                                ></span>
                                {{ summaryActionLabel }}
                            </button>
                        </div>

                        <p v-if="summaryError" class="alert alert--error" role="alert">
                            {{ summaryError }}
                        </p>

                        <template v-if="summary">
                            <p class="ai-summary-text">{{ summary }}</p>
                            <p class="ai-summary-notice">AI-generated — review for accuracy.</p>
                        </template>
                        <p v-else-if="isGeneratingSummary" class="ai-summary-empty" role="status">
                            Generating a concise summary…
                        </p>
                        <p v-else-if="!summaryError" class="ai-summary-empty">
                            No summary yet. Generate one for a quick overview of this ticket.
                        </p>
                    </section>
                </div>

                <div class="detail-side">
                    <section class="detail-panel" aria-labelledby="details-title">
                        <h2 id="details-title">Ticket details</h2>
                        <dl class="meta-list">
                            <div class="meta-row">
                                <dt>Customer</dt>
                                <dd>{{ ticket.customer_name }}</dd>
                            </div>
                            <div class="meta-row">
                                <dt>Email</dt>
                                <dd>
                                    <a :href="`mailto:${ticket.customer_email}`">
                                        {{ ticket.customer_email }}
                                    </a>
                                </dd>
                            </div>
                            <div class="meta-row">
                                <dt>Category</dt>
                                <dd>{{ ticket.category }}</dd>
                            </div>
                            <div class="meta-row">
                                <dt>Created</dt>
                                <dd>{{ formatDateTime(ticket.created_at) }}</dd>
                            </div>
                            <div class="meta-row">
                                <dt>Last updated</dt>
                                <dd>{{ formatDateTime(ticket.updated_at) }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="detail-danger" aria-labelledby="danger-title">
                        <h2 id="danger-title">Delete ticket</h2>
                        <p>
                            Permanently remove this ticket and its details. This action cannot be
                            undone.
                        </p>
                        <button type="button" class="btn btn--danger-outline btn--sm" @click="openDeleteDialog">
                            Delete ticket
                        </button>
                    </section>
                </div>
            </div>

            <ConfirmDialog
                v-if="showDeleteDialog"
                title="Delete this ticket?"
                :message="deleteMessage"
                confirm-label="Delete ticket"
                busy-label="Deleting…"
                :busy="isDeleting"
                :error="deleteError"
                @confirm="confirmDelete"
                @cancel="closeDeleteDialog"
            />
        </template>
    </section>
</template>
