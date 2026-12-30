<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Moment;
use App\Models\Note;
use App\Rules\SingleEmoji;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reakcia na moment a na chvíľku. Pravidlá sú tie isté ako pri fotke: každý má
 * najviac jednu, vždy len za seba, a druhému sa neohlasuje.
 */
class ReactionController extends Controller
{
    public function storeForMoment(Request $request, string $slug): JsonResponse
    {
        return $this->store($request, Moment::where('slug', $slug)->firstOrFail());
    }

    public function destroyForMoment(Request $request, string $slug): JsonResponse
    {
        return $this->destroy($request, Moment::where('slug', $slug)->firstOrFail());
    }

    public function storeForNote(Request $request, int $id): JsonResponse
    {
        return $this->store($request, Note::findOrFail($id));
    }

    public function destroyForNote(Request $request, int $id): JsonResponse
    {
        return $this->destroy($request, Note::findOrFail($id));
    }

    private function store(Request $request, Moment|Note $parent): JsonResponse
    {
        $data = $request->validate(['emoji' => ['required', 'string', 'max:32', new SingleEmoji]]);

        $parent->reactions()->updateOrCreate(
            ['who' => $request->user()->name],
            ['emoji' => $data['emoji']],
        );

        return response()->json($parent->reactions()->get());
    }

    private function destroy(Request $request, Moment|Note $parent): JsonResponse
    {
        $parent->reactions()->where('who', $request->user()->name)->delete();

        return response()->json($parent->reactions()->get());
    }
}
