<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationDelivery extends Model
{
    protected $fillable = ['user_id', 'template_key', 'channel', 'state', 'error'];
}
