<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Moment;
use App\Models\Photo;
use App\Support\CollageBuilder;
use App\Support\WrappedBuilder;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class WrappedController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(WrappedBuilder::all()->values());
    }

    public function show(string $wrappedId): JsonResponse
    {
        $wrapped = WrappedBuilder::find($wrappedId);

        if (! $wrapped) {
            throw new NotFoundHttpException("Wrapped {$wrappedId} neexistuje.");
        }

        return response()->json($wrapped);
    }

    /** Koláž za jeden mesiac — formát story, pripravená na zdieľanie. */
    public function collage(string $wrappedId): JsonResponse
    {
        $wrapped = WrappedBuilder::find($wrappedId);

        if (! $wrapped) {
            throw new NotFoundHttpException("Wrapped {$wrappedId} neexistuje.");
        }

        $start = Carbon::createFromFormat('Y-m-d', $wrappedId.'-01')->startOfMonth();

        // Podtitul je len headline — počet fotiek už obsahuje, inak by tam bol dvakrát.
        return $this->render(
            self::bestPhotos($start, $start->copy()->endOfMonth()),
            $wrapped['label'],
            $wrapped['headline'],
        );
    }

    /** Koláž za celý rok — pre ročný Wrapped. */
    public function yearCollage(Request $request, int $year): JsonResponse
    {
        // Rok vzťahu nezačína 1. januára. Appka preto pošle presné obdobie
        // (from/to); bez neho ostáva kalendárny rok, ako to používa web.
        $range = $request->validate([
            'from' => 'nullable|date_format:Y-m-d|required_with:to',
            'to' => 'nullable|date_format:Y-m-d|required_with:from|after_or_equal:from',
        ]);

        $start = isset($range['from'])
            ? Carbon::createFromFormat('Y-m-d', $range['from'])->startOfDay()
            : Carbon::create($year, 1, 1)->startOfDay();
        $end = isset($range['to'])
            ? Carbon::createFromFormat('Y-m-d', $range['to'])->endOfDay()
            : $start->copy()->endOfYear();

        // Rok vzťahu zasahuje do dvoch kalendárnych — s jedným letopočtom v nadpise
        // vyzerali fotky z predošlého decembra ako chyba.
        $calendar = $start->isSameDay($start->copy()->startOfYear()) && $end->isSameDay($start->copy()->endOfYear());

        return $this->render(
            self::bestPhotos($start, $end),
            $calendar ? "náš rok {$start->year}" : 'náš rok',
            $calendar ? 'S+M Wrapped' : $start->format('j. n. Y').' – '.$end->format('j. n. Y'),
        );
    }

    private function render(array $paths, string $title, ?string $subtitle): JsonResponse
    {
        $key = CollageBuilder::make($paths, $title, $subtitle);

        return response()->json([
            'url' => $key ? Storage::disk(config('filesystems.media'))->url($key) : null,
            'photos' => count($paths),
        ]);
    }

    /**
     * Fotky do koláže: len z momentov v danom období, pripnuté majú prednosť.
     * Videá vynechávame — poster býva menej vydarený než skutočná fotka.
     *
     * @return string[]
     */
    private static function bestPhotos(Carbon $from, Carbon $to): array
    {
        $momentIds = Moment::whereBetween('date_start', [$from->toDateString(), $to->toDateString()])->pluck('id');

        if ($momentIds->isEmpty()) {
            return [];
        }

        return Photo::where('photoable_type', Moment::class)
            ->whereIn('photoable_id', $momentIds)
            ->where('kind', 'image')
            ->orderByDesc('is_pinned')
            ->orderByDesc('is_cover')
            ->orderBy('sort_order')
            ->limit(4)
            ->pluck('path')
            ->all();
    }
}
