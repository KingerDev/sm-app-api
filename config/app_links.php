<?php

/*
 * Prepojenie domény s natívnou appkou.
 *
 * NFC nálepka na vytlačenej fotke obsahuje odkaz https://…/f/<id fotky>. Aby ho
 * telefón otvoril v appke a nie v prehliadači, musí doména potvrdiť, že k appke
 * patrí. Nie je to nič tajné — obe hodnoty server aj tak zverejňuje.
 */
return [
    // Cesty, ktoré smie appka prevziať. Zvyšok domény ostáva webu.
    'path' => '/f/*',

    'ios' => [
        'team_id' => env('APPLE_TEAM_ID', '8979DY9DCV'),
        'bundle_id' => 'com.kingerdev.sm',
    ],

    'android' => [
        'package' => 'com.kingerdev.sm',
        // SHA-256 podpisu, oddelené čiarkou. Appku z Google Play podpisuje Google
        // vlastným kľúčom, takže tu musí byť jeho odtlačok, nie ten z EAS.
        'sha256' => array_values(array_filter(array_map('trim', explode(',', (string) env('ANDROID_CERT_SHA256', ''))))),
    ],
];
