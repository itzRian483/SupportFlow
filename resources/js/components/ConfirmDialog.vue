<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        title: string;
        message: string;
        confirmLabel?: string;
        busyLabel?: string;
        busy?: boolean;
        error?: string | null;
    }>(),
    {
        confirmLabel: 'Confirm',
        busyLabel: 'Working…',
        busy: false,
        error: null,
    },
);

const emit = defineEmits<{ confirm: []; cancel: [] }>();

const cancelButton = ref<HTMLButtonElement | null>(null);

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && !props.busy) {
        emit('cancel');
    }
}

onMounted(() => {
    document.addEventListener('keydown', onKeydown);
    cancelButton.value?.focus();
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div class="dialog-backdrop" @click.self="!busy && emit('cancel')">
        <div
            class="dialog"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="confirm-dialog-title"
            aria-describedby="confirm-dialog-message"
        >
            <h2 id="confirm-dialog-title">{{ title }}</h2>
            <p id="confirm-dialog-message">{{ message }}</p>

            <div v-if="error" class="alert alert--error" role="alert">
                <p>{{ error }}</p>
            </div>

            <div class="dialog-actions">
                <button
                    ref="cancelButton"
                    type="button"
                    class="btn btn--secondary"
                    :disabled="busy"
                    @click="emit('cancel')"
                >
                    Cancel
                </button>
                <button type="button" class="btn btn--danger" :disabled="busy" @click="emit('confirm')">
                    <span v-if="busy" class="spinner" aria-hidden="true"></span>
                    {{ busy ? busyLabel : confirmLabel }}
                </button>
            </div>
        </div>
    </div>
</template>
