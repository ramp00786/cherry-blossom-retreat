<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Review extends Model
{
    public const SOURCES = [
        'google' => ['label' => 'Google', 'max' => 5],
        'mmt'    => ['label' => 'MakeMyTrip', 'max' => 5],
        'agoda'  => ['label' => 'Agoda', 'max' => 10],
    ];

    protected $fillable = ['name', 'source', 'rating', 'review_date', 'body', 'is_visible', 'sort_order'];

    protected function casts(): array
    {
        return ['rating' => 'float', 'is_visible' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Review $r) => $r->uuid ??= (string) Str::uuid());
    }

    // Public URLs use the UUID, never the sequential id.
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
