<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminRecoveryCode extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['admin_id', 'code_hash', 'used_at'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return ['used_at' => 'datetime'];
    }
}
