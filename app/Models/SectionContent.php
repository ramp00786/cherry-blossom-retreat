<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SectionContent extends Model
{
    protected $fillable = ['section', 'data', 'updated_by'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public function editor()
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }
}
