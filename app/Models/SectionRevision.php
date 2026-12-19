<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SectionRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['section', 'data', 'admin_id', 'note'];

    protected function casts(): array
    {
        return ['data' => 'array', 'created_at' => 'datetime'];
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
