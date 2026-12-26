<?php

namespace App\Models;

use Database\Factories\VisaApplicantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One traveler on a visa application, with the documents uploaded for them.
 * Position 1 is the person who applied (the application's contact).
 */
#[Fillable(['position', 'name', 'email', 'phone'])]
class VisaApplicant extends Model
{
    /** @use HasFactory<VisaApplicantFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<VisaApplication, $this>
     */
    public function visaApplication(): BelongsTo
    {
        return $this->belongsTo(VisaApplication::class);
    }

    /**
     * @return HasMany<VisaApplicationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(VisaApplicationDocument::class)->orderBy('id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }
}
