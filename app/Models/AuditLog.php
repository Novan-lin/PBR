<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'actor_user_id',
        'entity_type',
        'entity_id',
        'action',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * Helper to log operational actions.
     */
    public static function record(
        int $organizationId,
        ?int $actorUserId,
        string $entityType,
        int $entityId,
        string $action,
        ?array $metadata = null
    ): self {
        return self::create([
            'organization_id' => $organizationId,
            'actor_user_id' => $actorUserId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'metadata' => $metadata,
        ]);
    }
}
