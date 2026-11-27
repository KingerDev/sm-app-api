<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushTokenController extends Controller
{
    /** Appka sa hlási pri každom štarte — token sa môže zmeniť aj majiteľ zariadenia. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            // Len tokeny služby Expo; cudzí reťazec by Expo aj tak odmietlo
            'token' => ['required', 'string', 'max:200', 'regex:/^Expo(nent)?PushToken\[[^\]]+\]$/'],
            'platform' => 'nullable|in:ios,android',
        ]);

        PushToken::updateOrCreate(
            ['token' => $data['token']],
            ['user_id' => $request->user()->id, 'platform' => $data['platform'] ?? null]
        );

        return response()->json(null, 204);
    }

    /** Odhlásenie: zariadenie už notifikácie tohto účtu dostávať nemá. */
    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => 'required|string|max:200']);

        PushToken::where('token', $data['token'])->where('user_id', $request->user()->id)->delete();

        return response()->json(null, 204);
    }
}
