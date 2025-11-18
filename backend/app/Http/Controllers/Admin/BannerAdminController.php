<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\Request;

class BannerAdminController extends Controller
{
    public function index()
    {
        return Banner::orderBy('sort_order')->get();
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'title' => 'required|string|max:255',
            'image_url' => 'required|string|max:255',
            'is_active' => 'required|boolean',
            'sort_order' => 'required|integer|min:1'
        ]);

        $banner = Banner::create($data);
        return response()->json($banner, 201);
    }

    public function destroy($id)
    {
        Banner::findOrFail($id)->delete();
        return response()->json(['ok' => true]);
    }
}
