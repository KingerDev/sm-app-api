<?php

namespace App\Console\Commands;

use App\Models\BucketCategory;
use App\Models\BucketItem;
use App\Models\Country;
use App\Models\Event;
use App\Models\Moment;
use App\Models\Note;
use App\Models\User;
use App\Models\WishlistItem;
use App\Support\Settings;
use App\Support\SkDate;
use App\Support\Space;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Založí testovací účet vo vlastnom priestore — pre kontrolu v Google Play
 * a App Store. Kontrolór sa ním prihlási a uvidí vymyslené dáta, nie naše.
 *
 * Demo seedery (`DemoSeeder`) sa tu zámerne nepoužívajú: tabuľky najprv
 * vyprázdnia (`truncate`), čo by na produkcii zmazalo naše momenty.
 *
 * Príklad:
 *   php artisan demo:account
 *   php artisan demo:account recenzent --password=NejakeHeslo123
 */
class CreateDemoAccount extends Command
{
    protected $signature = 'demo:account
        {username=demo : Prihlasovacie meno testovacieho účtu}
        {--password= : Heslo; bez neho sa vygeneruje}';

    protected $description = 'Založí testovací účet s vlastnými vymyslenými dátami';

    public function handle(): int
    {
        $username = mb_strtolower(trim($this->argument('username')));

        if (User::whereRaw('LOWER(username) = ?', [$username])->exists()) {
            $this->error("Účet „{$username}\" už existuje. Zvoľ iné meno.");

            return self::FAILURE;
        }

        $password = $this->option('password') ?: Str::password(14, symbols: false);

        if (mb_strlen($password) < 8) {
            $this->error('Heslo musí mať aspoň 8 znakov.');

            return self::FAILURE;
        }

        // Nový priestor je vždy o jedno vyšší než posledný — nikdy nie náš
        $space = max((int) User::max('space_id'), Space::OURS) + 1;

        // Účty sú dva, lebo appka ráta s párom (darčeky, „kto písal viac").
        // Kontrolórovi stačí ten prvý.
        foreach ([['M', $username], ['S', $username.'-s']] as [$name, $login]) {
            User::create([
                'name' => $name,
                'username' => $login,
                'email' => "{$login}@demo.invalid",
                'password' => $password,
                'space_id' => $space,
            ]);
        }

        Space::run($space, fn () => $this->seed());

        $this->info("Testovací účet je založený (priestor {$space}).");
        $this->line("  meno:  {$username}");
        $this->line("  heslo: {$password}");
        $this->line("  druhý z páru: {$username}-s (rovnaké heslo)");

        return self::SUCCESS;
    }

    /** Vymyslený obsah, aby appka po prihlásení nebola prázdna. */
    private function seed(): void
    {
        $today = Carbon::today();

        Settings::set('together_since', $today->copy()->subMonths(20)->toDateString());
        Settings::set('total_photos', '0');
        Settings::set('mascot_variant', 'pebbles');

        $moments = [
            ['Víkend vo Viedni', 'Viedeň, Rakúsko', 60, 2, 'Káva, múzeá a dlhá prechádzka popri Dunaji.'],
            ['Túra na Chopok', 'Nízke Tatry, Slovensko', 130, 0, 'Hore fúkalo, ale výhľad stál za to.'],
            ['Prvý spoločný koncert', 'Bratislava, Slovensko', 210, 0, null],
            ['Leto pri mori', 'Split, Chorvátsko', 300, 5, 'Týždeň bez budíka.'],
        ];

        foreach ($moments as $i => [$title, $place, $daysAgo, $length, $description]) {
            $start = $today->copy()->subDays($daysAgo);
            $end = $length ? $start->copy()->addDays($length) : null;

            Moment::create([
                'slug' => Str::slug($title),
                'title' => $title,
                'place' => $place,
                'place_short' => Str::before($place, ','),
                'date_start' => $start,
                'date_end' => $end,
                'date_display' => SkDate::display($start, $end),
                'date_short' => SkDate::short($start),
                'who' => 'spolu',
                'seed' => 'demo-'.($i + 1),
                'description' => $description,
                'sort_order' => 0,
            ]);
        }

        $notes = [
            ['Dnes si mi uvarila najlepšie cestoviny na svete.', 'M', 3],
            ['Prechádzka po daždi, dúha nad mestom.', 'S', 9],
            ['Kúpili sme lístky na leto!', 'spolu', 16],
            ['Pozreli sme celý seriál za jeden večer.', 'S', 24],
            ['Ráno si mi nechal odkaz na chladničke.', 'S', 41],
        ];

        foreach ($notes as [$text, $who, $daysAgo]) {
            Note::create(['text' => $text, 'who' => $who, 'date' => $today->copy()->subDays($daysAgo)]);
        }

        $bucket = [
            ['travel', '✈️', 'Cestovanie', [['Vidieť polárnu žiaru', false], ['Roadtrip po Taliansku', false], ['Víkend vo Viedni', true]]],
            ['food', '🍜', 'Jedlo', [['Uvariť spolu ramen', true], ['Ochutnať pravú neapolskú pizzu', false]]],
            ['us', '♡', 'My dvaja', [['Spoločný fotoalbum', false], ['Naučiť sa tancovať', false]]],
        ];

        foreach ($bucket as $order => [$slug, $icon, $name, $items]) {
            $category = BucketCategory::create(['slug' => $slug, 'icon' => $icon, 'name' => $name, 'sort_order' => $order]);

            foreach ($items as $j => [$text, $done]) {
                BucketItem::create([
                    'bucket_category_id' => $category->id,
                    'text' => $text,
                    'is_done' => $done,
                    'sort_order' => $j,
                ]);
            }
        }

        $countries = [
            ['🇸🇰', 'Slovensko', ['Bratislava' => 'prvy-spolocny-koncert', 'Nízke Tatry' => 'tura-na-chopok'], 48.67, 19.70],
            ['🇦🇹', 'Rakúsko', ['Viedeň' => 'vikend-vo-viedni'], 47.52, 14.55],
            ['🇭🇷', 'Chorvátsko', ['Split' => 'leto-pri-mori'], 45.10, 15.20],
        ];

        foreach ($countries as $order => [$flag, $name, $cities, $lat, $lng]) {
            Country::create([
                'flag' => $flag,
                'name' => $name,
                // Tvar mesta je ten istý, aký zapisuje Places::ensureCity()
                'cities' => collect($cities)
                    ->map(fn (string $slug, string $city) => ['name' => $city, 'photos' => 0, 'momentIds' => [$slug]])
                    ->values()->all(),
                'cities_count' => count($cities),
                'lat' => $lat,
                'lng' => $lng,
                'sort_order' => $order,
            ]);
        }

        WishlistItem::create(['name' => 'Island', 'flag' => '🇮🇸', 'note' => 'polárna žiara', 'sort_order' => 0]);
        WishlistItem::create(['name' => 'Japonsko', 'flag' => '🇯🇵', 'note' => 'na jar', 'sort_order' => 1]);

        Event::create([
            'title' => 'Výlet do Prahy',
            'date' => $today->copy()->addDays(21),
            'kind' => 'plan',
            'icon' => '🚆',
        ]);
    }
}
