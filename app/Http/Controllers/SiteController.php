<?php

namespace App\Http\Controllers;

use App\Cms\Content;
use App\Models\Media;
use Illuminate\Http\Response;

class SiteController extends Controller
{
    public function index()
    {
        $c = Content::all();

        return response()->view('site.index', [
            'c' => $c,
            'reviews' => Content::reviews(),
            'themeVersion' => substr(md5(json_encode([$c['day']['background'] ?? '', $c['reviews']['background'] ?? '', $c['book']['background'] ?? ''])), 0, 10),
        ]);
    }

    /** Section background photos chosen in the admin panel. */
    public function theme(): Response
    {
        $c = Content::all();
        $bg = fn (string $section) => $c[$section]['background'] ?? null;
        $url = fn (?string $path) => $path ? '../' . ltrim($path, '/') : null;

        $layers = [
            'day'     => 'linear-gradient(to bottom, rgba(251,246,240,.9) 0%, rgba(251,246,240,.72) 40%, rgba(253,228,234,.78) 100%)',
            'reviews' => 'linear-gradient(to bottom, rgba(241,231,218,.9), rgba(241,231,218,.78) 50%, rgba(241,231,218,.92))',
            'book'    => 'radial-gradient(ellipse at 50% 120%, rgba(107,46,69,.78) 0%, rgba(42,26,46,.88) 45%, rgba(12,26,23,.94) 80%)',
        ];

        $desktop = $mobile = '';
        foreach ($layers as $section => $gradient) {
            $path = $bg($section);
            if (! $path || ! preg_match('#^(images|uploads)/[A-Za-z0-9/_.-]+$#', $path)) continue;
            $big = '/' . $path;
            $small = '/' . Media::smallVariant($path);
            $desktop .= ".$section { background: $gradient, url(\"" . asset(ltrim($big, '/')) . "\") center / cover fixed; }\n";
            $mobile  .= "  .$section { background-image: $gradient, url(\"" . asset(ltrim($small, '/')) . "\"); }\n";
        }
        $css = "/* section backgrounds (admin panel) */\n$desktop@media (max-width: 900px), (hover: none) {\n  .day, .reviews, .book { background-attachment: scroll; }\n$mobile}\n";

        return response($css, 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
