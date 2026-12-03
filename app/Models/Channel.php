<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Channel extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'name',
        'type',
        'connection_mode',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function isSimulation(): bool
    {
        return $this->connection_mode === 'simulation';
    }

    public function getIconAttribute(): string
    {
        return match ($this->type) {
            'whatsapp' => 'whatsapp',
            'instagram' => 'instagram',
            'website' => 'globe',
            default => 'chat-bubble',
        };
    }
}
