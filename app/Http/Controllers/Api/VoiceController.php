<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Moment;
use App\Models\Voice;
use App\Support\Voices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Hlasovky pri momente — môže ich byť viac, podobne ako fotiek. Hlasovka pri
 * chvíľke a v rozhovore chodí rovno s nimi (NoteController, CommentController).
 */
class VoiceController extends Controller
{
    public function storeForMoment(Request $request, string $slug): JsonResponse
    {
        $moment = Moment::where('slug', $slug)->firstOrFail();
        $request->validate(Voices::rules(required: true));

        return response()->json(Voices::attach($moment->voices(), $request), 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        // Len tie pri momente: správa v rozhovore sa maže celá, nie iba jej zvuk.
        $voice = Voice::where('voiceable_type', (new Moment)->getMorphClass())->findOrFail($id);

        if ($voice->who !== $request->user()->name) {
            return response()->json(['message' => 'Toto nie je tvoja hlasovka.'], 403);
        }

        $voice->delete();

        return response()->json(null, 204);
    }
}
