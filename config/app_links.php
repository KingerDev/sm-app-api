<?php

/*
 * Prepojenie domény s natívnou appkou.
 *
 * NFC nálepka obsahuje odkaz https://…/f/<id fotky> alebo /t/<druh>/<id>. Aby ho
 * telefón otvoril v appke a nie v prehliadači, musí doména potvrdiť, že k appke
 * patrí. Nie je to nič tajné — obe hodnoty server aj tak zverejňuje.
 */
return [
    // Cesty, ktoré smie appka prevziať. Zvyšok domény ostáva webu.
    'paths' => ['/f/*', '/t/*'],

    'ios' => [
        // Tím, ktorým je appka naozaj podpísaná — každý projekt môže mať iný. Overíš
        // ho v hotovom .ipa: codesign -d --entitlements - Payload/SM.app. Pri
        // nesprávnom telefón nič nenahlási, len namiesto appky otvorí web.
        'team_id' => 'KLC4S39JH8',
        'bundle_id' => 'com.kingerdev.sm',
    ],

    'android' => [
        'package' => 'com.kingerdev.sm',
        // SHA-256 podpisu, oddelené čiarkou. Appku z Google Play podpisuje Google
        // vlastným kľúčom, takže tu musí byť jeho odtlačok, nie ten z EAS.
        'sha256' => array_values(array_filter(array_map('trim', explode(',', (string) env('ANDROID_CERT_SHA256', ''))))),
    ],
];
