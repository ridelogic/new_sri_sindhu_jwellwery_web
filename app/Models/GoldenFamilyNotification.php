<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoldenFamilyNotification extends Model
{
    protected $table = 'golden_family_notifications';

    protected $fillable = [
        'golden_family_member_id',
        'event_type',
        'title',
        'message',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function member()
    {
        return $this->belongsTo(GoldenFamilyMember::class, 'golden_family_member_id');
    }
}
