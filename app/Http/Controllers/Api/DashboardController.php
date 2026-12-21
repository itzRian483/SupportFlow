<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Return live ticket counts grouped by status.
     */
    public function stats(): JsonResponse
    {
        $counts = Ticket::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $open = (int) ($counts['open'] ?? 0);
        $inProgress = (int) ($counts['in_progress'] ?? 0);
        $resolved = (int) ($counts['resolved'] ?? 0);

        return response()->json([
            'data' => [
                'open_tickets' => $open,
                'in_progress_tickets' => $inProgress,
                'resolved_tickets' => $resolved,
                'total_tickets' => $open + $inProgress + $resolved,
            ],
        ]);
    }
}
