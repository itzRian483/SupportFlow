<script setup lang="ts">
import { reactive, ref } from 'vue';
import { parseApiError } from '../api/errors';
import { createTicket } from '../api/tickets';
import {
    PRIORITY_LABELS,
    TICKET_PRIORITIES,
    isTicketPriority,
    type Ticket,
    type TicketPriority,
} from '../types/ticket';

const emit = defineEmits<{ created: [ticket: Ticket]; cancel: [] }>();

const form = reactive({
    subject: '',
    customer_name: '',
    customer_email: '',
    description: '',
    category: '',
    priority: 'medium' as TicketPriority,
});

const fieldErrors = ref<Record<string, string[]>>({});
const generalError = ref<string | null>(null);
const isSubmitting = ref(false);

function errorFor(field: string): string | null {
    return fieldErrors.value[field]?.[0] ?? null;
}

function clearError(field: string): void {
    if (!fieldErrors.value[field]) {
        return;
    }

    const nextErrors = { ...fieldErrors.value };
    delete nextErrors[field];
    fieldErrors.value = nextErrors;
}

function onPriorityChange(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;

    if (isTicketPriority(value)) {
        form.priority = value;
    }
}

async function submit(): Promise<void> {
    if (isSubmitting.value) {
        return;
    }

    isSubmitting.value = true;
    fieldErrors.value = {};
    generalError.value = null;

    try {
        const category = form.category.trim();

        const ticket = await createTicket({
            subject: form.subject.trim(),
            customer_name: form.customer_name.trim(),
            customer_email: form.customer_email.trim(),
            description: form.description.trim(),
            priority: form.priority,
            ...(category !== '' ? { category } : {}),
        });

        emit('created', ticket);
    } catch (caught) {
        const parsed = parseApiError(caught);
        fieldErrors.value = parsed.errors;
        generalError.value = Object.keys(parsed.errors).length === 0 ? parsed.message : null;
    } finally {
        isSubmitting.value = false;
    }
}
</script>

<template>
    <form class="form-card" novalidate @submit.prevent="submit">
        <h2>New ticket</h2>
        <p>Log a customer request. Required fields are validated by the SupportFlow API.</p>

        <div v-if="generalError" class="alert alert--error" role="alert">
            <p>{{ generalError }}</p>
        </div>

        <div class="form-grid">
            <div class="field field--full">
                <label for="ticket-subject">Subject</label>
                <input
                    id="ticket-subject"
                    v-model="form.subject"
                    type="text"
                    name="subject"
                    autocomplete="off"
                    placeholder="Short summary of the issue"
                    required
                    :class="{ 'is-invalid': errorFor('subject') }"
                    :aria-invalid="Boolean(errorFor('subject'))"
                    @input="clearError('subject')"
                />
                <p v-if="errorFor('subject')" class="field-error">{{ errorFor('subject') }}</p>
            </div>

            <div class="field">
                <label for="ticket-customer-name">Customer name</label>
                <input
                    id="ticket-customer-name"
                    v-model="form.customer_name"
                    type="text"
                    name="customer_name"
                    autocomplete="name"
                    placeholder="Full name"
                    required
                    :class="{ 'is-invalid': errorFor('customer_name') }"
                    :aria-invalid="Boolean(errorFor('customer_name'))"
                    @input="clearError('customer_name')"
                />
                <p v-if="errorFor('customer_name')" class="field-error">
                    {{ errorFor('customer_name') }}
                </p>
            </div>

            <div class="field">
                <label for="ticket-customer-email">Customer email</label>
                <input
                    id="ticket-customer-email"
                    v-model="form.customer_email"
                    type="email"
                    name="customer_email"
                    autocomplete="email"
                    placeholder="customer@example.com"
                    required
                    :class="{ 'is-invalid': errorFor('customer_email') }"
                    :aria-invalid="Boolean(errorFor('customer_email'))"
                    @input="clearError('customer_email')"
                />
                <p v-if="errorFor('customer_email')" class="field-error">
                    {{ errorFor('customer_email') }}
                </p>
            </div>

            <div class="field">
                <label for="ticket-category">Category</label>
                <input
                    id="ticket-category"
                    v-model="form.category"
                    type="text"
                    name="category"
                    autocomplete="off"
                    placeholder="billing, technical, account…"
                    :class="{ 'is-invalid': errorFor('category') }"
                    :aria-invalid="Boolean(errorFor('category'))"
                    @input="clearError('category')"
                />
                <p v-if="errorFor('category')" class="field-error">{{ errorFor('category') }}</p>
                <p v-else class="field-hint">Optional. Defaults to &ldquo;general&rdquo;.</p>
            </div>

            <div class="field">
                <label for="ticket-priority">Priority</label>
                <select
                    id="ticket-priority"
                    :value="form.priority"
                    name="priority"
                    :class="{ 'is-invalid': errorFor('priority') }"
                    :aria-invalid="Boolean(errorFor('priority'))"
                    @change="onPriorityChange"
                >
                    <option v-for="priority in TICKET_PRIORITIES" :key="priority" :value="priority">
                        {{ PRIORITY_LABELS[priority] }}
                    </option>
                </select>
                <p v-if="errorFor('priority')" class="field-error">{{ errorFor('priority') }}</p>
            </div>

            <div class="field field--full">
                <label for="ticket-description">Description</label>
                <textarea
                    id="ticket-description"
                    v-model="form.description"
                    name="description"
                    rows="4"
                    placeholder="What happened, and what does the customer need?"
                    required
                    :class="{ 'is-invalid': errorFor('description') }"
                    :aria-invalid="Boolean(errorFor('description'))"
                    @input="clearError('description')"
                ></textarea>
                <p v-if="errorFor('description')" class="field-error">
                    {{ errorFor('description') }}
                </p>
            </div>
        </div>

        <div class="form-actions">
            <button type="button" class="btn btn--ghost" :disabled="isSubmitting" @click="emit('cancel')">
                Cancel
            </button>
            <button type="submit" class="btn btn--primary" :disabled="isSubmitting">
                <span v-if="isSubmitting" class="spinner" aria-hidden="true"></span>
                {{ isSubmitting ? 'Creating…' : 'Create ticket' }}
            </button>
        </div>
    </form>
</template>
