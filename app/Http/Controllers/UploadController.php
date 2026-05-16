<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UploadController extends Controller
{
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|image|max:5120', // maks 5 MB
        ]);

        $path = $request->file('file')->store('uploads', 'public');
        $url  = Storage::disk('public')->url($path);

        return response()->json(['url' => $url], 201);
    }

    public function delete(Request $request)
    {
        $request->validate(['url' => 'required|string']);

        // Ambil path relatif dari URL
        $path = str_replace(Storage::disk('public')->url(''), '', $request->url);

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        return response()->json(['message' => 'File dihapus.']);
    }
}
