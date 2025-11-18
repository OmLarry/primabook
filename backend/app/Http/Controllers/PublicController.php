<?php

namespace App\Http\Controllers;

use App\Models\{Item, ItemOption, Banner, Post, Page};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class PublicController extends Controller
{
    protected function resolveImageUrl(?string $path): ?string
{
    if (!$path) return null;

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }
    $normalized = preg_replace('#^/+#', '', $path);

       if (preg_match('#^storage/#i', $normalized)) {
        return url('/' . ltrim($normalized, '/'));
    }

    if (preg_match('#^public/#i', $normalized)) {
        $normalized = preg_replace('#^public\/#i', '', $normalized);
    }

    try {
        $storageUrl = Storage::url($normalized);
        return url($storageUrl);
    } catch (\Throwable $e) {
        return url('/storage/' . ltrim($normalized, '/'));
    }
}

    protected function transformItem($it)
    {
        try {
            if (isset($it->image_url) && $it->image_url) {
                $it->image_url = $this->resolveImageUrl($it->image_url);
            }

            // ambil opsi (safe)
            $opts = $it->options()->get();

            $it->options = $opts->map(function ($opt) {
                if (isset($opt->image_url) && $opt->image_url) {
                    $opt->image_url = $this->resolveImageUrl($opt->image_url);
                }

                if (isset($opt->gallery) && $opt->gallery) {
                    $gallery = is_array($opt->gallery) ? $opt->gallery : @json_decode($opt->gallery, true);
                    if (!is_array($gallery)) {
                        // jika gallery disimpan sebagai comma-separated string
                        $gallery = is_string($opt->gallery) ? array_filter(array_map('trim', explode(',', $opt->gallery))) : [];
                    }
                    $opt->gallery = array_values(array_filter(array_map(fn($p) => $this->resolveImageUrl($p), (array)$gallery)));
                }

                return $opt;
            });
        } catch (\Throwable $e) {
            Log::error("transformItem error for item_id={$it->id} : ".$e->getMessage());
            // jangan lempar exception ke client — kembalikan item minimal
        }

        return $it;
    }

    // Semua item yang tampil di menu (safe)
    public function items()
    {
        try {
            $rows = Item::where('show_in_menu', true)
                        ->orderBy('id','desc')
                        ->get();

            $rows = $rows->map(fn($it) => $this->transformItem($it));
            return response()->json($rows);
        } catch (\Throwable $e) {
            Log::error("PublicController::items error: ".$e->getMessage());
            return response()->json(['message' => 'Server error (items)'], 500);
        }
    }

    // Detail item + daftar opsinya
    public function itemDetail($slug)
    {
        try {
            $item = Item::where('slug', $slug)->firstOrFail();
            $item = $this->transformItem($item);
            return response()->json($item);
        } catch (\Throwable $e) {
            Log::error("PublicController::itemDetail error slug={$slug} : ".$e->getMessage());
            return response()->json(['message' => 'Not found or server error'], 404);
        }
    }

    // Detail satu opsi
    public function optionDetail($id)
    {
        try {
            $opt = ItemOption::findOrFail($id);

            if (isset($opt->image_url) && $opt->image_url) {
                $opt->image_url = $this->resolveImageUrl($opt->image_url);
            }

            if (isset($opt->gallery) && $opt->gallery) {
                $gallery = is_array($opt->gallery) ? $opt->gallery : @json_decode($opt->gallery, true);
                if (!is_array($gallery)) {
                    $gallery = is_string($opt->gallery) ? array_filter(array_map('trim', explode(',', $opt->gallery))) : [];
                }
                $opt->gallery = array_values(array_filter(array_map(fn($p) => $this->resolveImageUrl($p), (array)$gallery)));
            }

            return response()->json($opt);
        } catch (\Throwable $e) {
            Log::error("PublicController::optionDetail error id={$id} : ".$e->getMessage());
            return response()->json(['message' => 'Not found or server error'], 404);
        }
    }

    // Banner aktif
    public function banners()
    {
        try {
            $rows = Banner::where('is_active', true)->orderBy('sort_order')->get();
            $rows = $rows->map(function ($b) {
                if (isset($b->image_url) && $b->image_url) $b->image_url = $this->resolveImageUrl($b->image_url);
                if (isset($b->background_image) && $b->background_image) $b->background_image = $this->resolveImageUrl($b->background_image);
                return $b;
            });
            return response()->json($rows);
        } catch (\Throwable $e) {
            Log::error("PublicController::banners error: ".$e->getMessage());
            return response()->json([], 500);
        }
    }

    // Posts
    public function posts()
    {
        try {
            $rows = Post::where('is_published', true)->orderByDesc('published_at')->get();
            $rows = $rows->map(fn($p) => (isset($p->image_url) && $p->image_url) ? tap($p, fn($x)=> $x->image_url = $this->resolveImageUrl($p->image_url)) : $p );
            return response()->json($rows);
        } catch (\Throwable $e) {
            Log::error("PublicController::posts error: ".$e->getMessage());
            return response()->json([], 500);
        }
    }

    public function post($slug)
    {
        try {
            $p = Post::where('slug', $slug)->firstOrFail();
            if (isset($p->image_url) && $p->image_url) $p->image_url = $this->resolveImageUrl($p->image_url);
            return response()->json($p);
        } catch (\Throwable $e) {
            Log::error("PublicController::post error slug={$slug} : ".$e->getMessage());
            return response()->json(['message'=>'Not found or server error'], 404);
        }
    }

    public function page($key)
    {
        try {
            $pg = Page::where('key_slug', $key)->firstOrFail();
            if (isset($pg->image_url) && $pg->image_url) $pg->image_url = $this->resolveImageUrl($pg->image_url);
            return response()->json($pg);
        } catch (\Throwable $e) {
            Log::error("PublicController::page error key={$key} : ".$e->getMessage());
            return response()->json(['message'=>'Not found or server error'], 404);
        }
    }

    public function bookedTimes(Request $r, $optionId)
    {
        $r->validate(['date' => 'required|date']);

        $times = \App\Models\Booking::where('option_id', $optionId)
            ->whereDate('date', $r->query('date'))
            ->pluck('time')
            ->map(fn($t) => substr($t,0,5))
            ->values();

        return response()->json($times);
    }
}
