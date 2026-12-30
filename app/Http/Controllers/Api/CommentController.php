<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Moment;
use App\Models\Note;
use App\Support\Push;
use App\Support\Voices;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Rozhovor pod momentom a pod chvíľkou — aby sa na zážitok dalo odpovedať,
 * aj keď práve nie sme spolu.
 *
 * Autor sa berie z prihláseného, nie z požiadavky: píše sa vždy sám za seba.
 */
class CommentController extends Controller
{
    public function storeForMoment(Request $request, string $slug): JsonResponse
    {
        $moment = Moment::where('slug', $slug)->firstOrFail();

        return $this->store($request, $moment, $moment->title, 'moment:'.$moment->slug);
    }

    public function storeForNote(Request $request, int $id): JsonResponse
    {
        $note = Note::findOrFail($id);

        return $this->store($request, $note, 'chvíľka', 'momentka:'.$note->id);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $comment = Comment::findOrFail($id);

        // Mazať sa dá len to svoje — cudziu správu z rozhovoru vziať nemožno.
        if ($comment->who !== $request->user()->name) {
            return response()->json(['message' => 'Toto nie je tvoja správa.'], 403);
        }

        $comment->delete();

        return response()->json(null, 204);
    }

    private function store(Request $request, Model $parent, string $about, string $target): JsonResponse
    {
        $data = $request->validate([
            'text' => 'nullable|required_without:audio|string|max:500',
            ...Voices::rules(),
        ]);

        $me = $request->user();

        // Spolu: keby sa zvuk neuložil, ostala by v rozhovore prázdna bublina.
        [$comment, $voice] = DB::transaction(function () use ($parent, $me, $data, $request) {
            $comment = $parent->comments()->create([
                'who' => $me->name,
                'text' => trim($data['text'] ?? ''),
            ]);

            return [$comment, Voices::attach($comment->voice(), $request)];
        });

        // Na rozdiel od pridania momentu či chvíľky sa odpoveď ohlasuje:
        // bez toho by si ju druhý všimol až pri náhodnom otvorení appky.
        Push::toPartner(
            $me,
            $me->name.' '.Push::verb($me, 'napísal', 'napísala').' · '.Str::limit($about, 40),
            Str::limit($comment->text, 120) ?: '🎙 hlasovka '.$voice?->clock(),
            $target,
        );

        return response()->json($comment->load('voice'), 201);
    }
}
