<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PipelineStage extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = ['tenant_id', 'name', 'position', 'kind'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function isClosed(): bool
    {
        return $this->kind !== 'open';
    }
}
