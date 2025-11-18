<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemOption;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OptionAdminController extends Controller
{
    /**
     * GET /admin/options
     * - optional ?item_id=... untuk filter
     * - optional ?page=... (paginate) atau ?all=1 untuk semua
     */
    public function index(Request $r)
    {
        $qb = ItemOption::with('item:id,name')->orderBy('id','desc');

        if ($r->has('item_id') && $r->query('item_id')) {
            $qb->where('item_id', $r->query('item_id'));
        }

        // jika ingin ambil semua (misal untuk dropdown), kirim ?all=1
        if ($r->query('all')) {
            return response()->json($qb->get());
        }

        // default paginasi
        $perPage = (int) $r->query('per_page', 12);
        $rows = $qb->paginate($perPage);

        return response()->json($rows);
    }

    /**
     * POST /admin/options
     * body: item_id, name, status, capacity, size_w, size_h, optional image file
     */
    public function store(Request $r)
    {
        $data = $r->validate([
            'item_id'   => ['required','exists:items,id'],
            'name'      => ['required','string','max:255'],
            'status'    => ['nullable', Rule::in(['available','maintenance','unavailable'])],
            'capacity'  => ['nullable','integer','min:0'],
            'size_w'    => ['nullable','numeric','min:0'],
            'size_h'    => ['nullable','numeric','min:0'],
            'image'     => ['nullable','image','mimes:jpg,jpeg,png','max:5120'], // 5MB
        ]);

        // handle image upload (optional)
        if ($r->hasFile('image')) {
            $file = $r->file('image');
            // simpan ke storage/app/public/options (pastikan symlink storage:link sudah dibuat)
            $path = $file->store('public/options');
            // Storage::url akan menghasilkan /storage/options/xxx.jpg
            $data['image_url'] = Storage::url(str_replace('public/', '', $path));
        }

        $data['status'] = $data['status'] ?? 'available';

        $opt = ItemOption::create($data);

        return response()->json($opt->load('item:id,name'), 201);
    }

    /**
     * DELETE /admin/options/{id}
     */
    public function destroy($id)
    {
        $opt = ItemOption::findOrFail($id);

        // jika ingin hapus file image fisik
        if (!empty($opt->image_url)) {
            // image_url biasanya "/storage/options/xxx.jpg" -> ubah ke path storage
            $normalized = ltrim(parse_url($opt->image_url, PHP_URL_PATH), '/');
            // jika ada awalan "storage/" -> map ke "public/..."
            if (str_starts_with($normalized, 'storage/')) {
                $diskPath = 'public/' . substr($normalized, strlen('storage/'));
                if (Storage::exists($diskPath)) {
                    Storage::delete($diskPath);
                }
            }
        }

        $opt->delete();

        return response()->json(['ok' => true]);
    }
}
