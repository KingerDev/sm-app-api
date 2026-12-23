<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Súbory, podľa ktorých iOS a Android overia, že odkazy z NFC nálepiek smie
 * otvárať appka. Sú to cesty, nie súbory v `public/`: iOS ho chce bez prípony,
 * a ten by nginx poslal s nesprávnym typom obsahu.
 */
class AppLinksController extends Controller
{
    public function apple(): JsonResponse
    {
        $ios = config('app_links.ios');

        return response()->json([
            'applinks' => [
                'details' => [[
                    'appIDs' => [$ios['team_id'] . '.' . $ios['bundle_id']],
                    'components' => array_map(fn ($path) => ['/' => $path], config('app_links.paths')),
                ]],
            ],
        ], options: JSON_UNESCAPED_SLASHES);
    }

    public function android(): JsonResponse
    {
        $android = config('app_links.android');

        // Bez odtlačku by bol záznam neplatný — radšej prázdny zoznam
        if (! $android['sha256']) {
            return response()->json([]);
        }

        return response()->json([[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => $android['package'],
                'sha256_cert_fingerprints' => $android['sha256'],
            ],
        ]], options: JSON_UNESCAPED_SLASHES);
    }
}
