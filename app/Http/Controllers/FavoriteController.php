<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    // GET /api/favorites — daftar kos yang difavoritkan
    public function index(Request $request)
    {
        $favorites = $request->user()
            ->favorites()
            ->with(['boardingHouse:id,name,slug,city,province,images,general_facilities'])
            ->get();

        return response()->json(['data' => $favorites]);
    }

    // POST /api/favorites — tambah ke favorit
    public function store(Request $request)
    {
        $request->validate([
            'boarding_house_id' => 'required|exists:boarding_houses,id',
        ]);

        $favorite = Favorite::firstOrCreate([
            'user_id'           => $request->user()->id,
            'boarding_house_id' => $request->boarding_house_id,
        ]);

        return response()->json(['message' => 'Ditambahkan ke favorit.', 'id' => $favorite->id], 201);
    }

    // DELETE /api/favorites/{boardingHouseId} — hapus dari favorit
    public function destroy(Request $request, int $boardingHouseId)
    {
        Favorite::where('user_id', $request->user()->id)
            ->where('boarding_house_id', $boardingHouseId)
            ->delete();

        return response()->json(['message' => 'Dihapus dari favorit.']);
    }
}
