<?php

namespace App\Http\Controllers;

use App\Http\Requests\BoardingHouseRequest;
use App\Models\BoardingHouse;
use Illuminate\Http\Request;

class BoardingHouseController extends Controller
{
    // GET /api/boarding-houses — publik, dengan filter pencarian
    public function index(Request $request)
    {
        $query = BoardingHouse::with(['rooms' => function ($q) {
            $q->available();
        }])->active();

        if ($request->filled('city')) {
            $query->inCity($request->city);
        }

        if ($request->filled('province')) {
            $query->where('province', 'like', "%{$request->province}%");
        }

        // Filter harga: cari kos yang punya kamar dalam rentang harga
        if ($request->filled('min_price') || $request->filled('max_price')) {
            $min = $request->input('min_price', 0);
            $max = $request->input('max_price', PHP_INT_MAX);

            $query->whereHas('rooms', function ($q) use ($min, $max) {
                $q->available()->whereBetween('price_per_month', [$min, $max]);
            });
        }

        // Filter fasilitas umum: ?facilities[]=wifi&facilities[]=parkir
        if ($request->filled('facilities')) {
            $facilities = (array) $request->facilities;
            foreach ($facilities as $facility) {
                $query->whereJsonContains('general_facilities', $facility);
            }
        }

        // Filter tipe kamar: ?room_type=putra
        if ($request->filled('room_type')) {
            $query->whereHas('rooms', function ($q) use ($request) {
                $q->where('type', $request->room_type)->available();
            });
        }

        // Filter peraturan: ?rules[]=pasutri&rules[]=pets
        // rules disimpan sebagai text, gunakan LIKE untuk masing-masing keyword
        if ($request->filled('rules')) {
            $rules = (array) $request->rules;
            foreach ($rules as $rule) {
                $query->where('rules', 'like', "%{$rule}%");
            }
        }

        // Filter lokasi dekat: ?near_location[]=kampus&near_location[]=stasiun
        if ($request->filled('near_location')) {
            $locations = (array) $request->near_location;
            foreach ($locations as $loc) {
                $query->whereJsonContains('near_location', $loc);
            }
        }

        // Filter listrik: ?electricity=included | excluded
        if ($request->filled('electricity')) {
            $query->where('electricity', $request->electricity);
        }

        // Sorting: ?sort=price_asc | price_desc | newest | nearest
        $sort = $request->input('sort', 'newest');
        switch ($sort) {
            case 'price_asc':
                $query->join('rooms as r_sort', 'r_sort.boarding_house_id', '=', 'boarding_houses.id')
                    ->where('r_sort.status', 'available')
                    ->orderBy('r_sort.price_per_month', 'asc')
                    ->select('boarding_houses.*');
                break;
            case 'price_desc':
                $query->join('rooms as r_sort', 'r_sort.boarding_house_id', '=', 'boarding_houses.id')
                    ->where('r_sort.status', 'available')
                    ->orderBy('r_sort.price_per_month', 'desc')
                    ->select('boarding_houses.*');
                break;
            default:
                $query->latest('boarding_houses.created_at');
                break;
        }

        $perPage = $request->input('per_page', 12);
        $results = $query->withCount('rooms')->paginate($perPage);

        return response()->json($results);
    }

    // GET /api/boarding-houses/{slug} — publik, detail kos
    public function show(string $slug)
    {
        $boardingHouse = BoardingHouse::with(['owner:id,name,phone', 'rooms'])
            ->where('slug', $slug)
            ->active()
            ->firstOrFail();

        return response()->json($boardingHouse);
    }

    // GET /api/owner/boarding-houses/{id} — detail kos milik pemilik (untuk halaman edit)
    public function showOwner(Request $request, int $id)
    {
        $boardingHouse = $request->user()
            ->boardingHouses()
            ->with('rooms')
            ->findOrFail($id);

        return response()->json($boardingHouse);
    }

    // GET /api/owner/boarding-houses — daftar kos milik pemilik yang login
    public function myBoardingHouses(Request $request)
    {
        $boardingHouses = $request->user()
            ->boardingHouses()
            ->withCount('rooms')
            ->latest()
            ->paginate(10);

        return response()->json($boardingHouses);
    }

    // POST /api/owner/boarding-houses
    public function store(BoardingHouseRequest $request)
    {
        $boardingHouse = $request->user()->boardingHouses()->create($request->validated());

        return response()->json([
            'message'       => 'Data kos berhasil ditambahkan.',
            'boarding_house' => $boardingHouse,
        ], 201);
    }

    // PUT /api/owner/boarding-houses/{id}
    public function update(BoardingHouseRequest $request, int $id)
    {
        $boardingHouse = $request->user()->boardingHouses()->findOrFail($id);
        $boardingHouse->update($request->validated());

        return response()->json([
            'message'       => 'Data kos berhasil diperbarui.',
            'boarding_house' => $boardingHouse,
        ]);
    }

    // DELETE /api/owner/boarding-houses/{id}
    public function destroy(Request $request, int $id)
    {
        $boardingHouse = $request->user()->boardingHouses()->findOrFail($id);
        $boardingHouse->delete();

        return response()->json(['message' => 'Data kos berhasil dihapus.']);
    }
}
