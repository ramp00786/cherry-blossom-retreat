<?php

namespace App\Http\Controllers\Admin;

use App\Cms\Content;
use App\Cms\Schema;
use App\Http\Controllers\Controller;
use App\Models\SectionContent;
use App\Models\SectionRevision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SectionController extends Controller
{
    public function __construct(private Schema $schema) {}

    public function edit(string $section)
    {
        $def = $this->schema->section($section);
        $row = SectionContent::with('editor:id,name')->where('section', $section)->first();

        return view('admin.section', [
            'key' => $section,
            'def' => $def,
            'payload' => [
                'key' => $section,
                'title' => $def['title'],
                'canHide' => ! empty($def['can_hide']),
                'fields' => $def['fields'],
                'data' => Content::get($section),
                'anchors' => config('cms.anchors'),
                'symbols' => config('cms.symbols'),
                'icons' => array_map(fn ($i) => ['label' => $i[0], 'svg' => $i[1]], config('cms_icons.amenity')),
                'previewUrl' => route('home') . '#' . $def['anchor'],
                'urls' => [
                    'save' => route('admin.sections.update', $section),
                    'history' => route('admin.sections.history', $section),
                    'restore' => route('admin.sections.restore', [$section, 0]),
                    'media' => route('admin.media.list'),
                    'upload' => route('admin.media.store'),
                ],
            ],
            'updated' => $row?->updated_at,
            'editor' => $row?->editor?->name,
        ]);
    }

    public function update(Request $request, string $section)
    {
        $this->schema->section($section);
        [$clean, $errors] = $this->schema->validate($section, $request->input('data'));

        if ($errors) {
            return response()->json(['message' => 'Please fix the highlighted fields.', 'errors' => $errors], 422);
        }
        Content::save($section, $clean, Auth::guard('admin')->id());

        return response()->json(['message' => 'Saved. The website is updated.', 'data' => $clean, 'saved_at' => now()->format('d M Y, h:i A')]);
    }

    public function history(string $section)
    {
        $this->schema->section($section);
        $items = SectionRevision::with('admin:id,name')->where('section', $section)->latest('created_at')->latest('id')->limit(30)->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'when' => $r->created_at?->format('d M Y, h:i A'),
                'ago' => $r->created_at?->diffForHumans(),
                'by' => $r->admin?->name ?? '—',
                'note' => $r->note,
            ]);
        return response()->json(['items' => $items]);
    }

    public function restore(string $section, int $revision)
    {
        $this->schema->section($section);
        $rev = SectionRevision::where('section', $section)->findOrFail($revision);
        [$clean, $errors] = $this->schema->validate($section, $rev->data);
        if ($errors) {
            return response()->json(['message' => 'This version uses a photo that was deleted, so it cannot be restored as it is.', 'errors' => $errors], 422);
        }
        Content::save($section, $clean, Auth::guard('admin')->id(), 'Restored version of ' . $rev->created_at?->format('d M Y h:i A'));
        return response()->json(['message' => 'That version is live again.', 'data' => $clean]);
    }
}
