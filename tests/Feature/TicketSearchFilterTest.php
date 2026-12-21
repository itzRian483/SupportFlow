<?php

namespace Tests\Feature;

use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketSearchFilterTest extends TestCase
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
            'status' => 'open',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function ticket(array $overrides = []): Ticket
    {
        return Ticket::create($this->payload($overrides));
    }

    public function test_searching_by_subject_is_case_insensitive(): void
    {
        $mobileLogin = $this->ticket([
            'subject' => 'Login issue on mobile app',
            'customer_name' => 'Alice Johnson',
            'customer_email' => 'alice@example.com',
            'description' => 'The login button does nothing.',
        ]);
        $this->ticket([
            'subject' => 'Invoice charged twice',
            'customer_name' => 'Bob Smith',
            'customer_email' => 'bob@example.com',
            'description' => 'My card was charged twice.',
        ]);
        $webLogin = $this->ticket([
            'subject' => 'Web LOGIN page is blank',
            'customer_name' => 'Carla Gomez',
            'customer_email' => 'carla@example.com',
            'description' => 'A blank screen appears.',
        ]);
        // The word "login" only appears in the description here, so search must ignore it.
        $this->ticket([
            'subject' => 'Dashboard is slow',
            'customer_name' => 'David Lee',
            'customer_email' => 'david@example.com',
            'description' => 'Everything is slow after login.',
        ]);

        $this->getJson('/api/tickets?search=login')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $webLogin->id)
            ->assertJsonPath('data.1.id', $mobileLogin->id);
    }

    public function test_searching_by_customer_name(): void
    {
        $this->ticket(['subject' => 'First ticket', 'customer_name' => 'Alice Johnson', 'customer_email' => 'alice@example.com']);
        $bob = $this->ticket(['subject' => 'Second ticket', 'customer_name' => 'Bob Smith', 'customer_email' => 'bob@example.com']);
        $this->ticket(['subject' => 'Third ticket', 'customer_name' => 'Carla Gomez', 'customer_email' => 'carla@example.com']);

        $this->getJson('/api/tickets?search=SMITH')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bob->id)
            ->assertJsonPath('data.0.customer_name', 'Bob Smith');
    }

    public function test_searching_by_customer_email(): void
    {
        $this->ticket(['subject' => 'First ticket', 'customer_name' => 'Alice Johnson', 'customer_email' => 'alice@example.com']);
        $carla = $this->ticket(['subject' => 'Second ticket', 'customer_name' => 'Carla Gomez', 'customer_email' => 'carla@example.com']);

        $this->getJson('/api/tickets?search=CARLA@EXAMPLE')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $carla->id)
            ->assertJsonPath('data.0.customer_email', 'carla@example.com');
    }

    public function test_filtering_by_status(): void
    {
        $open = $this->ticket(['subject' => 'Open ticket', 'status' => 'open']);
        $this->ticket(['subject' => 'In progress ticket', 'status' => 'in_progress']);
        $this->ticket(['subject' => 'Resolved ticket', 'status' => 'resolved']);

        $this->getJson('/api/tickets?status=open')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $open->id);
    }

    public function test_filtering_by_priority(): void
    {
        $this->ticket(['subject' => 'Low ticket', 'priority' => 'low']);
        $high = $this->ticket(['subject' => 'High ticket', 'priority' => 'high']);
        $this->ticket(['subject' => 'Medium ticket', 'priority' => 'medium']);

        $this->getJson('/api/tickets?priority=high')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $high->id);
    }

    public function test_filtering_by_category_is_case_insensitive(): void
    {
        $billing = $this->ticket(['subject' => 'Billing ticket', 'category' => 'billing']);
        $this->ticket(['subject' => 'Technical ticket', 'category' => 'technical']);
        $this->ticket(['subject' => 'Billing support ticket', 'category' => 'billing-support']);

        $this->getJson('/api/tickets?category=BILLING')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $billing->id)
            ->assertJsonPath('data.0.category', 'billing');
    }

    public function test_search_and_filters_can_be_combined(): void
    {
        $match = $this->ticket([
            'subject' => 'Invoice shows duplicate charge',
            'customer_name' => 'Alice Johnson',
            'customer_email' => 'alice@example.com',
            'category' => 'billing',
            'priority' => 'high',
            'status' => 'open',
        ]);
        // Each of these matches some criteria but not all of them.
        $this->ticket([
            'subject' => 'Invoice shows duplicate charge',
            'customer_name' => 'Bob Smith',
            'customer_email' => 'bob@example.com',
            'category' => 'billing',
            'priority' => 'low',
            'status' => 'open',
        ]);
        $this->ticket([
            'subject' => 'Invoice shows duplicate charge',
            'customer_name' => 'Carla Gomez',
            'customer_email' => 'carla@example.com',
            'category' => 'billing',
            'priority' => 'high',
            'status' => 'resolved',
        ]);
        $this->ticket([
            'subject' => 'Invoice shows duplicate charge',
            'customer_name' => 'David Lee',
            'customer_email' => 'david@example.com',
            'category' => 'account',
            'priority' => 'high',
            'status' => 'open',
        ]);
        $this->ticket([
            'subject' => 'Password reset missing',
            'customer_name' => 'Alice Johnson',
            'customer_email' => 'alice2@example.com',
            'category' => 'billing',
            'priority' => 'high',
            'status' => 'open',
        ]);

        $this->getJson('/api/tickets?search=invoice&status=open&priority=high&category=billing')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_invalid_filter_values_return_json_validation_errors(): void
    {
        $this->getJson('/api/tickets?status=closed&priority=urgent&search[]=login&category='.str_repeat('a', 256))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'priority', 'search', 'category'])
            ->assertJsonStructure(['message', 'errors']);

        $this->get('/api/tickets?status=closed', ['Accept' => 'text/html'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status'])
            ->assertJsonMissingPath('trace');
    }

    public function test_empty_filter_parameters_are_ignored(): void
    {
        $older = $this->ticket(['subject' => 'Older ticket']);
        $newer = $this->ticket(['subject' => 'Newer ticket']);

        $this->getJson('/api/tickets?search=&status=&priority=&category=')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_no_matching_tickets_returns_an_empty_data_array(): void
    {
        $this->ticket();

        $this->getJson('/api/tickets?search=does-not-exist')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }
}
