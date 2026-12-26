<?php

namespace App\Models;

use App\Enums\VisaApplicationStatus;
use App\Models\Concerns\HasOnlinePayments;
use App\Models\Concerns\NotifiesPeople;
use App\Notifications\VisaApplicationStatusChanged;
use Database\Factories\VisaApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A visa application sent from a visa page, with the documents the traveler uploaded.
 */
#[Fillable([
    'reference', 'visa_id', 'visa_name', 'user_id', 'name', 'email', 'phone',
    'travelers', 'unit_price', 'total_amount', 'paid_at', 'travel_date', 'message', 'status', 'ip_address',
])]
class VisaApplication extends Model
{
    /** @use HasFactory<VisaApplicationFactory> */
    use HasFactory, HasOnlinePayments, NotifiesPeople;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Give every application a short reference, e.g. "VISA-7K2Q9X", and remove its files with it.
     */
    protected static function booted(): void
    {
        static::creating(function (VisaApplication $application): void {
            if (blank($application->reference)) {
                do {
                    $reference = 'VISA-'.Str::upper(Str::random(6));
                } while (static::query()->where('reference', $reference)->exists());

                $application->reference = $reference;
            }
        });

        static::deleting(function (VisaApplication $application): void {
            $application->documents()->get()->each->delete();
            Storage::disk(VisaApplicationDocument::DISK)->deleteDirectory($application->documentFolder());
        });
    }

    /**
     * Folder on the private disk holding this application's files.
     */
    public function documentFolder(): string
    {
        return "visa-applications/{$this->reference}";
    }

    /**
     * @return BelongsTo<Visa, $this>
     */
    public function visa(): BelongsTo
    {
        return $this->belongsTo(Visa::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<VisaApplicationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(VisaApplicationDocument::class)->orderBy('id');
    }

    /**
     * Every traveler on the application, the person who applied first.
     *
     * @return HasMany<VisaApplicant, $this>
     */
    public function applicants(): HasMany
    {
        return $this->hasMany(VisaApplicant::class)->orderBy('position');
    }

    /**
     * The amount to pay online: the visa price for every traveler.
     */
    public function paymentAmount(): int
    {
        return $this->total_amount;
    }

    /**
     * What is being paid for, as shown on the SSLCommerz page.
     */
    public function paymentDescription(): string
    {
        return "{$this->visa_name} visa processing";
    }

    /**
     * The traveler's page for this application.
     */
    public function paymentPageUrl(): string
    {
        return route('user.visa-applications.show', $this);
    }

    /**
     * Paying sends the application to the team to work on.
     */
    public function recordPayment(): void
    {
        $this->changeStatus(
            $this->status === VisaApplicationStatus::Pending ? VisaApplicationStatus::Processing : $this->status,
            ['paid_at' => now()],
        );
    }

    /**
     * Move the application to a new status. When processing starts, or the visa is
     * approved or rejected, the traveler is told in their panel and by email.
     *
     * @param  array<string, mixed>  $attributes  other columns to save with it
     */
    public function changeStatus(VisaApplicationStatus $status, array $attributes = []): void
    {
        $previous = $this->status;

        $this->update([...$attributes, 'status' => $status]);

        if ($status !== $previous && in_array($status, VisaApplicationStatusChanged::announcedStatuses(), true)) {
            $this->notifyTraveler(new VisaApplicationStatusChanged($this));
        }
    }

    /**
     * Rejected applications cannot be paid.
     */
    protected function isOpenForPayment(): bool
    {
        return $this->status !== VisaApplicationStatus::Rejected;
    }

    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', VisaApplicationStatus::Pending);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VisaApplicationStatus::class,
            'travel_date' => 'date',
            'travelers' => 'integer',
            'unit_price' => 'integer',
            'total_amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }
}
