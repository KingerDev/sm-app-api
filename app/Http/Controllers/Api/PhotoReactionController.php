<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Photo;
use Closure;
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
        $data = $request->validate([
            // Zoznam na výber má klient. Server ho nepozná zámerne — nové emoji
            // sa tak dá pridať aj bez nasadenia.
            'emoji' => ['required', 'string', 'max:32', function (string $attribute, mixed $value, Closure $fail) {
                if (! self::isEmoji((string) $value)) {
                    $fail('Reakcia musí byť jedno emoji.');
                }
            }],
        ]);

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

    /** Jeden viditeľný znak, ktorý je symbol — nie písmeno, číslica ani text. */
    private static function isEmoji(string $value): bool
    {
        return grapheme_strlen($value) === 1
            && preg_match('/\p{So}/u', $value) === 1
            && preg_match('/[\p{L}\p{N}\p{P}\p{Z}]/u', $value) === 0;
    }
}
