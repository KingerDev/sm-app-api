<?php

namespace App\Support;

use App\Models\Voice;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Prijatie a uloženie hlasovky — rovnaké pre chvíľku, moment aj rozhovor. */
class Voices
{
    /**
     * Čo o nahrávke povie `fileinfo`. Tá istá .m4a je raz `audio/x-m4a` (iPhone)
     * a raz `video/mp4` (Android) — kontajner je rovnaký a či je v ňom obraz,
     * sa z hlavičky nepozná.
     */
    private const MIMES = 'audio/mp4,audio/x-m4a,audio/m4a,video/mp4,audio/aac,audio/x-hx-aac-adts,'
        .'audio/mpeg,audio/wav,audio/x-wav,audio/webm,video/webm,audio/ogg,audio/3gpp,video/3gpp';

    /** Pravidlá pre polia, ktorými hlasovka prichádza. */
    public static function rules(bool $required = false): array
    {
        return [
            'audio'          => ($required ? 'required' : 'nullable').'|file|mimetypes:'.self::MIMES.'|max:20480',
            'audio_duration' => 'required_with:audio|integer|min:1|max:3600',
            // stĺpčeky vlny ako „12,40,85" — pole by bolo vo formulári desiatky polí
            'audio_peaks'    => ['nullable', 'string', 'max:400', 'regex:/^\d{1,3}(,\d{1,3})*$/'],
        ];
    }

    /** Uloží súbor a priradí ho tomu, komu patrí. Bez priloženého zvuku nerobí nič. */
    public static function attach(Relation $to, Request $request): ?Voice
    {
        $file = $request->file('audio');

        if (! $file) {
            return null;
        }

        return $to->create([
            'who' => $request->user()->name,
            'path' => self::store($file),
            'duration' => (int) $request->input('audio_duration'),
            'peaks' => self::peaks($request->input('audio_peaks')),
        ]);
    }

    private static function store(UploadedFile $file): string
    {
        // Prípona podľa obsahu: iPhone podľa nej volí, ako súbor čítať, a zvuk
        // s menom .mp4 by niekde skončil ako video.
        [$ext, $type] = match (true) {
            in_array($file->getMimeType(), ['audio/mp4', 'audio/x-m4a', 'audio/m4a', 'video/mp4'], true) => ['m4a', 'audio/mp4'],
            in_array($file->getMimeType(), ['audio/webm', 'video/webm'], true) => ['webm', 'audio/webm'],
            in_array($file->getMimeType(), ['audio/3gpp', 'video/3gpp'], true) => ['3gp', 'audio/3gpp'],
            default => [$file->extension() ?: 'm4a', $file->getMimeType()],
        };

        $path = 'audio/voices/'.Str::uuid()->toString().'.'.$ext;

        // Disk chybu len vráti. Prázdna správa bez zvuku by vyzerala ako odoslaná.
        if (! Storage::disk(config('filesystems.media'))->put($path, $file->getContent(), ['ContentType' => $type])) {
            throw new RuntimeException('Hlasovku sa nepodarilo uložiť.');
        }

        return $path;
    }

    /** @return array<int, int>|null */
    private static function peaks(?string $raw): ?array
    {
        return filled($raw) ? array_map(fn ($p) => min(100, (int) $p), explode(',', $raw)) : null;
    }
}
