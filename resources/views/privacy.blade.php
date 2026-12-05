@php
    // Odkaz sa skladá tu, nie cez @if vo vete: Blade direktívu prilepenú
    // k slovu („prevádzkovateľa@if") neberie ako direktívu a medzera pred
    // ňou by zasa ostala pred bodkou.
    $kontakt = config('app.privacy_contact');
    $odkaz = $kontakt ? '<a href="mailto:' . e($kontakt) . '">' . e($kontakt) . '</a>' : '';
    $kontaktSk = $kontakt ? ' na adrese ' . $odkaz : '';
    $kontaktEn = $kontakt ? ' at ' . $odkaz : '';
@endphp
<!DOCTYPE html>
<html lang="sk">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#fafaf7">
        <title>Pravidlá ochrany súkromia — S+M</title>
        {{-- Štýl je priamo tu: stránka nesmie závisieť od buildu SPA ani od prihlásenia --}}
        <style>
            :root { --paper: #fafaf7; --ink: #1f2a22; --muted: #6b746d; --green: #285137; --line: #e3e3dc; }
            * { box-sizing: border-box; }
            body { margin: 0; background: var(--paper); color: var(--ink);
                   font: 16px/1.65 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
            main { max-width: 680px; margin: 0 auto; padding: 48px 20px 80px; }
            h1 { font-size: 30px; line-height: 1.2; margin: 0 0 6px; color: var(--green); }
            h2 { font-size: 19px; margin: 36px 0 8px; color: var(--green); }
            p, li { margin: 0 0 10px; }
            ul { padding-left: 20px; margin: 0 0 10px; }
            a { color: var(--green); }
            .meta { color: var(--muted); font-size: 14px; margin-bottom: 28px; }
            hr { border: 0; border-top: 1px solid var(--line); margin: 44px 0 0; }
        </style>
    </head>
    <body>
        <main>
            <h1>Pravidlá ochrany súkromia</h1>
            <p class="meta">Aplikácia S+M (com.kingerdev.sm) · platné od 5. decembra 2026</p>

            <p>
                S+M je súkromná aplikácia pre pár: spoločné momenty s fotkami, krátke poznámky,
                zoznam plánov, mapa navštívených miest, koláže a časopisy. Nie je to sociálna sieť —
                obsah vidia iba prihlásení používatelia toho istého účtu páru. Účty zakladá
                prevádzkovateľ, v aplikácii sa nedá zaregistrovať.
            </p>

            <h2>Aké údaje aplikácia spracúva</h2>
            <ul>
                <li><strong>Účet:</strong> prihlasovacie meno, zobrazované meno a heslo (uložené len ako nezvratný odtlačok).</li>
                <li><strong>Obsah, ktorý sami vložíte:</strong> fotky a videá, názvy, dátumy a miesta momentov, poznámky, správy pod fotkami, plány, udalosti, kapsuly, koláže a časopisy.</li>
                <li><strong>Miesta:</strong> len tie, ktoré k momentu sami zadáte. Aplikácia nezisťuje polohu zariadenia.</li>
                <li><strong>Nastavenia:</strong> napríklad čas pripomienok. Pripomienky sú miestne oznámenia naplánované v zariadení.</li>
                <li><strong>Adresa zariadenia pre oznámenia:</strong> ak oznámenia povolíte, aplikácia uloží na server technický identifikátor (push token), na ktorý sa vám doručí správa, keď váš partner vytvorí koláž alebo časopis, alebo vám odpovie pod momentom či poznámkou.</li>
                <li><strong>Záznamy o chybách:</strong> keď aplikácia spadne, odošle text chyby, obrazovku, na ktorej sa stala, verziu aplikácie, systém (Android/iOS) a meno prihláseného používateľa.</li>
            </ul>
            <p>
                Aplikácia neobsahuje reklamu, analytické ani sledovacie nástroje a nečíta kontakty,
                polohu ani mikrofón. Ku galérii zariadenia pristupuje iba vtedy, keď vyberáte fotky
                alebo videá na nahratie, alebo keď si ukladáte hotovú koláž či časopis.
            </p>

            <h2>Na čo sa údaje používajú</h2>
            <p>
                Výhradne na fungovanie aplikácie: prihlásenie, zobrazenie vášho obsahu vám a vášmu
                partnerovi a na opravu chýb. Údaje sa nepredávajú, nepoužívajú na reklamu ani na
                profilovanie.
            </p>

            <h2>Kde sú údaje uložené a kto k nim má prístup</h2>
            <ul>
                <li>Údaje sú na serveri prevádzkovateľa a prenášajú sa šifrovane (HTTPS).</li>
                <li>Fotky a videá sú uložené v úložisku Cloudflare R2 (Cloudflare, Inc.), ktoré ich pre prevádzkovateľa len uchováva a doručuje.</li>
                <li>Oznámenia o novom obsahu doručuje služba Expo (650 Industries, Inc.) cez Firebase Cloud Messaging (Google) na Androide a Apple Push Notification service na iOS. Prechádza cez ne text oznámenia: kto čo vytvoril a názov koláže či časopisu, pri odpovedi jej text.</li>
                <li>Mapu na Androide vykresľuje Google Maps, na iOS Apple Maps. Poskytovateľ mapy pri tom dostane bežné technické údaje (napr. IP adresu) a zobrazovanú oblasť mapy.</li>
            </ul>
            <p>S nikým ďalším sa údaje nezdieľajú. Obsah opustí aplikáciu len vtedy, keď ho sami zdieľate alebo uložíte.</p>

            <h2>Ako dlho sa údaje uchovávajú a ako ich vymazať</h2>
            <p>
                Obsah ostáva uložený, kým ho nevymažete. Momenty, fotky, poznámky, správy, koláže
                aj časopisy sa dajú vymazať priamo v aplikácii; vymazaním sa odstránia zo servera.
                Záznamy o chybách sa uchovávajú najviac 30 dní.
            </p>
            <p>
                O vymazanie celého účtu a všetkých údajov, o ich kópiu alebo opravu môžete požiadať
                prevádzkovateľa{!! $kontaktSk !!}.
                Žiadosť vybavíme do 30 dní.
            </p>

            <h2>Deti</h2>
            <p>Aplikácia nie je určená deťom mladším ako 16 rokov a vedome ich údaje nespracúva.</p>

            <h2>Vaše práva</h2>
            <p>
                Podľa nariadenia GDPR máte právo na prístup k údajom, ich opravu, vymazanie,
                obmedzenie spracúvania a prenos, a právo podať sťažnosť na Úrad na ochranu osobných
                údajov Slovenskej republiky.
            </p>

            <h2>Zmeny pravidiel</h2>
            <p>Ak sa pravidlá zmenia, nová verzia bude zverejnená na tejto adrese s novým dátumom platnosti.</p>

            <hr>

            <h2 lang="en">Summary in English</h2>
            <p lang="en">
                S+M is a private app for a couple. It stores the account (username, display name,
                hashed password) and the content users add themselves: photos, videos, notes,
                messages and replies, places they type in, plans, collages and magazines. It does not read
                device location, contacts or microphone, and contains no ads, analytics or
                tracking. Crash reports (error text, screen, app version, platform, username) are
                sent to the operator's server. Data is transferred over HTTPS, media is stored in
                Cloudflare R2, and maps are rendered by Google Maps (Android) or Apple Maps (iOS).
                If notifications are allowed, a push token is stored and notification text (who added
                what, and its title) is delivered through Expo, Firebase Cloud Messaging and Apple
                Push Notification service.
                Data is not sold or shared with anyone else. Content can be deleted in the app;
                deletion of the whole account and all data can be requested from the
                operator{!! $kontaktEn !!}.
            </p>
        </main>
    </body>
</html>
