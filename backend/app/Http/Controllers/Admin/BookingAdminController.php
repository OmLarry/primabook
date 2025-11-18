<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Item;
use App\Models\ItemOption;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingAdminController extends Controller
{
    // GET /admin/bookings
     public function showByCode($code)
    {
        $b = Booking::with(['item:id,name,slug','option:id,name'])->where('code', $code)->firstOrFail();
        return response()->json($b);
    }
    public function index(Request $r)
    {
        $q = (string) $r->query('q','');
        $status = $r->query('status'); // paid, unpaid, failed, pending etc
        $itemId = $r->query('item_id');
        $optionId = $r->query('option_id');
        $date = $r->query('date'); // YYYY-MM-DD
        $perPage = max(1, (int) $r->query('per_page', 15));

        $qb = Booking::with(['item:id,name','option:id,name','user:id,name,email']);

        if ($q !== '') {
            $qb->where(function($qq) use ($q) {
                $qq->where('code','like', "%{$q}%")
                   ->orWhereHas('user', fn($q2)=> $q2->where('name','like', "%{$q}%")->orWhere('email','like', "%{$q}%"));
            });
        }

        if ($status) {
            $qb->where('status', $status);
        }

        if ($itemId) $qb->where('item_id', $itemId);
        if ($optionId) $qb->where('option_id', $optionId);
        if ($date) $qb->whereDate('date', $date);

        $sort = $r->query('sort','desc'); // desc|asc
        $qb->orderBy('created_at', $sort === 'asc' ? 'asc' : 'desc');

        $data = $qb->paginate($perPage);

        return response()->json($data);
    }

    // PUT /admin/bookings/{id}
    public function update(Request $r, $id)
    {
        $b = Booking::findOrFail($id);
        $data = $r->validate([
            'status' => 'nullable|string',
            'notes'  => 'nullable|string',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string',
        ]);

        $b->fill($data);
        $b->save();

        return response()->json(['message'=>'Updated','booking'=>$b->load('item','option','user')]);
    }

    // GET /admin/bookings/export (CSV) -> same filter as index
    public function export(Request $r)
    {
        // reuse filters almost same as index
        $q = (string) $r->query('q','');
        $status = $r->query('status');
        $itemId = $r->query('item_id');
        $optionId = $r->query('option_id');
        $date = $r->query('date');

        $qb = Booking::with(['item','option','user']);

        if ($q !== '') {
            $qb->where(function($qq) use ($q) {
                $qq->where('code','like', "%{$q}%")
                   ->orWhereHas('user', fn($q2)=> $q2->where('name','like', "%{$q}%")->orWhere('email','like', "%{$q}%"));
            });
        }
        if ($status) $qb->where('status', $status);
        if ($itemId) $qb->where('item_id', $itemId);
        if ($optionId) $qb->where('option_id', $optionId);
        if ($date) $qb->whereDate('date', $date);

        $rows = $qb->orderBy('created_at','desc')->get();

        $filename = 'bookings_export_'.date('Ymd_His').'.csv';

        $response = new StreamedResponse(function() use ($rows) {
            $out = fopen('php://output','w');
            // header
            fputcsv($out, ['Code','User','Email','Item','Option','Date','Time','Status','Paid Amount','Notes','Created At']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->code,
                    $r->user?->name,
                    $r->user?->email,
                    $r->item?->name,
                    $r->option?->name,
                    $r->date?->format('Y-m-d'),
                    $r->time,
                    $r->status,
                    $r->paid_amount ?? '',
                    $r->notes ?? '',
                    $r->created_at->toDateTimeString(),
                ]);
            }
            fclose($out);
        });

        $response->headers->set('Content-Type','text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition','attachment; filename="'.$filename.'"');

        return $response;
    }

     public function pay(Request $r, $id)
    {
        $b = Booking::findOrFail($id);

        // Simpel: set status paid dan simpan paid_amount jika dikirim
        $b->payment_status = 'paid';
        $b->status = 'paid';
        if ($r->filled('paid_amount')) $b->paid_amount = $r->input('paid_amount');
        if ($r->filled('payment_method')) $b->payment_method = $r->input('payment_method');
        $b->save();

        return response()->json(['message' => 'Payment recorded (free)', 'booking' => $b]);
    }

    // POST /admin/bookings/{id}/mark-paid
    public function markPaid(Request $r, $id)
    {
        $b = Booking::findOrFail($id);
        $b->status = 'paid';
        if ($r->filled('paid_amount')) $b->paid_amount = $r->input('paid_amount');
        $b->save();
        return response()->json(['message'=>'Marked paid','booking'=>$b]);
    }

    // POST /admin/bookings/{id}/mark-failed
    public function markFailed(Request $r, $id)
    {
        $b = Booking::findOrFail($id);
        $b->status = 'failed';
        $b->save();
        return response()->json(['message'=>'Marked failed','booking'=>$b]);
    }
}
