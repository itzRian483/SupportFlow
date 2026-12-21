<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'subject',
    'customer_name',
    'customer_email',
    'description',
    'category',
    'priority',
    'status',
])]
class Ticket extends Model
{
    /**
     * Allowed priority values. Keep in sync with the tickets migration.
     */
    public const PRIORITIES = ['low', 'medium', 'high'];

    /**
     * Allowed status values. Keep in sync with the tickets migration.
     */
    public const STATUSES = ['open', 'in_progress', 'resolved'];

    /**
     * Default values applied when a new ticket is created without them.
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'category' => 'general',
        'priority' => 'medium',
        'status' => 'open',
    ];
}
