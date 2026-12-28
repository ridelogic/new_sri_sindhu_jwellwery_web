<?php

namespace App\Services;

use App\Models\SiteInfo;

class SiteSettingsService
{
    protected ?SiteInfo $cached = null;

    /**
     * The single site-settings/site-info row, memoized for the lifetime of
     * the request so header/footer/contact sections sharing one page don't
     * each re-query it. This class is bound as a singleton (see
     * AppServiceProvider) so every call site in a request shares the same
     * cached instance; a fresh request always gets a fresh container.
     */
    public function get(): SiteInfo
    {
        return $this->cached ??= SiteInfo::first() ?? new SiteInfo();
    }

    public function update(array $data): SiteInfo
    {
        // gold_rate/silver_rate are legacy NOT NULL columns on this table.
        // On a fresh install with no row yet, settings may be saved before
        // the Dashboard's rate form ever is, so give them a safe default
        // instead of failing; an existing row's values are left untouched.
        if (!SiteInfo::where('id', 1)->exists()) {
            $data += ['gold_rate' => 0, 'silver_rate' => 0];
        }

        $siteInfo = SiteInfo::updateOrCreate(['id' => 1], $data);

        $this->cached = $siteInfo;

        return $siteInfo;
    }
}
