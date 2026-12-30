<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Magazine;
use App\Support\Push;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vlastné časopisy. Server strany nekreslí ani im nerozumie — drží zoznam,
 * ktorý poskladala appka, a stráži len jeho veľkosť. Fotky a koláže sú v ňom
 * ako id: zmazaná fotka zo strany jednoducho vypadne, appka s tým ráta.
 */
class MagazineController extends Controller
{
    /** Typy strán — appka ich kreslí v `src/magazine/Page.tsx`. */
    public const KINDS = ['cover', 'editorial', 'spread', 'quote', 'collage', 'numbers', 'chapter', 'months', 'back'];

    public function index(): JsonResponse
    {
        return response()->json(Magazine::latest('updated_at')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $magazine = Magazine::create(self::validated($request));

        $me = $request->user();
        Push::toPartner($me, $me->name.' '.Push::verb($me, 'vytvoril', 'vytvorila').' časopis', $magazine->title, 'magazine:'.$magazine->id);

        return response()->json($magazine, 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $magazine = Magazine::findOrFail($id);
        $data = self::validated($request);
        // Pôvod sa pri úprave nemení — appka ho pri ukladaní neposiela.
        unset($data['source_slug']);
        $magazine->update($data);

        return response()->json($magazine);
    }

    public function destroy(int $id): JsonResponse
    {
        Magazine::findOrFail($id)->delete();

        return response()->json(null, 204);
    }

    /**
     * `validate` vracia len vymenované polia, takže do JSON-u sa nedostane nič,
     * čo tu nie je — stĺpec je voľný text a bez toho by doň šlo uložiť čokoľvek.
     */
    private static function validated(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:80',
            'subtitle' => 'nullable|string|max:120',
            'source_slug' => 'nullable|string|max:255',
            'pages' => 'required|array|min:1|max:60',
            'pages.*.id' => 'required|string|max:40',
            'pages.*.kind' => 'required|in:'.implode(',', self::KINDS),
            'pages.*.variant' => 'nullable|integer|min:0|max:100000',
            'pages.*.photo' => 'nullable|integer',
            // Strana „months" má okno na každý mesiac a ku každému popisok v `items`.
            'pages.*.photos' => 'nullable|array|max:12',
            'pages.*.photos.*' => 'integer',
            'pages.*.collage' => 'nullable|integer',
            'pages.*.title' => 'nullable|string|max:120',
            'pages.*.sub' => 'nullable|string|max:120',
            'pages.*.issue' => 'nullable|string|max:60',
            'pages.*.label' => 'nullable|string|max:60',
            'pages.*.line' => 'nullable|string|max:160',
            'pages.*.who' => 'nullable|string|max:40',
            'pages.*.text' => 'nullable|string|max:4000',
            'pages.*.lines' => 'nullable|array|max:2',
            'pages.*.lines.*.text' => 'required|string|max:400',
            'pages.*.lines.*.who' => 'nullable|string|max:40',
            'pages.*.items' => 'nullable|array|max:12',
            'pages.*.items.*.value' => 'required|string|max:20',
            'pages.*.items.*.label' => 'nullable|string|max:60',
        ]);
    }
}
