<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PushNotification extends Model
{
    protected $fillable = [
        'title',
        'message',
        'image_url',
        'sent_by',
        'target_type',
        'user_id'
    ];
}