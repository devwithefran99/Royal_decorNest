<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line in a ticket's history. Written only by SupportTicket; never changed. */
class SupportTicketNote extends Model
{
    public const NOTE = 'note';

    public const SOLVED = 'solved';

    public const REOPENED = 'reopened';

    protected $fillable = ['type', 'text', 'admin_id'];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
