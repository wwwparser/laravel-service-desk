<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketEvent extends Model
{
    public const UPDATED_AT = null;
    protected $fillable = ['actor', 'message'];
}
