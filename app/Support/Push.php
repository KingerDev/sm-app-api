<?php

namespace App\Support;

use App\Models\PushToken;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Push notifikácie druhému z páru cez službu Expo.
 *
 * Odosiela sa až po odpovedi (`defer`), aby pomalé alebo nedostupné Expo
 * nespomalilo ukladanie momentu — a chyba tu nikdy nesmie zhodiť požiadavku,
 * ktorá už svoje spravila.
 */
class Push
{
    private const ENDPOINT = 'https://exp.host/--/api/v2/push/send';

    /**
     * Pošle správu všetkým ostatným v priestore autora.
     *
     * @param  string  $target  cieľ pre `navigate()` v appke, napr. `moment:rim-2027`
     */
    public static function toPartner(User $author, string $title, string $body, string $target): void
    {
        $authorId = $author->id;
        $spaceId = $author->space_id;

        defer(function () use ($authorId, $spaceId, $title, $body, $target) {
            try {
                self::send($authorId, $spaceId, $title, $body, $target);
            } catch (Throwable $e) {
                Log::warning('Push sa neodoslal: '.$e->getMessage());
            }
        });
    }

    /** „pridala" pre S, „pridal" pre ostatných — rovnako to skloňuje aj appka. */
    public static function verb(User $author, string $male, string $female): string
    {
        return $author->name === 'S' ? $female : $male;
    }

    private static function send(int $authorId, int $spaceId, string $title, string $body, string $target): void
    {
        $tokens = PushToken::whereIn(
            'user_id',
            User::where('space_id', $spaceId)->where('id', '!=', $authorId)->select('id')
        )->pluck('token');

        if ($tokens->isEmpty()) {
            return;
        }

        $messages = $tokens->map(fn (string $token) => [
            'to' => $token,
            'title' => $title,
            'body' => $body,
            'data' => ['target' => $target],
            'sound' => 'default',
            'channelId' => 'default',
        ])->values();

        $response = Http::timeout(6)->acceptJson()->post(self::ENDPOINT, $messages->all());

        // Odinštalovaná appka: Expo vráti DeviceNotRegistered a token treba
        // zahodiť, inak by sa naň posielalo donekonečna.
        foreach ($response->json('data') ?? [] as $i => $ticket) {
            if (($ticket['details']['error'] ?? null) === 'DeviceNotRegistered' && isset($tokens[$i])) {
                PushToken::where('token', $tokens[$i])->delete();
            }
        }
    }
}
