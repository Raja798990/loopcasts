<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'slug', 'level', 'duration_minutes', 'status', 'published_on', 'single_price_cents'])]
class Course extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_on' => 'date',
        ];
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class)->orderBy('position');
    }

    /**
     * Only courses that visitors may see. Draft and retired courses stay in
     * the database but never appear on the website or in the sitemap.
     */
    public function scopeLive(Builder $query): void
    {
        $query->where('status', 'live');
    }

    /** Courses with data a person still has to fill in (shown first in /admin). */
    public function scopeNeedsAttention(Builder $query): void
    {
        $query->where(fn ($q) => $q->whereNull('level')
            ->orWhereNull('duration_minutes')
            ->orWhereNull('single_price_cents'));
    }

    public function isLive(): bool
    {
        return $this->status === 'live';
    }

    /** "1 h 20 min", "45 min" or null when the duration is unknown. */
    public function durationLabel(): ?string
    {
        if ($this->duration_minutes === null) {
            return null;
        }

        $hours = intdiv($this->duration_minutes, 60);
        $minutes = $this->duration_minutes % 60;

        if ($hours === 0) {
            return "{$minutes} min";
        }

        return $minutes === 0 ? "{$hours} h" : "{$hours} h {$minutes} min";
    }

    /** "€ 39" (excl. VAT) or null when the course is only sold via a subscription. */
    public function priceLabel(): ?string
    {
        if ($this->single_price_cents === null) {
            return null;
        }

        $euros = $this->single_price_cents / 100;
        $decimals = $this->single_price_cents % 100 === 0 ? 0 : 2;

        return '€ '.number_format($euros, $decimals, ',', '.');
    }
}
