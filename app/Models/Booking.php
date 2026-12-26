<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Models\Concerns\NotifiesPeople;
use App\Notifications\BookingCancelledByTraveler;
use App\Notifications\BookingStatusChanged;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A booking request sent from a tour package page. The team confirms it by phone or email.
 */
#[Fillable([
    'reference', 'tour_package_id', 'package_title', 'user_id', 'name', 'email', 'phone',
    'travel_date', 'adults', 'children', 'infants', 'unit_price', 'child_unit_price', 'estimated_total',
    'note', 'status', 'ip_address',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory, NotifiesPeople;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Give every booking a short reference the traveler can quote, e.g. "FNF-7K2Q9X".
     */
    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            if (blank($booking->reference)) {
                do {
                    $reference = 'FNF-'.Str::upper(Str::random(6));
                } while (static::query()->where('reference', $reference)->exists());

                $booking->reference = $reference;
            }
        });
    }

    /**
     * @return BelongsTo<TourPackage, $this>
     */
    public function tourPackage(): BelongsTo
    {
        return $this->belongsTo(TourPackage::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The team's follow-up notes, newest first.
     *
     * @return HasMany<BookingNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(BookingNote::class)->latest()->latest('id');
    }

    /**
     * Whether the team has not decided on this request yet.
     */
    public function isOpen(): bool
    {
        return in_array($this->status, BookingStatus::open(), true);
    }

    /**
     * Cancel the request for the traveler and tell the admins. False when the team
     * has already confirmed or cancelled it, even a moment ago.
     */
    public function cancelByTraveler(): bool
    {
        $cancelled = static::query()
            ->whereKey($this->id)
            ->open()
            ->update(['status' => BookingStatus::Cancelled]);

        $this->refresh();

        if ($cancelled === 0) {
            return false;
        }

        $this->notifyAdmins(new BookingCancelledByTraveler($this));

        return true;
    }

    /**
     * Move the booking to a new status. When it becomes confirmed or cancelled,
     * the traveler is told in their panel and by email.
     */
    public function changeStatus(BookingStatus $status): void
    {
        $previous = $this->status;

        $this->update(['status' => $status]);

        if ($status !== $previous && ! in_array($status, BookingStatus::open(), true)) {
            $this->notifyTraveler(new BookingStatusChanged($this));
        }
    }

    /**
     * Everyone travelling, infants included.
     */
    public function travelerCount(): int
    {
        return $this->adults + $this->children + $this->infants;
    }

    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', BookingStatus::Pending);
    }

    /**
     * Requests the team has not decided on yet.
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', BookingStatus::open());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'travel_date' => 'date',
            'adults' => 'integer',
            'children' => 'integer',
            'infants' => 'integer',
            'unit_price' => 'integer',
            'child_unit_price' => 'integer',
            'estimated_total' => 'integer',
        ];
    }
}
