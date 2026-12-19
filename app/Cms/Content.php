<?php

namespace App\Cms;

use App\Models\Review;
use App\Models\SectionContent;
use App\Models\SectionRevision;
use App\Security\Audit;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Loads and saves the website content (one JSON document per section).
 */
class Content
{
    private const CACHE_KEY = 'cms.content.v1';
    private const KEEP_REVISIONS = 30;

    public static function defaults(): array
    {
        return require database_path('content/defaults.php');
    }

    /** All sections, as the public page needs them. */
    public static function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $saved = SectionContent::pluck('data', 'section')->all();
            $out = [];
            foreach (array_keys(config('cms.sections')) as $key) {
                $out[$key] = $saved[$key] ?? (self::defaults()[$key] ?? []);
            }
            return $out;
        });
    }

    public static function get(string $section): array
    {
        return self::all()[$section] ?? [];
    }

    public static function save(string $section, array $data, ?int $adminId, string $note = 'Saved'): void
    {
        DB::transaction(function () use ($section, $data, $adminId, $note) {
            $row = SectionContent::where('section', $section)->lockForUpdate()->first();
            $old = $row?->data;

            // Keep the original content in the history so the first edit can be undone too.
            if ($old !== null && ! SectionRevision::where('section', $section)->exists()) {
                SectionRevision::create(['section' => $section, 'data' => $old, 'admin_id' => null, 'note' => 'Original website content']);
            }
            SectionContent::updateOrCreate(['section' => $section], ['data' => $data, 'updated_by' => $adminId]);
            SectionRevision::create(['section' => $section, 'data' => $data, 'admin_id' => $adminId, 'note' => $note]);

            // Keep only the latest revisions per section.
            $keep = SectionRevision::where('section', $section)->latest('id')->limit(self::KEEP_REVISIONS)->pluck('id');
            SectionRevision::where('section', $section)->whereNotIn('id', $keep)->delete();

            Audit::log($note === 'Saved' ? 'update' : 'restore', 'section', $section, $old, $data);
        });
        self::flush();
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget('cms.reviews.v1');
    }

    /** Visible reviews in display order, cached. */
    public static function reviews(): array
    {
        return Cache::rememberForever('cms.reviews.v1', fn () => Review::where('is_visible', true)
            ->orderBy('sort_order')->orderBy('id')
            ->get(['name', 'source', 'rating', 'review_date', 'body'])
            ->map(fn ($r) => ['n' => $r->name, 's' => $r->source, 'r' => $r->rating, 'd' => $r->review_date, 't' => $r->body])
            ->all());
    }

    /** Every image path used anywhere in the content (for "in use" checks). */
    public static function imageUsage(): array
    {
        $images = [];
        $fields = config('cms.sections');
        foreach (self::all() as $key => $data) {
            self::collectImages($fields[$key]['fields'] ?? [], $data, $fields[$key]['title'] ?? $key, $images);
        }
        return $images; // path => [section titles]
    }

    private static function collectImages(array $fields, array $data, string $where, array &$images): void
    {
        foreach ($fields as $name => $f) {
            if ($f['type'] === 'image' && ! empty($data[$name])) {
                $images[$data[$name]][$where] = true;
            } elseif ($f['type'] === 'repeater') {
                foreach ($data[$name] ?? [] as $item) {
                    if (is_array($item)) self::collectImages($f['fields'], $item, $where, $images);
                }
            }
        }
    }
}
