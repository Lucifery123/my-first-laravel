<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $actor_id
 * @property int $user_id
 * @property UserRole|null $from_role
 * @property UserRole $to_role
 * @property Carbon|null $created_at
 * @property-read User|null $actor
 * @property-read User|null $user
 */
#[Fillable(['actor_id', 'user_id', 'from_role', 'to_role'])]
class RoleChange extends Model
{
    public const UPDATED_AT = null;

    /**
     * The admin who made the change.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * The user whose role was changed.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_role' => UserRole::class,
            'to_role' => UserRole::class,
        ];
    }
}
