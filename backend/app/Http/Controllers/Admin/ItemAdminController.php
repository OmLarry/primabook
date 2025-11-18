<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ItemAdminController extends Controller
{
    public function index()
    {
        // return collection for admin (pagination optional)
        return Item::orderBy('id','desc')->get();
    }

    protected function validateSlots(array $data)
    {
        // returns sanitized slot values (fallback default)
        $slotStart = $data['slot_start'] ?? null;
        $slotEnd   = $data['slot_end'] ?? null;
        $slotInt   = $data['slot_interval'] ?? null;

        $slotStart = $slotStart ?: '08:00';
        $slotEnd   = $slotEnd ?: '22:00';
        $slotInt   = $slotInt ? (int)$slotInt : 60;

        return [$slotStart, $slotEnd, $slotInt];
    }

    protected function checkImageResolution($filePath, $minW = 1920, $minH = 1080)
    {
        // $filePath = uploaded file temporary path
        if (!function_exists('getimagesize')) return false;
        $info = @getimagesize($filePath);
        if (!$info) return false;
        [$width, $height] = [$info[0], $info[1]];
        return ($width >= $minW && $height >= $minH);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'          => 'required|string|max:255',
            'slug'          => 'nullable|string|max:255|unique:items,slug',
            'image'         => 'nullable|file|image|mimes:jpg,jpeg,png|max:5120', // max 5MB
            'image_url'     => 'nullable|url',
            'type'          => 'required|in:Indoor,Outdoor',
            'capacity'      => 'nullable|integer|min:0',
            'size_w'        => 'nullable|numeric|min:0',
            'size_h'        => 'nullable|numeric|min:0',
            'slot_start'    => 'nullable|date_format:H:i',
            'slot_end'      => 'nullable|date_format:H:i',
            'slot_interval' => 'nullable|integer|min:1',
        ]);

        $data = $request->only([
            'name','slug','type','capacity','size_w','size_h','image_url',
            'slot_start','slot_end','slot_interval'
        ]);

        // handle file upload (preferred)
        $imageUrl = $data['image_url'] ?? null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');

            // check resolution
            if (!$this->checkImageResolution($file->getPathname(), 1920, 1080)) {
                return response()->json(['message' => 'Gambar minimal resolusi 1920x1080 px'], 422);
            }

            // store in public disk under items/
            $path = $file->storePublicly('items', 'public'); // => e.g. items/xxxx.jpg
            $imageUrl = '/storage/' . $path;
        }

        // ensure slot defaults
        [$slotStart, $slotEnd, $slotInt] = $this->validateSlots($data);

        $item = Item::create([
            'name' => $data['name'],
            'slug' => $data['slug'] ?: Str::slug($data['name']),
            'image_url' => $imageUrl,
            'type' => $data['type'],
            'capacity' => $data['capacity'] ?? null,
            'size_w' => $data['size_w'] ?? null,
            'size_h' => $data['size_h'] ?? null,
            'slot_start' => $slotStart,
            'slot_end' => $slotEnd,
            'slot_interval' => $slotInt,
        ]);

        return response()->json(['message' => 'Created', 'data' => $item], 201);
    }

    public function update(Request $request, $id)
    {
        $item = Item::findOrFail($id);

        $request->validate([
            'name'          => 'required|string|max:255',
            'slug'          => ['nullable','string','max:255', Rule::unique('items','slug')->ignore($item->id)],
            'image'         => 'nullable|file|image|mimes:jpg,jpeg,png|max:5120',
            'image_url'     => 'nullable|url',
            'type'          => 'required|in:Indoor,Outdoor',
            'capacity'      => 'nullable|integer|min:0',
            'size_w'        => 'nullable|numeric|min:0',
            'size_h'        => 'nullable|numeric|min:0',
            'slot_start'    => 'nullable|date_format:H:i',
            'slot_end'      => 'nullable|date_format:H:i',
            'slot_interval' => 'nullable|integer|min:1',
        ]);

        $data = $request->only([
            'name','slug','type','capacity','size_w','size_h','image_url',
            'slot_start','slot_end','slot_interval'
        ]);

        // handle file upload if present
        if ($request->hasFile('image')) {
            $file = $request->file('image');

            if (!$this->checkImageResolution($file->getPathname(), 1920, 1080)) {
                return response()->json(['message' => 'Gambar minimal resolusi 1920x1080 px'], 422);
            }

            // delete old file if stored on public disk and path looks like /storage/...
            if ($item->image_url && str_starts_with($item->image_url, '/storage/')) {
                $oldPath = substr($item->image_url, strlen('/storage/')); // items/xxx.jpg
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }

            $path = $file->storePublicly('items', 'public');
            $item->image_url = '/storage/' . $path;
        } elseif (!empty($data['image_url'])) {
            // allow updating via image_url
            $item->image_url = $data['image_url'];
        }

        $item->name = $data['name'];
        $item->slug = $data['slug'] ?: $item->slug;
        $item->type = $data['type'];
        $item->capacity = $data['capacity'] ?? $item->capacity;
        $item->size_w = $data['size_w'] ?? $item->size_w;
        $item->size_h = $data['size_h'] ?? $item->size_h;

        // slots fallback to existing or default
        [$slotStart, $slotEnd, $slotInt] = $this->validateSlots($data);
        $item->slot_start = $data['slot_start'] ?? $item->slot_start ?? $slotStart;
        $item->slot_end = $data['slot_end'] ?? $item->slot_end ?? $slotEnd;
        $item->slot_interval = $data['slot_interval'] ?? $item->slot_interval ?? $slotInt;

        $item->save();

        return response()->json(['message' => 'Updated', 'data' => $item]);
    }

    public function destroy($id)
    {
        $item = Item::findOrFail($id);

        // delete image file if present and stored locally
        if ($item->image_url && str_starts_with($item->image_url, '/storage/')) {
            $oldPath = substr($item->image_url, strlen('/storage/'));
            if (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        try {
            $item->delete();
        } catch (\Throwable $e) {
            \App\Models\Option::where('item_id', $item->id)->delete();
            $item->delete();
        }

        return response()->json(['message' => 'Deleted']);
    }
}
