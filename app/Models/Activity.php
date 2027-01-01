<?php

namespace App\Models;

use App\Enums\ActivityAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of the audit log. The subject's name is copied, so the line stays readable after a deletion.
 * The email is the address of a deleted account, or the one a person had before it was changed.
 */
#[Fillable(['user_id', 'tool_id', 'action', 'subject', 'details', 'email'])]
class Activity extends Model
{
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ActivityAction::class,
        ];
    }

    public static function record(User $user, ActivityAction $action, string $subject, ?Tool $tool = null, ?string $details = null, ?string $email = null): self
    {
        return self::create([
            'user_id' => $user->id,
            'tool_id' => $tool?->id,
            'action' => $action,
            'subject' => $subject,
            'details' => $details,
            'email' => $email,
        ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
