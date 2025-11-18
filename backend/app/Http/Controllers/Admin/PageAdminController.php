<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PageAdminController extends Controller
{
    public function index()
    {
        return Page::orderBy('title')->get();
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'key_slug' => ['required', 'string', 'max:100', Rule::unique('pages', 'key_slug')],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
        ]);

        $page = Page::create($data);
        return response()->json($page, 201);
    }

    public function update(Request $r, $id)
    {
        $page = Page::findOrFail($id);
        $data = $r->validate([
            'key_slug' => ['required', 'string', 'max:100', Rule::unique('pages', 'key_slug')->ignore($page->id)],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
        ]);
        $page->update($data);
        return $page;
    }

    public function destroy($id)
    {
        Page::findOrFail($id)->delete();
        return response()->json(['ok' => true]);
    }
}
