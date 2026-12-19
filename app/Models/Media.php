<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = ['path', 'original_name', 'alt', 'mime', 'size', 'width', 'height', 'is_builtin', 'uploaded_by'];

    protected function casts(): array
    {
        return ['is_builtin' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Media $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function url(): string
    {
        return asset($this->path);
    }

    /** Path of the smaller copy used on phones, when one exists. */
    public static function smallVariant(string $path): string
    {
        $sm = preg_replace('/\.(jpe?g|png|webp)$/i', '-sm.$1', $path);
        return $sm && is_file(public_path($sm)) ? $sm : $path;
    }
}
