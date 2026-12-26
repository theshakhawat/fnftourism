<?php

namespace App\Models;

use Database\Factories\BookingNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A follow-up note the team keeps on a booking request, e.g. "Called, will decide tomorrow".
 * Only admins see it.
 */
#[Fillable(['user_id', 'body'])]
class BookingNote extends Model
{
    /** @use HasFactory<BookingNoteFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * The admin who wrote the note; null when that account was deleted.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
