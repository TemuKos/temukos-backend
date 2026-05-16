<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoomRequest;
use App\Models\BoardingHouse;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    // GET /api/boarding-houses/{boardingHouseId}/rooms — publik
    public function index(int $boardingHouseId)
    {
        $boardingHouse = BoardingHouse::active()->findOrFail($boardingHouseId);

        return response()->json($boardingHouse->rooms()->get());
    }

    // POST /api/owner/boarding-houses/{boardingHouseId}/rooms
    public function store(RoomRequest $request, int $boardingHouseId)
    {
        $boardingHouse = $request->user()->boardingHouses()->findOrFail($boardingHouseId);
        $room = $boardingHouse->rooms()->create($request->validated());

        return response()->json([
            'message' => 'Kamar berhasil ditambahkan.',
            'room'    => $room,
        ], 201);
    }

    // PUT /api/owner/boarding-houses/{boardingHouseId}/rooms/{roomId}
    public function update(RoomRequest $request, int $boardingHouseId, int $roomId)
    {
        $boardingHouse = $request->user()->boardingHouses()->findOrFail($boardingHouseId);
        $room = $boardingHouse->rooms()->findOrFail($roomId);
        $room->update($request->validated());

        return response()->json([
            'message' => 'Data kamar berhasil diperbarui.',
            'room'    => $room,
        ]);
    }

    // DELETE /api/owner/boarding-houses/{boardingHouseId}/rooms/{roomId}
    public function destroy(Request $request, int $boardingHouseId, int $roomId)
    {
        $boardingHouse = $request->user()->boardingHouses()->findOrFail($boardingHouseId);
        $room = $boardingHouse->rooms()->findOrFail($roomId);
        $room->delete();

        return response()->json(['message' => 'Kamar berhasil dihapus.']);
    }
}
