<?php

namespace App\Contexts;

use Closure;
use RuntimeException;

class TenantContext
{
    private ?int $tenantId = null;

    public function set(int $tenantId): void
    {
        $this->tenantId = $tenantId;
    }

    public function clear(): void
    {
        $this->tenantId = null;
    }

    public function id(): int
    {
        if ($this->tenantId === null) {
            throw new RuntimeException('Tenant context is not set.');
        }
        return $this->tenantId;
    }

    // for the background process
    public function runAs(int $tenantId, Closure $callback): mixed
    {
        $previous = $this->tenantId;
        $this->tenantId = $tenantId;
        try {
            return $callback();
        } finally {
            $this->tenantId = $previous;
        }
    }
}
