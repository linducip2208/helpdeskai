<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $topic
 * @property string|null $reason
 * @property string $suggested_title
 * @property string $priority
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class KbGapSuggestion extends Model
{
    public const STATUSES = ['open', 'dismissed', 'converted'];

    public const PRIORITIES = ['high', 'medium', 'low'];

    protected $guarded = ['id'];
}
