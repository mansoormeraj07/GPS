<?php

namespace App\Support;

/**
 * =====================================================================
 *  TENANT CONTEXT – "which company is this request working for?"
 * =====================================================================
 * Set once per request by middleware:
 *   - EnsureCompanyUser  -> setCompany(<the user's company_id>)
 *   - EnsureSuperAdmin   -> setPlatform()   (Super Admin sees all companies)
 *
 * The CompanyScope reads it and adds  WHERE company_id = ?  to every query
 * on company-owned tables. If NOTHING was set, those queries return no rows
 * at all ("fail closed"), so a forgotten check can never leak data.
 */
class TenantContext
{
    private ?int $companyId = null;

    private bool $platform = false;

    public function setCompany(int $companyId): void
    {
        $this->companyId = $companyId;
        $this->platform = false;
    }

    public function setPlatform(): void
    {
        $this->companyId = null;
        $this->platform = true;
    }

    public function clear(): void
    {
        $this->companyId = null;
        $this->platform = false;
    }

    public function companyId(): ?int
    {
        return $this->companyId;
    }

    public function hasCompany(): bool
    {
        return $this->companyId !== null;
    }

    public function isPlatform(): bool
    {
        return $this->platform;
    }

    /**
     * Run some code with platform (all-company) access, then restore the previous context.
     * Used by seeders, scheduled jobs and the GPS ingest endpoint (later phases).
     */
    public function runAsPlatform(callable $callback): mixed
    {
        [$company, $platform] = [$this->companyId, $this->platform];
        $this->setPlatform();

        try {
            return $callback();
        } finally {
            $this->companyId = $company;
            $this->platform = $platform;
        }
    }

    /** Run some code as one company, then restore the previous context. */
    public function runAsCompany(int $companyId, callable $callback): mixed
    {
        [$company, $platform] = [$this->companyId, $this->platform];
        $this->setCompany($companyId);

        try {
            return $callback();
        } finally {
            $this->companyId = $company;
            $this->platform = $platform;
        }
    }
}
