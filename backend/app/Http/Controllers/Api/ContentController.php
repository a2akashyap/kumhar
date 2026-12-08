<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Area;
use App\Models\CommitteeMember;
use App\Models\GalleryPhoto;
use App\Models\HeroSlide;
use App\Models\NewsItem;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

/** Read-only content lists that need no filtering. */
class ContentController extends Controller
{
    /** Site-wide settings and the per-page titles/banner text, loaded once by the frontend. */
    public function site(): JsonResponse
    {
        $settings = Setting::values();

        return response()->json([
            'settings' => $settings,
            'pages' => Page::all(['slug', 'meta_title', 'meta_description', 'heading', 'heading_hi', 'intro'])->keyBy('slug'),
        ]);
    }

    public function areas(): JsonResponse
    {
        return response()->json(['data' => Area::orderBy('id')->pluck('name')]);
    }

    public function committee(): JsonResponse
    {
        // Mobile and email are only sent for members whose "show on the website" switch is on.
        $members = CommitteeMember::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->name, 'role' => $c->role, 'photo' => $c->photo,
                'profession' => $c->profession, 'address' => $c->address, 'bio' => $c->bio,
                'mobile' => $c->show_contact ? $c->mobile : null,
                'email' => $c->show_contact ? $c->email : null,
            ]);

        return response()->json(['data' => $members]);
    }

    public function heroSlides(): JsonResponse
    {
        $slides = HeroSlide::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn ($s) => [
                'id' => $s->id, 'greeting' => $s->greeting, 'title' => $s->title, 'text' => $s->text,
                'primary' => $s->primary_url ? ['url' => $s->primary_url, 'label' => $s->primary_label] : null,
                'secondary' => $s->secondary_url ? ['url' => $s->secondary_url, 'label' => $s->secondary_label] : null,
                'photo' => $s->photo, 'alt' => $s->photo_alt ?? '',
            ]);

        return response()->json(['data' => $slides]);
    }

    public function gallery(): JsonResponse
    {
        return response()->json(['data' => GalleryPhoto::orderBy('sort_order')->get(['id', 'title', 'photo'])]);
    }

    public function announcements(): JsonResponse
    {
        $items = Announcement::orderByDesc('published_on')->limit(5)->get()
            ->map(fn ($a) => ['id' => $a->id, 'label' => $a->label, 'tone' => $a->tone, 'title' => $a->title, 'date' => $a->published_on->format('Y-m-d')]);

        return response()->json(['data' => $items]);
    }

    public function news(): JsonResponse
    {
        $items = NewsItem::orderByDesc('published_on')->limit(5)->get()
            ->map(fn ($n) => [
                'id' => $n->id, 'title' => $n->title, 'summary' => $n->summary, 'photo' => $n->photo,
                'photoLabel' => $n->photo_label, 'photoAlt' => $n->photo_alt, 'date' => $n->published_on->format('Y-m-d'),
            ]);

        return response()->json(['data' => $items]);
    }
}
