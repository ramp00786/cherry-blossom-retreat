<?php

namespace App\Http\Controllers\Admin;

use App\Cms\Content;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Security\Audit;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Image uploads (checklist A5.1): extension whitelist, MIME + magic-byte check,
 * no double extensions, size limit, every image re-encoded with GD (strips
 * metadata and any hidden payload), random file names, PHP disabled in uploads/.
 */
class MediaController extends Controller
{
    public function index()
    {
        return view('admin.media', [
            'payload' => [
                'urls' => ['list' => route('admin.media.list'), 'upload' => route('admin.media.store'),
                           'update' => route('admin.media.update', '__ID__'), 'delete' => route('admin.media.destroy', '__ID__')],
                'maxKb' => config('cms.image_rules.max_kb'),
            ],
        ]);
    }

    public function list()
    {
        $usage = Content::imageUsage();
        $items = Media::latest('id')->get()->map(fn (Media $m) => $this->present($m, $usage));
        return response()->json(['items' => $items]);
    }

    public function store(Request $request)
    {
        $rules = config('cms.image_rules');
        $file = $request->file('file');

        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            return $this->fail('The upload did not arrive. Please try again (max ' . round($rules['max_kb'] / 1024) . ' MB).');
        }
        if ($file->getSize() > $rules['max_kb'] * 1024) {
            return $this->fail('This photo is too big. Please use a photo under ' . round($rules['max_kb'] / 1024) . ' MB.');
        }

        $original = $file->getClientOriginalName();
        $base = basename(str_replace('\\', '/', $original));
        if (str_contains($base, "\0") || ! preg_match('/^[^.]+\.(jpe?g|png|webp)$/i', $base)) {
            return $this->fail('Only JPG, PNG or WebP photos are allowed, and the file name must have just one dot (e.g. room.jpg).');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $info = @getimagesize($file->getRealPath());
        if (! isset($rules['mimes'][$mime]) || ! $info || ! isset($rules['mimes'][$info['mime']])) {
            return $this->fail('This file is not a real JPG, PNG or WebP photo.');
        }
        if ($info[0] < 200 || $info[1] < 200 || $info[0] > 9000 || $info[1] > 9000) {
            return $this->fail('Please use a photo between 200 and 9000 pixels wide.');
        }

        $img = $this->load($file->getRealPath(), $info['mime']);
        if (! $img) return $this->fail('This photo could not be read. Please try another file.');

        $dir = 'uploads/' . now()->format('Y/m');
        if (! is_dir(public_path($dir))) mkdir(public_path($dir), 0755, true);
        $name = Str::uuid()->toString();
        $useWebp = function_exists('imagewebp');
        $ext = $useWebp ? 'webp' : 'jpg';
        $path = "$dir/$name.$ext";

        [$w, $h] = $this->save($img, public_path($path), $rules['max_side'], $rules['quality'], $useWebp);
        $this->save($img, public_path("$dir/$name-sm.$ext"), 1000, $rules['quality'] - 4, $useWebp);
        imagedestroy($img);

        $alt = $this->cleanAlt($request->input('alt')) ?? Str::of(pathinfo($base, PATHINFO_FILENAME))->replace(['-', '_'], ' ')->squish()->limit(120, '')->title()->toString();
        $media = Media::create([
            'path' => $path,
            'original_name' => Str::limit(preg_replace('/[^\w .()-]/u', '', $base), 180, ''),
            'alt' => $alt,
            'mime' => $useWebp ? 'image/webp' : 'image/jpeg',
            'size' => filesize(public_path($path)),
            'width' => $w,
            'height' => $h,
            'is_builtin' => false,
            'uploaded_by' => Auth::guard('admin')->id(),
        ]);
        Audit::log('upload', 'media', $media->uuid, null, ['path' => $path, 'original' => $media->original_name]);

        return response()->json(['message' => 'Photo uploaded.', 'item' => $this->present($media, Content::imageUsage())]);
    }

    public function update(Request $request, Media $media)
    {
        $alt = $this->cleanAlt($request->input('alt'));
        if ($alt === null && trim((string) $request->input('alt')) !== '') {
            return $this->fail('Use plain text without < or >, at most 200 characters.');
        }
        $old = $media->alt;
        $media->alt = $alt;
        $media->save();
        Audit::log('update', 'media', $media->uuid, ['alt' => $old], ['alt' => $alt]);
        return response()->json(['message' => 'Description saved.', 'item' => $this->present($media, Content::imageUsage())]);
    }

    public function destroy(Media $media)
    {
        $usage = Content::imageUsage();
        if (! empty($usage[$media->path])) {
            return $this->fail('This photo is used in: ' . implode(', ', array_keys($usage[$media->path])) . '. Replace it there first.');
        }
        if (! $media->is_builtin) {
            foreach ([$media->path, Media::smallVariant($media->path)] as $p) {
                // Only ever delete inside public/uploads.
                $full = realpath(public_path($p));
                $root = realpath(public_path('uploads'));
                if ($full && $root && str_starts_with($full, $root . DIRECTORY_SEPARATOR) && is_file($full)) unlink($full);
            }
        }
        Audit::log('delete', 'media', $media->uuid, ['path' => $media->path, 'alt' => $media->alt]);
        $media->delete();
        return response()->json(['message' => 'Photo deleted.']);
    }

    /* ---------------- helpers ---------------- */

    private function present(Media $m, array $usage): array
    {
        return [
            'id' => $m->uuid, 'path' => $m->path, 'url' => asset($m->path), 'thumb' => asset(Media::smallVariant($m->path)),
            'alt' => $m->alt, 'name' => $m->original_name, 'width' => $m->width, 'height' => $m->height,
            'size' => $m->size, 'builtin' => $m->is_builtin, 'used' => array_keys($usage[$m->path] ?? []),
            'date' => $m->created_at?->format('d M Y'),
        ];
    }

    private function cleanAlt(mixed $v): ?string
    {
        $s = trim(preg_replace('/\p{C}/u', '', is_string($v) ? $v : '') ?? '');
        if ($s === '' || preg_match('/[<>]/', $s) || mb_strlen($s) > 200) return null;
        return $s;
    }

    private function fail(string $message)
    {
        return response()->json(['message' => $message], 422);
    }

    private function load(string $file, string $mime): \GdImage|false
    {
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file),
            'image/png' => @imagecreatefrompng($file),
            'image/webp' => @imagecreatefromwebp($file),
            default => false,
        };
        if ($img && $mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($file)['Orientation'] ?? 1);
            $img = match ($o) { 3 => imagerotate($img, 180, 0), 6 => imagerotate($img, -90, 0), 8 => imagerotate($img, 90, 0), default => $img };
        }
        return $img;
    }

    /** Resizes (never enlarges) and re-encodes; returns the final size. */
    private function save(\GdImage $src, string $to, int $maxSide, int $quality, bool $webp): array
    {
        $w = imagesx($src); $h = imagesy($src);
        $scale = min(1, $maxSide / max($w, $h));
        $nw = (int) round($w * $scale); $nh = (int) round($h * $scale);
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // flatten transparency
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $webp ? imagewebp($dst, $to, $quality) : (imageinterlace($dst, true) && imagejpeg($dst, $to, $quality));
        imagedestroy($dst);
        return [$nw, $nh];
    }
}
