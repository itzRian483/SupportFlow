import axios from 'axios';
import type { ApiErrorPayload } from '../types/ticket';

export interface ParsedApiError {
    message: string;
    errors: Record<string, string[]>;
    status: number | null;
}

/**
 * Turn any error thrown by the API layer into a predictable shape the UI can render.
 */
export function parseApiError(error: unknown): ParsedApiError {
    if (axios.isAxiosError<ApiErrorPayload>(error)) {
        const response = error.response;

        if (!response) {
            return {
                message:
                    'Could not reach the SupportFlow API. Make sure the Laravel server is running, then try again.',
                errors: {},
                status: null,
            };
        }

        const payload = response.data;
        const hasPayload = typeof payload === 'object' && payload !== null;

        return {
            message:
                hasPayload && typeof payload.message === 'string' && payload.message.length > 0
                    ? payload.message
                    : `The request failed (HTTP ${response.status}).`,
            errors:
                hasPayload && typeof payload.errors === 'object' && payload.errors !== null
                    ? payload.errors
                    : {},
            status: response.status,
        };
    }

    if (error instanceof Error && error.message.length > 0) {
        return { message: error.message, errors: {}, status: null };
    }

    return { message: 'Something went wrong. Please try again.', errors: {}, status: null };
}
