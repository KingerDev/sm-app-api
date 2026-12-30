<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Support\Images;
use App\Support\Places;
use App\Support\Voices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Momentky („chvíľky") — mikro-poznámky z bežných dní. */
class NoteController extends Controller
{
    private const WITH = ['comments', 'reactions', 'voice'];

    public function index(): JsonResponse
    {
        return response()->json(
            Note::with(self::WITH)->orderByDesc('date')->orderByDesc('id')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            // hlasovka hovorí za seba, text k nej netreba
            'text'        => 'nullable|required_without:audio|string|max:2000',
            'who'         => 'nullable|in:S,M,spolu',
            'place'       => 'nullable|string|max:120',
            'place_short' => 'nullable|string|max:60',
            'city'        => 'nullable|string|max:80',
            'country'     => 'nullable|string|max:80',
            'date'        => 'nullable|date',
            'file'        => 'nullable|file|image|max:40960',
            'video'       => 'nullable|file|mimetypes:video/mp4,video/quicktime,video/x-m4v|max:204800',
            'poster'      => 'nullable|file|image|max:40960',
            'full'        => 'nullable|boolean',
            ...Voices::rules(),
        ]);

        // Prepojenie na mapu — založí krajinu/mesto ako pri momentoch
        $this->ensurePlace($data);

        $note = new Note([
            'text'        => $data['text'] ?? '',
            'who'         => $data['who'] ?? 'spolu',
            'place'       => $data['place'] ?? null,
            'place_short' => $data['place_short'] ?? null,
            'date'        => $data['date'] ?? now()->toDateString(),
        ]);

        if ($video = $request->file('video')) {
            // Video sa neprekódováva — prichádza už zmenšené zo zariadenia,
            // rovnako ako pri momentoch. Poster je snímka z videa.
            $stored = Images::storeVideo($video, $request->file('poster'), 'photos/notes');
            $note->photo_path = $stored['path'];
            $note->photo_thumb_path = $stored['poster_thumb_path'];
            $note->kind = 'video';
        } elseif ($file = $request->file('file')) {
            $stored = Images::store($file, 'photos/notes', $request->boolean('full'));
            $note->photo_path = $stored['path'];
            $note->photo_thumb_path = $stored['thumb_path'];
            $note->kind = 'photo';
        }

        DB::transaction(function () use ($note, $request) {
            $note->save();
            Voices::attach($note->voice(), $request);
        });

        return response()->json($note->load(self::WITH), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $note = Note::findOrFail($id);

        // Bez textu môže ostať len chvíľka, ktorá má čo povedať hlasom.
        $spoken = $request->hasFile('audio') || ($note->voice && ! $request->boolean('remove_audio'));

        $data = $request->validate([
            'text'        => ($spoken ? 'nullable' : 'required').'|string|max:2000',
            'who'         => 'nullable|in:S,M,spolu',
            'place'       => 'nullable|string|max:120',
            'place_short' => 'nullable|string|max:60',
            'city'        => 'nullable|string|max:80',
            'country'     => 'nullable|string|max:80',
            'date'        => 'nullable|date',
            'file'        => 'nullable|file|image|max:40960',
            'video'       => 'nullable|file|mimetypes:video/mp4,video/quicktime,video/x-m4v|max:204800',
            'poster'      => 'nullable|file|image|max:40960',
            'full'        => 'nullable|boolean',
            'remove_photo' => 'nullable|boolean',
            'remove_audio' => 'nullable|boolean',
            ...Voices::rules(),
        ]);

        $this->ensurePlace($data);

        $note->fill([
            'text'        => $data['text'] ?? '',
            'who'         => $data['who'] ?? $note->who,
            'place'       => $data['place'] ?? null,
            'place_short' => $data['place_short'] ?? null,
            'date'        => $data['date'] ?? $note->date,
        ]);

        if ($video = $request->file('video')) {
            Images::delete($note->photo_path, $note->photo_thumb_path);
            $stored = Images::storeVideo($video, $request->file('poster'), 'photos/notes');
            $note->photo_path = $stored['path'];
            $note->photo_thumb_path = $stored['poster_thumb_path'];
            $note->kind = 'video';
        } elseif ($file = $request->file('file')) {
            Images::delete($note->photo_path, $note->photo_thumb_path);
            $stored = Images::store($file, 'photos/notes', $request->boolean('full'));
            $note->photo_path = $stored['path'];
            $note->photo_thumb_path = $stored['thumb_path'];
            $note->kind = 'photo';
        } elseif ($request->boolean('remove_photo')) {
            Images::delete($note->photo_path, $note->photo_thumb_path);
            $note->photo_path = null;
            $note->photo_thumb_path = null;
            $note->kind = 'photo';
        }

        DB::transaction(function () use ($note, $request) {
            $note->save();

            if ($request->hasFile('audio') || $request->boolean('remove_audio')) {
                $old = $note->voice;
                // Najprv nová: keby sa neuložila, stará aj so súborom ostane.
                Voices::attach($note->voice(), $request);
                $old?->delete();
            }
        });

        return response()->json($note->load(self::WITH));
    }

    public function destroy(int $id): JsonResponse
    {
        // Mäkké mazanie — appka hneď po ňom ponúka „vrátiť". Fotka ostáva na disku,
        // kým sa chvíľka nezmaže natvrdo (`forceDelete`).
        Note::findOrFail($id)->delete();

        return response()->json(null, 204);
    }

    /** Vráti zmazanú chvíľku (tlačidlo „vrátiť" hneď po zmazaní). */
    public function restore(int $id): JsonResponse
    {
        $note = Note::withTrashed()->findOrFail($id);
        $note->restore();

        return response()->json($note->fresh()->load(self::WITH));
    }

    /** Založí krajinu/mesto na mape, ak chvíľka prišla s novým miestom. */
    private function ensurePlace(array $data): void
    {
        if (filled($data['city'] ?? null) && filled($data['country'] ?? null)) {
            Places::ensureCity(Places::ensureCountry($data['country']), $data['city']);
        }
    }
}
