<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Str;

class GuideController extends Controller
{
    public function index()
    {
        $md = file_get_contents(base_path('docs/USER-GUIDE.md'));
        // Raw HTML in the guide is escaped; only Markdown formatting is rendered.
        $html = Str::markdown($md, ['html_input' => 'escape', 'allow_unsafe_links' => false]);

        $toc = [];
        $html = preg_replace_callback('/<h2>(.*?)<\/h2>/', function ($m) use (&$toc) {
            $id = Str::slug(strip_tags(html_entity_decode($m[1])));
            $toc[] = ['id' => $id, 'title' => strip_tags(html_entity_decode($m[1]))];
            return '<h2 id="' . e($id) . '">' . $m[1] . '</h2>';
        }, $html);

        return view('admin.guide', ['html' => $html, 'toc' => $toc]);
    }
}
