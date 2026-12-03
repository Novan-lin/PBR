<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'branch_id',
        'contact_id',
        'channel_id',
        'assigned_to',
        'subject',
        'status',
        'priority',
        'last_message_at',
        'first_response_at',
        'resolved_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'first_response_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(function (Conversation $conversation) {
            self::clearDashboardCache($conversation->organization_id);
        });

        static::deleted(function (Conversation $conversation) {
            self::clearDashboardCache($conversation->organization_id);
        });
    }

    public static function clearDashboardCache(?int $organizationId): void
    {
        if ($organizationId) {
            Cache::put("org_{$organizationId}_cache_version", microtime(true), now()->addDays(7));
        }
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('sent_at', 'asc');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany('sent_at');
    }

    /**
     * Scope query to visible conversations for a given user.
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        $query->where('organization_id', $user->organization_id);

        if ($user->isOwner()) {
            return $query;
        }

        if ($user->isBranchManager()) {
            return $query->where('branch_id', $user->branch_id);
        }

        // Agent: conversations assigned to agent, OR unassigned in agent's branch
        return $query->where('branch_id', $user->branch_id)
            ->where(function (Builder $q) use ($user) {
                $q->where('assigned_to', $user->id)
                    ->orWhereNull('assigned_to');
            });
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'open' => 'Terbuka',
            'pending' => 'Menunggu',
            'resolved' => 'Selesai',
            default => ucfirst($this->status),
        };
    }

    public function getPriorityLabelAttribute(): string
    {
        return match ($this->priority) {
            'urgent' => 'Mendesak',
            'high' => 'Tinggi',
            'normal' => 'Normal',
            'low' => 'Rendah',
            default => ucfirst($this->priority),
        };
    }
}
