<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'conversation_id',
        'sender_type',
        'sender_user_id',
        'body',
        'message_type',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(function (Message $message) {
            Conversation::clearDashboardCache($message->organization_id);
        });
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function senderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function isCustomer(): bool
    {
        return $this->sender_type === 'customer';
    }

    public function isAgent(): bool
    {
        return $this->sender_type === 'agent';
    }

    public function isInternalNote(): bool
    {
        return $this->sender_type === 'internal_note';
    }

    public function isSystem(): bool
    {
        return $this->sender_type === 'system';
    }
}
