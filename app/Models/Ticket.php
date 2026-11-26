<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = ['workspace_id', 'requester', 'title', 'description', 'priority', 'status'];

    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class);
    }
}
