<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use App\Models\Booking;
use App\Models\ItemOption;

class BookingController extends Controller
{
    /**
     * POST /api/bookings
     * Membuat booking — user harus sudah login (sanctum)
     */
    public function store(Request $r)
    {
        // pastikan ter-auth
        $user = $r->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthorized - silakan login'], 401);
        }

        // validasi input
        $data = $r->validate([
            'option_id' => 'required|integer|exists:item_options,id',
            'date'      => 'required|date_format:Y-m-d',
            'time'      => ['required','regex:/^\d{2}:\d{2}$/'],
            'notes'     => 'nullable|string|max:1000',
            'payment_status' => ['nullable', Rule::in(['unpaid','paid','partial','failed'])],
            'paid_amount' => 'nullable|numeric|min:0',
        ]);

        // ambil option dan pastikan ter-relasi ke item
        $opt = ItemOption::find($data['option_id']);
        if (!$opt) {
            return response()->json(['message' => 'Option not found'], 404);
        }
        if (empty($opt->item_id)) {
            return response()->json(['message' => 'Option does not belong to an item'], 422);
        }

        // pastikan slot belum terisi
        $exists = Booking::where('option_id', $opt->id)
            ->where('date', $data['date'])
            ->where('time', $data['time'])
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Waktu sudah dipesan'], 409);
        }

        // buat booking (user_id wajib diisi dari $user->id)
        $booking = Booking::create([
            'code' => 'BKG-' . Str::upper(Str::random(8)),
            'user_id' => $user->id,
            'item_id' => $opt->item_id,
            'option_id' => $opt->id,
            'date' => $data['date'],
            'time' => $data['time'],
            'status' => 'pending',
            'payment_status' => $data['payment_status'] ?? 'unpaid',
            'paid_amount' => $data['paid_amount'] ?? 0,
            'notes' => $data['notes'] ?? null,
        ]);

        // kembalikan booking dengan relasi minimal
        $booking = $booking->load('item:id,name','option:id,name','user:id,name,email');

        return response()->json([
            'message' => 'Booking created',
            'code' => $booking->code,
            'booking' => $booking,
        ], 201);
    }

    /**
     * GET /api/options/{optionId}/booked-times?date=YYYY-MM-DD
     * Mengembalikan daftar jam yang sudah terbooking untuk option pada tanggal tertentu
     */
    public function bookedTimes(Request $r, $optionId)
    {
        $r->validate(['date' => 'required|date_format:Y-m-d']);

        $times = Booking::where('option_id', $optionId)
            ->whereDate('date', $r->query('date'))
            ->pluck('time')
            ->map(fn($t) => substr($t, 0, 5))
            ->values();

        return response()->json($times);
    }

    /**
     * GET /api/bookings/code/{code}
     * Cari booking berdasarkan kode — publik (tapi hanya menampilkan detail terbatas)
     */
    public function showByCode($code)
    {
        $b = Booking::where('code', $code)->with(['item:id,name','option:id,name','user:id,name,email'])->first();

        if (!$b) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        // jika ada payment_receipt simpan absolute url untuk frontend
        if ($b->payment_receipt) {
            $b->payment_receipt = url(Storage::url($b->payment_receipt));
        }

        return response()->json($b);
    }

    /**
     * events() untuk calendar (opsional)
     * GET /api/bookings/events?start=YYYY-MM-DD&end=YYYY-MM-DD[&option_id=...]
     */
    public function events(Request $r)
    {
        $r->validate([
            'start' => 'required|date',
            'end'   => 'required|date',
            'option_id' => 'nullable|int',
        ]);

        $q = Booking::query()->whereBetween('date', [$r->start, $r->end]);

        if ($r->option_id) $q->where('option_id', $r->option_id);

        $rows = $q->get()->map(fn($b) => [
            'id' => $b->id,
            'title' => $b->code ?: ($b->user?->name ?? 'Booking'),
            'start' => $b->date->format('Y-m-d') . 'T' . $b->time . ':00',
            'end' => null,
            'status' => $b->status,
            'option_id' => $b->option_id,
            'item_id' => $b->item_id,
        ]);

        return response()->json($rows);
    }

    /**
     * POST /api/bookings/{id}/pay
     * Mencatat pembayaran — pemanggil harus login; hanya pemilik booking yang boleh meng-upload bukti.
     */
    public function pay(Request $r, $id)
    {
        $r->validate([
            'paid_amount' => 'required|numeric|min:0',
            'notes'       => 'nullable|string|max:1000',
            'receipt'     => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120', // 5MB
        ]);

        $user = $r->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthorized - silakan login'], 401);
        }

        $booking = Booking::findOrFail($id);

        // Pastikan pemilik booking
        if ($booking->user_id && $booking->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden — bukan pemilik booking'], 403);
        }

        // simpan file bila ada
        if ($r->hasFile('receipt')) {
            $path = $r->file('receipt')->store('payments', 'public'); // storage/app/public/payments/...
            $booking->payment_receipt = $path;
        }

        $booking->paid_amount = $r->input('paid_amount');
        $booking->payment_status = 'paid';
        $booking->status = 'paid';
        if ($r->filled('notes')) $booking->notes = $r->input('notes');

        $booking->save();

        // normalisasi URL untuk response frontend
        if ($booking->payment_receipt) {
            $booking->payment_receipt = url(Storage::url($booking->payment_receipt));
        }

        return response()->json([
            'message' => 'Pembayaran dicatat',
            'booking' => $booking->load('item:id,name','option:id,name','user:id,name,email'),
        ]);
    }
}
