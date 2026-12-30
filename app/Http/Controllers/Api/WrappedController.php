<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Moment;
use App\Models\Photo;
use App\Support\CollageBuilder;
use App\Support\Settings;
use App\Support\WrappedBuilder;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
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

    /**
     * Ručne zalomený časopis roka. Appka sa naň pýta na konci ročného Wrapped
     * a keď nie je (`url` je null), ponúkne namiesto neho ten, čo skladá sama.
     */
    public function yearMagazine(int $year): JsonResponse
    {
        $path = Settings::get(self::magazineKey($year));

        return response()->json([
            'url' => $path ? Storage::disk(config('filesystems.media'))->url($path) : null,
        ]);
    }

    /** Nahrá (alebo vymení) PDF časopisu. Partnerovi sa neohlasuje — má to byť prekvapenie. */
    public function storeYearMagazine(Request $request, int $year): JsonResponse
    {
        // Strop je pod limitom na veľkosť požiadavky na serveri (100 MB).
        $request->validate(['file' => 'required|file|mimetypes:application/pdf|max:81920']);

        $disk = Storage::disk(config('filesystems.media'));
        $key = self::magazineKey($year);
        $old = Settings::get($key);

        // Adresa sa nesmie dať uhádnuť: médiá sú na verejnej doméne a stráži ich len jej tvar.
        // Príponu nemá zámerne — adresu s .pdf si Android pýta otvoriť v Disku a nič sa nestiahne.
        $path = $disk->putFileAs('magazines', $request->file('file'), Str::uuid()->toString(), [
            'ContentType' => 'application/pdf',
            // Podľa tohto ho prehliadač na Androide rovno stiahne a dá mu ľudské meno.
            'ContentDisposition' => 'attachment; filename="S+M '.$year.'.pdf"',
        ]);

        // Disk chybu len vráti. Tlačidlo by potom sťahovalo súbor, ktorý neexistuje.
        if (! $path) {
            throw new RuntimeException('Časopis sa nepodarilo uložiť.');
        }

        Settings::set($key, $path);

        if ($old) {
            $disk->delete($old);
        }

        return $this->yearMagazine($year)->setStatusCode(201);
    }

    private static function magazineKey(int $year): string
    {
        return 'year_magazine_'.$year;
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
