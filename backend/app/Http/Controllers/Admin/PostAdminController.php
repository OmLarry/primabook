<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PostAdminController extends Controller
{
    public function index()
    {
        return Post::orderByDesc('published_at')->orderByDesc('id')->get();
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'title' => ['required','string','max:255'],
            'slug'  => ['nullable','string','max:255', Rule::unique('posts','slug')],
            'body'  => ['nullable','string'],
            'is_published' => ['boolean'],
            'published_at' => ['nullable','date'],
        ]);
        $data['slug'] = $data['slug'] ?: Str::slug($data['title']);
        $post = Post::create($data);
        return response()->json($post, 201);
    }

    public function update(Request $r, $id)
    {
        $post = Post::findOrFail($id);
        $data = $r->validate([
            'title' => ['required','string','max:255'],
            'slug'  => ['nullable','string','max:255', Rule::unique('posts','slug')->ignore($post->id)],
            'body'  => ['nullable','string'],
            'is_published' => ['boolean'],
            'published_at' => ['nullable','date'],
        ]);
        if (empty($data['slug'])) $data['slug'] = Str::slug($data['title']);
        $post->update($data);
        return $post;
    }

    public function destroy($id)
    {
        Post::findOrFail($id)->delete();
        return response()->json(['ok'=>true]);
    }
}
