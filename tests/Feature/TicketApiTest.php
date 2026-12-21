<?php

namespace Tests\Feature;

use App\Models\Ticket;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TicketApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'subject' => 'Cannot reset my password',
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
            'description' => 'I requested a reset email but it never arrived.',
            'category' => 'account',
            'priority' => 'high',
        ], $overrides);
    }

    public function test_listing_tickets_returns_an_empty_data_array_when_there_are_none(): void
    {
        $this->getJson('/api/tickets')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_listing_tickets_returns_newest_tickets_first(): void
    {
        $older = Ticket::create($this->payload(['subject' => 'Older ticket']));
        $newer = Ticket::create($this->payload(['subject' => 'Newer ticket']));

        $this->getJson('/api/tickets')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_a_ticket_can_be_created_and_defaults_are_applied(): void
    {
        $payload = $this->payload();
        unset($payload['category'], $payload['priority']);

        $response = $this->postJson('/api/tickets', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.subject', 'Cannot reset my password')
            ->assertJsonPath('data.category', 'general')
            ->assertJsonPath('data.priority', 'medium')
            ->assertJsonPath('data.status', 'open');

        $id = $response->json('data.id');
        $response->assertHeader('Location', url("/api/tickets/{$id}"));

        $this->assertDatabaseHas('tickets', [
            'id' => $id,
            'customer_email' => 'jane@example.com',
            'category' => 'general',
            'priority' => 'medium',
            'status' => 'open',
        ]);
    }

    public function test_a_ticket_can_be_created_with_explicit_category_priority_and_status(): void
    {
        $this->postJson('/api/tickets', $this->payload([
            'category' => 'billing',
            'priority' => 'low',
            'status' => 'in_progress',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.category', 'billing')
            ->assertJsonPath('data.priority', 'low')
            ->assertJsonPath('data.status', 'in_progress');
    }

    public function test_creating_a_ticket_requires_the_mandatory_fields(): void
    {
        $this->postJson('/api/tickets', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['subject', 'customer_name', 'customer_email', 'description'])
            ->assertJsonMissingValidationErrors(['category', 'priority', 'status']);
    }

    public function test_creating_a_ticket_validates_formats_and_allowed_values(): void
    {
        $this->postJson('/api/tickets', $this->payload([
            'customer_email' => 'not-an-email',
            'category' => str_repeat('a', 256),
            'priority' => 'urgent',
            'status' => 'closed',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_email', 'category', 'priority', 'status']);
    }

    public function test_api_validation_errors_are_json_even_without_an_accept_header(): void
    {
        $this->post('/api/tickets', [], ['Accept' => 'text/html'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['subject', 'customer_name', 'customer_email', 'description']);
    }

    public function test_a_single_ticket_can_be_viewed(): void
    {
        $ticket = Ticket::create($this->payload());

        $this->getJson("/api/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $ticket->id)
            ->assertJsonPath('data.subject', 'Cannot reset my password')
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'subject',
                    'customer_name',
                    'customer_email',
                    'description',
                    'category',
                    'priority',
                    'status',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_viewing_a_missing_ticket_returns_a_json_404(): void
    {
        $this->getJson('/api/tickets/99999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ticket not found.']);
    }

    public function test_viewing_a_ticket_with_a_non_numeric_id_returns_a_json_404(): void
    {
        $this->get('/api/tickets/not-a-number', ['Accept' => 'text/html'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ticket not found.']);
    }

    public function test_a_ticket_status_can_be_updated(): void
    {
        $ticket = Ticket::create($this->payload(['priority' => 'high']));

        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'in_progress'])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.priority', 'high');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => 'in_progress',
            'priority' => 'high',
        ]);
    }

    public function test_a_ticket_priority_can_be_updated(): void
    {
        $ticket = Ticket::create($this->payload(['priority' => 'low']));

        $this->patchJson("/api/tickets/{$ticket->id}", ['priority' => 'medium'])
            ->assertOk()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.priority', 'medium');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => 'open',
            'priority' => 'medium',
        ]);
    }

    public function test_status_and_priority_can_be_updated_together(): void
    {
        $ticket = Ticket::create($this->payload());

        $this->patchJson("/api/tickets/{$ticket->id}", [
            'status' => 'resolved',
            'priority' => 'low',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.priority', 'low');
    }

    public function test_updating_a_ticket_rejects_an_empty_update_request(): void
    {
        $ticket = Ticket::create($this->payload());

        $this->patchJson("/api/tickets/{$ticket->id}", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ticket']);

        $this->patchJson("/api/tickets/{$ticket->id}", ['unrelated' => 'ignored'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ticket']);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'subject' => 'Cannot reset my password',
            'status' => 'open',
        ]);
    }

    public function test_updating_ticket_subject_and_description(): void
    {
        $ticket = Ticket::create($this->payload());

        $this->patchJson("/api/tickets/{$ticket->id}", [
            'subject' => 'Password reset email still missing',
            'description' => 'I checked my spam folder and tried a second email address.',
        ])
            ->assertOk()
            ->assertJsonPath('data.subject', 'Password reset email still missing')
            ->assertJsonPath('data.description', 'I checked my spam folder and tried a second email address.')
            ->assertJsonPath('data.customer_name', 'Jane Doe')
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.priority', 'high');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'subject' => 'Password reset email still missing',
            'description' => 'I checked my spam folder and tried a second email address.',
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
            'category' => 'account',
        ]);
    }

    public function test_updating_ticket_customer_information(): void
    {
        $ticket = Ticket::create($this->payload());

        $this->patchJson("/api/tickets/{$ticket->id}", [
            'customer_name' => 'Janet Doe',
            'customer_email' => 'janet@example.com',
        ])
            ->assertOk()
            ->assertJsonPath('data.customer_name', 'Janet Doe')
            ->assertJsonPath('data.customer_email', 'janet@example.com')
            ->assertJsonPath('data.subject', 'Cannot reset my password');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'customer_name' => 'Janet Doe',
            'customer_email' => 'janet@example.com',
        ]);
    }

    public function test_updating_ticket_category(): void
    {
        $ticket = Ticket::create($this->payload(['category' => 'account']));

        $this->patchJson("/api/tickets/{$ticket->id}", ['category' => 'billing'])
            ->assertOk()
            ->assertJsonPath('data.category', 'billing')
            ->assertJsonPath('data.status', 'open');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'category' => 'billing',
        ]);
    }

    public function test_all_editable_ticket_fields_can_be_updated_together(): void
    {
        $ticket = Ticket::create($this->payload());

        $this->patchJson("/api/tickets/{$ticket->id}", [
            'subject' => 'Updated subject',
            'customer_name' => 'Janet Doe',
            'customer_email' => 'janet@example.com',
            'description' => 'Updated description.',
            'category' => 'billing',
            'priority' => 'low',
            'status' => 'resolved',
        ])
            ->assertOk()
            ->assertJsonPath('data.subject', 'Updated subject')
            ->assertJsonPath('data.customer_name', 'Janet Doe')
            ->assertJsonPath('data.customer_email', 'janet@example.com')
            ->assertJsonPath('data.description', 'Updated description.')
            ->assertJsonPath('data.category', 'billing')
            ->assertJsonPath('data.priority', 'low')
            ->assertJsonPath('data.status', 'resolved');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'subject' => 'Updated subject',
            'customer_name' => 'Janet Doe',
            'customer_email' => 'janet@example.com',
            'description' => 'Updated description.',
            'category' => 'billing',
            'priority' => 'low',
            'status' => 'resolved',
        ]);
    }

    public function test_updating_a_ticket_rejects_invalid_editable_field_values(): void
    {
        $ticket = Ticket::create($this->payload());

        $this->patchJson("/api/tickets/{$ticket->id}", [
            'subject' => str_repeat('a', 256),
            'customer_name' => '',
            'customer_email' => 'not-an-email',
            'description' => '',
            'category' => str_repeat('b', 256),
            'priority' => 'urgent',
            'status' => 'closed',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'subject',
                'customer_name',
                'customer_email',
                'description',
                'category',
                'priority',
                'status',
            ]);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'subject' => 'Cannot reset my password',
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
            'description' => 'I requested a reset email but it never arrived.',
            'category' => 'account',
            'priority' => 'high',
            'status' => 'open',
        ]);
    }

    public function test_updating_a_ticket_rejects_invalid_values(): void
    {
        $ticket = Ticket::create($this->payload());

        $this->patchJson("/api/tickets/{$ticket->id}", [
            'status' => 'closed',
            'priority' => 'urgent',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'priority']);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => 'open',
            'priority' => 'high',
        ]);
    }

    public function test_updating_a_missing_ticket_returns_a_json_404(): void
    {
        $this->patchJson('/api/tickets/99999', ['status' => 'resolved'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ticket not found.']);
    }

    public function test_a_ticket_can_be_deleted(): void
    {
        $ticket = Ticket::create($this->payload());

        $this->deleteJson("/api/tickets/{$ticket->id}")
            ->assertOk()
            ->assertExactJson(['message' => 'Ticket deleted successfully.']);

        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);

        $this->getJson("/api/tickets/{$ticket->id}")
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ticket not found.']);
    }

    public function test_deleting_a_missing_ticket_returns_a_json_404(): void
    {
        $this->deleteJson('/api/tickets/99999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ticket not found.']);
    }

    public function test_database_rejects_an_invalid_priority_value(): void
    {
        $this->expectException(QueryException::class);

        DB::table('tickets')->insert($this->rawRow(['priority' => 'urgent']));
    }

    public function test_database_rejects_an_invalid_status_value(): void
    {
        $this->expectException(QueryException::class);

        DB::table('tickets')->insert($this->rawRow(['status' => 'closed']));
    }

    public function test_unknown_api_routes_return_clean_json_errors(): void
    {
        $this->get('/api/does-not-exist', ['Accept' => 'text/html'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'The route api/does-not-exist could not be found.']);
    }

    public function test_unsupported_api_methods_return_clean_json_errors(): void
    {
        $ticket = Ticket::create($this->payload());

        $this->putJson("/api/tickets/{$ticket->id}", ['status' => 'resolved'])
            ->assertStatus(405)
            ->assertJsonStructure(['message'])
            ->assertJsonMissingPath('trace');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function rawRow(array $overrides = []): array
    {
        return array_merge([
            'subject' => 'Direct database insert',
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
            'description' => 'Bypasses the model and API validation.',
            'category' => 'general',
            'priority' => 'medium',
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);
    }
}
