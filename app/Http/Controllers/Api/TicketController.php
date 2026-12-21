<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TicketController extends Controller
{
    /**
     * Return tickets, newest first, with optional search and filters.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', Rule::in(Ticket::STATUSES)],
            'priority' => ['sometimes', 'nullable', Rule::in(Ticket::PRIORITIES)],
            'category' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $query = Ticket::query();

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            // SQLite's LIKE is case-insensitive for ASCII text, so whereLike() needs no extra lower().
            $query->where(function (Builder $query) use ($search) {
                $query->whereLike('subject', "%{$search}%")
                    ->orWhereLike('customer_name', "%{$search}%")
                    ->orWhereLike('customer_email', "%{$search}%");
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        $category = trim((string) ($filters['category'] ?? ''));

        if ($category !== '') {
            // Exact, case-insensitive match; LIKE without wildcards is case-insensitive in SQLite.
            $query->whereLike('category', $category);
        }

        return response()->json(['data' => $query->latest('id')->get()]);
    }

    /**
     * Create a new ticket.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['sometimes', 'string', 'max:255'],
            'priority' => ['sometimes', Rule::in(Ticket::PRIORITIES)],
            'status' => ['sometimes', Rule::in(Ticket::STATUSES)],
        ]);

        $ticket = Ticket::create($validated);

        return response()
            ->json(['data' => $ticket], 201)
            ->header('Location', route('tickets.show', $ticket));
    }

    /**
     * Return one ticket.
     */
    public function show(Ticket $ticket): JsonResponse
    {
        return response()->json(['data' => $ticket]);
    }

    /**
     * Update any of a ticket's editable fields. At least one field is required.
     */
    public function update(Request $request, Ticket $ticket): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['sometimes', 'required', 'string', 'max:255'],
            'customer_name' => ['sometimes', 'required', 'string', 'max:255'],
            'customer_email' => ['sometimes', 'required', 'email', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
            'category' => ['sometimes', 'required', 'string', 'max:255'],
            'priority' => ['sometimes', 'required', Rule::in(Ticket::PRIORITIES)],
            'status' => ['sometimes', 'required', Rule::in(Ticket::STATUSES)],
        ]);

        // "sometimes" lets every field be optional, so an empty (or unknown-only) body passes
        // validation. Reject it explicitly instead of silently returning the unchanged ticket.
        if ($validated === []) {
            throw ValidationException::withMessages([
                'ticket' => ['At least one field must be provided to update the ticket.'],
            ]);
        }

        $ticket->update($validated);

        return response()->json(['data' => $ticket->fresh()]);
    }

    /**
     * Delete a ticket.
     */
    public function destroy(Ticket $ticket): JsonResponse
    {
        $ticket->delete();

        return response()->json(['message' => 'Ticket deleted successfully.']);
    }
}
