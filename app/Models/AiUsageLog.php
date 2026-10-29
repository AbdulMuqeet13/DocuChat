<?php

namespace App\Models;

use App\Enums\AiCallStatus;
use App\Enums\AiFeature;
use Database\Factories\AiUsageLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int|null $workspace_id
 * @property AiFeature $feature
 * @property string $provider
 * @property string $model
 * @property int $input_tokens
 * @property int $output_tokens
 * @property string $estimated_cost_usd
 * @property int $duration_ms
 * @property AiCallStatus $status
 * @property string|null $error_message
 * @property string|null $ip_address
 * @property Carbon $created_at
 */
#[Fillable([
    'user_id', 'workspace_id', 'feature', 'provider', 'model', 'input_tokens', 'output_tokens',
    'estimated_cost_usd', 'duration_ms', 'status', 'error_message', 'ip_address', 'created_at',
])]
class AiUsageLog extends Model
{
    /** @use HasFactory<AiUsageLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'feature' => AiFeature::class,
            'status' => AiCallStatus::class,
            'estimated_cost_usd' => 'decimal:6',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @param  Builder<AiUsageLog>  $query
     */
    protected function scopeToday(Builder $query): void
    {
        $query->where('created_at', '>=', now()->startOfDay());
    }
}
