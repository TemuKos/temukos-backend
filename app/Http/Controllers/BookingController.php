<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookingRequest;
use App\Models\Booking;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BookingController extends Controller
{
    // POST /api/bookings — pencari memesan kamar
    public function store(BookingRequest $request)
    {
        $room = Room::with('boardingHouse')->findOrFail($request->room_id);

        if ($room->status !== 'available') {
            return response()->json([
                'message' => 'Kamar tidak tersedia untuk dipesan saat ini.'
            ], 422);
        }

        $startDate  = Carbon::parse($request->start_date);
        $endDate    = $startDate->copy()->addMonths($request->duration_months);
        $deposit    = 500000;
        $serviceFee = 50000;
        $total      = ($room->price_per_month * $request->duration_months) + $deposit + $serviceFee;

        $booking = Booking::create([
            'user_id'           => $request->user()->id,
            'room_id'           => $room->id,
            'boarding_house_id' => $room->boarding_house_id,
            'start_date'        => $startDate,
            'duration_months'   => $request->duration_months,
            'end_date'          => $endDate,
            'total_price'       => $total,
            'payment_method'    => $request->payment_method,
            'notes'             => $request->notes,
        ]);

        // Tandai kamar sebagai occupied setelah booking confirmed
        // (di sini langsung occupied untuk simplicity, bisa disesuaikan dengan alur payment)
        $room->update(['status' => 'occupied']);

        return response()->json([
            'message' => 'Pemesanan berhasil dibuat.',
            'booking' => $booking->load(['room', 'boardingHouse']),
        ], 201);
    }

    // GET /api/my-bookings — riwayat booking milik pencari
    public function myBookings(Request $request)
    {
        $bookings = $request->user()
            ->bookings()
            ->with(['room', 'boardingHouse:id,name,city,images'])
            ->latest()
            ->paginate(10);

        return response()->json($bookings);
    }

    // GET /api/bookings/{id}
    public function show(Request $request, int $id)
    {
        $booking = $request->user()
            ->bookings()
            ->with(['room', 'boardingHouse'])
            ->findOrFail($id);

        return response()->json($booking);
    }

    // PATCH /api/bookings/{id}/cancel — pencari membatalkan booking
    public function cancel(Request $request, int $id)
    {
        $booking = $request->user()->bookings()->findOrFail($id);

        if (!in_array($booking->status, ['pending', 'confirmed'])) {
            return response()->json([
                'message' => 'Booking tidak dapat dibatalkan.'
            ], 422);
        }

        $booking->update(['status' => 'cancelled']);

        // Kembalikan status kamar ke available
        $booking->room->update(['status' => 'available']);

        return response()->json(['message' => 'Booking berhasil dibatalkan.']);
    }

    // POST /api/bookings/{id}/payment-proof — pencari upload bukti bayar
    public function uploadPaymentProof(Request $request, int $id)
    {
        $request->validate([
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $booking = $request->user()->bookings()->findOrFail($id);

        $path = $request->file('payment_proof')->store('payment-proofs', 'public');
        $url  = Storage::disk('public')->url($path);

        $booking->update([
            'payment_proof'  => $url,
            'payment_status' => 'paid',
        ]);

        return response()->json(['message' => 'Bukti pembayaran berhasil diunggah.', 'url' => $url]);
    }

    // PATCH /api/owner/bookings/{id} — owner update notes/duration
    public function ownerUpdate(Request $request, int $id)
    {
        $booking = Booking::whereHas('boardingHouse', function ($q) use ($request) {
            $q->where('user_id', $request->user()->id);
        })->with('room')->findOrFail($id);

        $validated = $request->validate([
            'notes'          => 'nullable|string|max:500',
            'duration_months' => 'nullable|integer|min:1|max:24',
        ]);

        if (isset($validated['duration_months']) && $validated['duration_months'] !== $booking->duration_months) {
            $validated['end_date']    = Carbon::parse($booking->start_date)
                ->addMonths($validated['duration_months'])
                ->toDateString();
            $deposit    = 500000;
            $serviceFee = 50000;
            $validated['total_price'] = ($booking->room->price_per_month * $validated['duration_months'])
                + $deposit + $serviceFee;
        }

        $booking->update(array_filter($validated, function ($v) { return !is_null($v); }));

        return response()->json(['message' => 'Booking berhasil diperbarui.', 'booking' => $booking->fresh()]);
    }

    // GET /api/owner/bookings — semua booking di kos milik owner
    public function ownerBookings(Request $request)
    {
        $status = $request->query('status');

        $query = Booking::with(['user:id,name,phone', 'room:id,name,type,price_per_month', 'boardingHouse:id,name,city'])
            ->whereHas('boardingHouse', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id);
            });

        if ($status) {
            $query->where('status', $status);
        }

        $bookings = $query->latest()->paginate(15);

        return response()->json($bookings);
    }

    // PATCH /api/owner/bookings/{id}/confirm — owner konfirmasi booking
    public function confirm(Request $request, int $id)
    {
        $booking = Booking::whereHas('boardingHouse', function ($q) use ($request) {
            $q->where('user_id', $request->user()->id);
        })->findOrFail($id);

        if ($booking->status !== 'pending') {
            return response()->json(['message' => 'Hanya booking pending yang bisa dikonfirmasi.'], 422);
        }

        $booking->update(['status' => 'confirmed']);

        return response()->json(['message' => 'Booking berhasil dikonfirmasi.', 'booking' => $booking]);
    }

    // PATCH /api/owner/bookings/{id}/reject — owner tolak booking
    public function reject(Request $request, int $id)
    {
        $booking = Booking::whereHas('boardingHouse', function ($q) use ($request) {
            $q->where('user_id', $request->user()->id);
        })->findOrFail($id);

        if (!in_array($booking->status, ['pending', 'confirmed'])) {
            return response()->json(['message' => 'Booking tidak dapat ditolak.'], 422);
        }

        $booking->update(['status' => 'rejected']);
        $booking->room->update(['status' => 'available']);

        return response()->json(['message' => 'Booking berhasil ditolak.', 'booking' => $booking]);
    }
}
