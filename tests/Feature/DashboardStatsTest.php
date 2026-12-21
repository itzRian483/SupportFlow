<?php

namespace Tests\Feature;

use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'subject' => 'Sample ticket',
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
            'description' => 'A sample support request.',
            'category' => 'general',
            'priority' => 'medium',
        ], $overrides);
    }

    public function test_dashboard_stats_are_zero_when_there_are_no_tickets(): void
    {
        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'open_tickets' => 0,
                    'in_progress_tickets' => 0,
                    'resolved_tickets' => 0,
                    'total_tickets' => 0,
                ],
            ]);
    }

    public function test_dashboard_stats_match_actual_ticket_records(): void
    {
        Ticket::create($this->payload(['subject' => 'Open 1', 'status' => 'open']));
        Ticket::create($this->payload(['subject' => 'Open 2', 'status' => 'open']));
        Ticket::create($this->payload(['subject' => 'In progress 1', 'status' => 'in_progress']));
        Ticket::create($this->payload(['subject' => 'Resolved 1', 'status' => 'resolved']));
        Ticket::create($this->payload(['subject' => 'Resolved 2', 'status' => 'resolved']));

        $expected = [
            'open_tickets' => 2,
            'in_progress_tickets' => 1,
            'resolved_tickets' => 2,
            'total_tickets' => 5,
        ];

        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertExactJson(['data' => $expected]);

        // Independently confirm each number against the database.
        $this->assertSame($expected['open_tickets'], Ticket::where('status', 'open')->count());
        $this->assertSame($expected['in_progress_tickets'], Ticket::where('status', 'in_progress')->count());
        $this->assertSame($expected['resolved_tickets'], Ticket::where('status', 'resolved')->count());
        $this->assertSame($expected['total_tickets'], Ticket::count());
    }

    public function test_dashboard_stats_update_after_a_ticket_is_updated_or_deleted(): void
    {
        $ticket = Ticket::create($this->payload(['status' => 'open']));

        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('data.open_tickets', 1)
            ->assertJsonPath('data.total_tickets', 1);

        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'resolved'])->assertOk();

        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'open_tickets' => 0,
                    'in_progress_tickets' => 0,
                    'resolved_tickets' => 1,
                    'total_tickets' => 1,
                ],
            ]);

        $this->deleteJson("/api/tickets/{$ticket->id}")->assertOk();

        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'open_tickets' => 0,
                    'in_progress_tickets' => 0,
                    'resolved_tickets' => 0,
                    'total_tickets' => 0,
                ],
            ]);
    }
}
