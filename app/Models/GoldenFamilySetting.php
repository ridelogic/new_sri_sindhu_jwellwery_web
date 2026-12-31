<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoldenFamilySetting extends Model
{
    protected $table = 'golden_family_settings';

    protected $fillable = [
        'reward_percentage',
        'updated_by',
    ];

    protected $casts = [
        'reward_percentage' => 'decimal:2',
    ];

    public function updatedBy()
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }

    /**
     * The currently active global reward percentage, or null if the Super
     * Admin has not configured one yet. Mirrors the existing
     * SiteInfo::latest()->value(...) singleton-settings convention.
     */
    public static function currentRewardPercentage(): ?float
    {
        // latest('id'), not latest() — created_at alone ties when two
        // updates land in the same second, and a tie has no guaranteed
        // winner; id is monotonic and never ties.
        $value = self::query()->latest('id')->value('reward_percentage');

        return $value !== null ? (float) $value : null;
    }
}
