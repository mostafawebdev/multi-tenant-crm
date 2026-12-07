<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * The tenant the current request belongs to.
 *
 * Every model that uses BelongsToTenant reads its scope from here, so the
 * isolation rule lives in one place instead of in each controller.
 */
class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function current(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function check(): bool
    {
        return $this->tenant !== null;
    }

    /** Run a callback as another tenant and put the old one back afterwards. */
    public function runAs(Tenant $tenant, callable $callback): mixed
    {
        $previous = $this->tenant;
        $this->tenant = $tenant;

        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
        }
    }
}
