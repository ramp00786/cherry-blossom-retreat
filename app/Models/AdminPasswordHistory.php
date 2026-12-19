<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminPasswordHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['admin_id', 'password'];

    protected $hidden = ['password'];
}
