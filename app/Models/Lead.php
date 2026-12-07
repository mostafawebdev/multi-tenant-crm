<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id', 'pipeline_stage_id', 'owner_id', 'name', 'company', 'email',
        'phone', 'source', 'value_cents', 'notes', 'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'value_cents' => 'integer',
            'last_activity_at' => 'datetime',
        ];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class, 'pipeline_stage_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->latest('happened_at');
    }

    /**
     * Route model binding runs before route middleware, so TenantContext is not
     * filled yet when this is called. Fall back to the signed-in user's tenant
     * and filter explicitly; the global scope still applies when it is set.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        $tenantId = app(\App\Support\TenantContext::class)->id() ?? request()->user()?->tenant_id;

        return $this->newQuery()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->when($tenantId, fn ($query) => $query->where($this->getTable().'.tenant_id', $tenantId))
            ->first();
    }

    public function value(): string
    {
        return 'EGP '.number_format($this->value_cents / 100, 0);
    }
}
