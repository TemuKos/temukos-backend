<?php

namespace App\Http\Controllers;

use App\Models\BoardingHouse;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    // GET /api/boarding-houses/{boardingHouseId}/reviews — publik
    public function index(int $boardingHouseId)
    {
        $reviews = Review::with('user:id,name')
            ->where('boarding_house_id', $boardingHouseId)
            ->latest()
            ->get();

        $avg = $reviews->avg('rating');

        return response()->json([
            'reviews'        => $reviews,
            'average_rating' => $avg ? round($avg, 1) : null,
            'total'          => $reviews->count(),
        ]);
    }

    // POST /api/boarding-houses/{boardingHouseId}/reviews — auth
    public function store(Request $request, int $boardingHouseId)
    {
        BoardingHouse::active()->findOrFail($boardingHouseId);

        $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $existing = Review::where('user_id', $request->user()->id)
            ->where('boarding_house_id', $boardingHouseId)
            ->first();

        if ($existing) {
            $existing->update([
                'rating'  => $request->rating,
                'comment' => $request->comment,
            ]);
            return response()->json([
                'message' => 'Ulasan berhasil diperbarui.',
                'review'  => $existing->load('user:id,name'),
            ]);
        }

        $review = Review::create([
            'user_id'           => $request->user()->id,
            'boarding_house_id' => $boardingHouseId,
            'rating'            => $request->rating,
            'comment'           => $request->comment,
        ]);

        return response()->json([
            'message' => 'Ulasan berhasil ditambahkan.',
            'review'  => $review->load('user:id,name'),
        ], 201);
    }

    // DELETE /api/boarding-houses/{boardingHouseId}/reviews — hapus ulasan sendiri
    public function destroy(Request $request, int $boardingHouseId)
    {
        $review = Review::where('user_id', $request->user()->id)
            ->where('boarding_house_id', $boardingHouseId)
            ->firstOrFail();

        $review->delete();

        return response()->json(['message' => 'Ulasan berhasil dihapus.']);
    }
}
