<?php

namespace App\Http\Controllers\Admin;

use App\Cms\Content;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Security\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function index()
    {
        return view('admin.reviews', [
            'payload' => [
                'items' => Review::orderBy('sort_order')->orderBy('id')->get()->map(fn ($r) => $this->present($r)),
                'sources' => Review::SOURCES,
                'urls' => ['store' => route('admin.reviews.store'), 'update' => route('admin.reviews.update', '__ID__'),
                           'delete' => route('admin.reviews.destroy', '__ID__'), 'order' => route('admin.reviews.reorder')],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['sort_order'] = $request->boolean('to_top')
            ? (int) Review::min('sort_order') - 10
            : (int) Review::max('sort_order') + 10;
        $review = Review::create($data);
        Audit::log('create', 'review', $review->uuid, null, $data);
        Content::flush();
        return response()->json(['message' => 'Review added.', 'item' => $this->present($review)]);
    }

    public function update(Request $request, Review $review)
    {
        $data = $this->validated($request);
        $old = $review->only(array_keys($data));
        $review->update($data);
        Audit::log('update', 'review', $review->uuid, $old, $data);
        Content::flush();
        return response()->json(['message' => 'Review saved.', 'item' => $this->present($review)]);
    }

    public function destroy(Review $review)
    {
        Audit::log('delete', 'review', $review->uuid, $review->only(['name', 'source', 'rating', 'review_date', 'body']));
        $review->delete();
        Content::flush();
        return response()->json(['message' => 'Review deleted.']);
    }

    public function reorder(Request $request)
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['uuid']])['ids'];
        DB::transaction(function () use ($ids) {
            foreach (array_values($ids) as $i => $uuid) {
                Review::where('uuid', $uuid)->update(['sort_order' => ($i + 1) * 10]);
            }
        });
        Audit::log('reorder', 'review', null, null, ['count' => count($ids)]);
        Content::flush();
        return response()->json(['message' => 'Order saved.']);
    }

    private function validated(Request $request): array
    {
        $months = 'Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec';
        $source = (string) $request->input('source');
        $max = Review::SOURCES[$source]['max'] ?? 5;

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:80', 'regex:/^[^<>]+$/u'],
            'source'      => ['required', Rule::in(array_keys(Review::SOURCES))],
            'rating'      => ['required', 'numeric', 'min:1', "max:$max"],
            'review_date' => ['required', 'string', 'max:20', "regex:/^($months) (20[0-9]{2})$/"],
            'body'        => ['required', 'string', 'max:1500', 'regex:/^[^<>]+$/u'],
            'is_visible'  => ['required', 'boolean'],
        ], [
            'name.regex' => 'The characters < and > are not allowed.',
            'body.regex' => 'The characters < and > are not allowed (no HTML or code).',
            'review_date.regex' => 'Pick a month and year.',
            'rating.max' => "The rating for this site is out of $max.",
        ]);
        $data['name'] = trim(preg_replace('/\p{C}/u', '', $data['name']));
        $data['body'] = trim(preg_replace('/[^\P{C}\n]/u', '', str_replace("\r", '', $data['body'])));
        $data['rating'] = round((float) $data['rating'], 1);
        $data['is_visible'] = (bool) $data['is_visible'];
        return $data;
    }

    private function present(Review $r): array
    {
        return ['id' => $r->uuid, 'name' => $r->name, 'source' => $r->source, 'rating' => $r->rating,
                'review_date' => $r->review_date, 'body' => $r->body, 'is_visible' => $r->is_visible];
    }
}
