export const TICKET_STATUSES = ['open', 'in_progress', 'resolved'] as const;

export type TicketStatus = (typeof TICKET_STATUSES)[number];

export const TICKET_PRIORITIES = ['low', 'medium', 'high'] as const;

export type TicketPriority = (typeof TICKET_PRIORITIES)[number];

export const STATUS_LABELS: Record<TicketStatus, string> = {
    open: 'Open',
    in_progress: 'In Progress',
    resolved: 'Resolved',
};

export const PRIORITY_LABELS: Record<TicketPriority, string> = {
    low: 'Low',
    medium: 'Medium',
    high: 'High',
};

export function isTicketStatus(value: string): value is TicketStatus {
    return (TICKET_STATUSES as readonly string[]).includes(value);
}

export function isTicketPriority(value: string): value is TicketPriority {
    return (TICKET_PRIORITIES as readonly string[]).includes(value);
}

export interface Ticket {
    id: number;
    subject: string;
    customer_name: string;
    customer_email: string;
    description: string;
    category: string;
    priority: TicketPriority;
    status: TicketStatus;
    created_at: string;
    updated_at: string;
}

export interface TicketSummary {
    summary: string;
}

export interface TicketCreatePayload {
    subject: string;
    customer_name: string;
    customer_email: string;
    description: string;
    category?: string;
    priority?: TicketPriority;
}

export interface TicketUpdatePayload {
    subject?: string;
    customer_name?: string;
    customer_email?: string;
    description?: string;
    category?: string;
    priority?: TicketPriority;
    status?: TicketStatus;
}

export interface TicketFilters {
    search: string;
    status: TicketStatus | '';
    priority: TicketPriority | '';
    category: string;
}

export interface DashboardStats {
    open_tickets: number;
    in_progress_tickets: number;
    resolved_tickets: number;
    total_tickets: number;
}

export interface ApiDataResponse<T> {
    data: T;
}

export interface ApiMessageResponse {
    message: string;
}

export interface ApiErrorPayload {
    message?: string;
    errors?: Record<string, string[]>;
}
