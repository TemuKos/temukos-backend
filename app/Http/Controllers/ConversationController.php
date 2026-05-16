<?php

namespace App\Http\Controllers;

use App\Models\BoardingHouse;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    // GET /api/conversations — daftar percakapan milik user yang login
    public function index(Request $request)
    {
        $user = $request->user();

        $conversations = Conversation::with([
                'boardingHouse:id,name,slug,images',
                'owner:id,name',
                'tenant:id,name',
                'lastMessage',
            ])
            ->where('owner_id', $user->id)
            ->orWhere('tenant_id', $user->id)
            ->orderByDesc('last_message_at')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($conversations);
    }

    // POST /api/conversations — buat atau ambil percakapan yang sudah ada
    public function store(Request $request)
    {
        $request->validate([
            'boarding_house_id' => 'required|exists:boarding_houses,id',
        ]);

        $boardingHouse = BoardingHouse::with('owner:id,name')->findOrFail($request->boarding_house_id);
        $tenant        = $request->user();

        // Jika user adalah pemilik kos sendiri, tolak
        if ($boardingHouse->user_id === $tenant->id) {
            return response()->json(['message' => 'Anda tidak dapat menghubungi kos milik sendiri.'], 422);
        }

        $conversation = Conversation::firstOrCreate(
            [
                'boarding_house_id' => $boardingHouse->id,
                'tenant_id'         => $tenant->id,
            ],
            [
                'owner_id' => $boardingHouse->user_id,
            ]
        );

        return response()->json(['id' => $conversation->id]);
    }

    // GET /api/conversations/{id}/messages — ambil pesan dalam percakapan
    public function messages(Request $request, int $id)
    {
        $user         = $request->user();
        $conversation = Conversation::where(function ($q) use ($user) {
            $q->where('owner_id', $user->id)->orWhere('tenant_id', $user->id);
        })->findOrFail($id);

        $messages = $conversation->messages()
            ->with('sender:id,name')
            ->oldest()
            ->get();

        return response()->json([
            'conversation' => $conversation->load(['boardingHouse:id,name,slug,images', 'owner:id,name', 'tenant:id,name']),
            'messages'     => $messages,
        ]);
    }

    // POST /api/conversations/{id}/messages — kirim pesan
    public function sendMessage(Request $request, int $id)
    {
        $request->validate([
            'content' => 'required|string|max:2000',
        ]);

        $user         = $request->user();
        $conversation = Conversation::where(function ($q) use ($user) {
            $q->where('owner_id', $user->id)->orWhere('tenant_id', $user->id);
        })->findOrFail($id);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'user_id'         => $user->id,
            'content'         => $request->content,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json($message->load('sender:id,name'), 201);
    }
}
