<?php

namespace App\Domains\Orders\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderEscalation extends Model
{
    protected $fillable = [
        'order_id',
        'reason',
        'priority',
        'status',
        'description',
        'assigned_to',
        'created_by',
        'resolution_notes',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function priorityColor(): string
    {
        return match($this->priority) {
            'critical' => 'danger',
            'high'     => 'warning',
            'medium'   => 'info',
            'low'      => 'gray',
            default    => 'gray',
        };
    }

    public function statusColor(): string
    {
        return match($this->status) {
            'open'        => 'danger',
            'in_progress' => 'warning',
            'resolved'    => 'success',
            'closed'      => 'gray',
            default       => 'gray',
        };
    }
}
