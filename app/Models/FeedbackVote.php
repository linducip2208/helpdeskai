<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $feedback_post_id
 * @property int $user_id
 * @property-read FeedbackPost $post
 * @property-read User $user
 */
class FeedbackVote extends Model
{
    protected $fillable = ['feedback_post_id', 'user_id'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(FeedbackPost::class, 'feedback_post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
