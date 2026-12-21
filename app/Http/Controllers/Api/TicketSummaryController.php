<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\TicketSummaryException;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\Ai\TicketSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class TicketSummaryController extends Controller
{
    public function __invoke(Ticket $ticket, TicketSummaryService $summaryService): JsonResponse
    {
        if (trim($ticket->description) === '') {
            throw ValidationException::withMessages([
                'description' => ['The ticket description is required to generate an AI summary.'],
            ]);
        }

        try {
            $summary = $summaryService->summarize($ticket);
        } catch (TicketSummaryException $exception) {
            return response()->json(['message' => $exception->getMessage()], $exception->status);
        }

        return response()->json([
            'data' => [
                'summary' => $summary,
            ],
        ]);
    }
}
