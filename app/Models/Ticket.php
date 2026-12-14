<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = [
        'title',
        'description',
        'category',
        'requester_name',
        'assigned_to',
        'status',
        'priority',
    ];

    public function statusHistories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)
            ->orderByDesc('changed_at')
            ->orderByDesc('id');
    }
}
