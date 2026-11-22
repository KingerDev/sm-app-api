<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Support\Settings;

class SettingsController extends Controller
{
    private const EDITABLE = ['together_since', 'total_photos', 'mascot_variant'];

    public function index(): JsonResponse
    {
        return response()->json(
            Settings::all()
        );
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key'   => 'required|string|in:'.implode(',', self::EDITABLE),
            'value' => 'nullable|string|max:255',
        ]);

        Settings::set($data['key'], $data['value']);

        return response()->json(
            Settings::all()
        );
    }
}
