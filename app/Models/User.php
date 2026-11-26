<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'company', 'vat_number', 'country', 'legacy_md5'])]
#[Hidden(['password', 'legacy_md5', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_admin' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The subscription that gives access to all courses today, if any.
     * "active" alone is not enough: the old data had active rows that had already ended.
     * "pending_removal" still counts: the customer keeps access until staff approve the removal.
     */
    public function currentSubscription(): ?Subscription
    {
        $today = now()->toDateString();

        return $this->subscriptions()
            ->with('product')
            ->where(fn ($query) => $query
                ->where(fn ($running) => $running
                    ->where('status', 'active')
                    ->whereDate('starts_on', '<=', $today)
                    ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today)))
                ->orWhere('status', 'pending_removal'))
            ->orderByRaw('ends_on is null desc')
            ->orderByDesc('ends_on')
            ->first();
    }

    /** The one access rule: a running subscription, or this course bought on its own. */
    public function canWatch(Course $course): bool
    {
        return $this->currentSubscription() !== null
            || in_array($course->id, $this->boughtCourseIds(), true);
    }

    /** Course ids bought one by one with a paid order. */
    public function boughtCourseIds(): array
    {
        return $this->orders()
            ->where('status', 'paid')
            ->whereNotNull('course_id')
            ->pluck('course_id')
            ->unique()
            ->values()
            ->all();
    }
}
