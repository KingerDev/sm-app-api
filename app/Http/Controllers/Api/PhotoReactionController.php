<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Photo;
use App\Rules\SingleEmoji;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reakcia na fotku. Každý má na jednej fotke najviac jednu a vždy len za seba,
 * preto sa autor berie z prihlásenia a reakcia nemá v adrese vlastné id.
 */
class PhotoReactionController extends Controller
{
    public function store(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['emoji' => ['required', 'string', 'max:32', new SingleEmoji]]);

        $photo = Photo::findOrFail($id);

        $photo->reactions()->updateOrCreate(
            ['who' => $request->user()->name],
            ['emoji' => $data['emoji']],
        );

        return response()->json($photo->reactions()->get());
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $photo = Photo::findOrFail($id);

        $photo->reactions()->where('who', $request->user()->name)->delete();

        return response()->json($photo->reactions()->get());
    }
}
