import { apiClient } from './client';
import type {
    ApiDataResponse,
    ApiMessageResponse,
    DashboardStats,
    Ticket,
    TicketCreatePayload,
    TicketFilters,
    TicketSummary,
    TicketUpdatePayload,
} from '../types/ticket';

const EMPTY_FILTERS: TicketFilters = {
    search: '',
    status: '',
    priority: '',
    category: '',
};

export async function fetchTickets(filters: TicketFilters = EMPTY_FILTERS): Promise<Ticket[]> {
    const params: Record<string, string> = {};
    const search = filters.search.trim();
    const category = filters.category.trim();

    if (search !== '') {
        params.search = search;
    }

    if (filters.status !== '') {
        params.status = filters.status;
    }

    if (filters.priority !== '') {
        params.priority = filters.priority;
    }

    if (category !== '') {
        params.category = category;
    }

    const response = await apiClient.get<ApiDataResponse<Ticket[]>>('/tickets', { params });

    return response.data.data;
}

export async function fetchTicket(id: number): Promise<Ticket> {
    const response = await apiClient.get<ApiDataResponse<Ticket>>(`/tickets/${id}`);

    return response.data.data;
}

export async function createTicket(payload: TicketCreatePayload): Promise<Ticket> {
    const response = await apiClient.post<ApiDataResponse<Ticket>>('/tickets', payload);

    return response.data.data;
}

export async function updateTicket(id: number, payload: TicketUpdatePayload): Promise<Ticket> {
    const response = await apiClient.patch<ApiDataResponse<Ticket>>(`/tickets/${id}`, payload);

    return response.data.data;
}

export async function deleteTicket(id: number): Promise<string> {
    const response = await apiClient.delete<ApiMessageResponse>(`/tickets/${id}`);

    return response.data.message;
}

export async function generateTicketSummary(id: number): Promise<TicketSummary> {
    const response = await apiClient.post<ApiDataResponse<TicketSummary>>(`/tickets/${id}/summary`);

    return response.data.data;
}

export async function fetchDashboardStats(): Promise<DashboardStats> {
    const response = await apiClient.get<ApiDataResponse<DashboardStats>>('/dashboard/stats');

    return response.data.data;
}
