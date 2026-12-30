<?php

declare(strict_types=1);

// Nur über „docker compose exec -T web php < docker/seed.php“ aufrufen.
if (PHP_SAPI !== 'cli' || !is_file('/.dockerenv') || !getenv('N3_DB_PASSWORD')) {
    exit(1);
}
require '/var/www/html/src/bootstrap.php';
$db = $config['db'];
if ($db['host'] !== 'db' || $db['name'] !== 'n3_test' || $db['table_prefix'] !== 'n3_essen_') {
    throw new RuntimeException('Dieses Skript ist nur für die lokale Testdatenbank vorgesehen.');
}

$pdo = Database::connect($db);
$repo = new AppRepository($pdo, $db['table_prefix']);
$service = new AppService($repo);
$now = new DateTimeImmutable();
$weekday = current_weekday_key();
$settings = $repo->getSettings();
$excluded = !empty($settings['exclude_last_week_supplier_' . $weekday])
    ? (int) ($settings['last_supplier_id_' . $weekday] ?? 0) : 0;
$paypal = $service->activePaypalLinkForWeekday($settings, $weekday) !== null;

if ($repo->hasStaleDailyDataBefore($now->format('Y-m-d 00:00:00'))) {
    throw new RuntimeException('Öffne zuerst die Startseite für den regulären Tageswechsel.');
}

// Name, Kategorie, Bestellverfahren, Öffnungstage und bisherige Sternebewertungen.
$suppliers = [
    'pizza' => ['Pizzeria Forno Rosso', 'Italienisch', 'Sammelbestellung telefonisch durchgeben. Pizzen mit Nummer und Größe angeben. Abholung am Seiteneingang.', '', [5,4,5,4,5,5,3,5,4,5,5,4]],
    'pasta' => ['Pasta am Stadtgraben', 'Italienisch', 'Abholung im Lokal. Für glutenfreie Pasta vorab nachfragen.', 'tuesday,wednesday,thursday,friday,saturday', [4,5,4,4,3,5,4]],
    'greek' => ['Taverne Olivenhain', 'Griechisch', 'Bei Gruppen ab zehn Personen eine Stunde vorher bestellen.', '', [4,3,5,4,4,5,5,4]],
    'burger' => ['Burggraben Burger', 'Burger', 'Bestellung gesammelt aufgeben. Pommes und Soßen separat nennen.', '', [5,4,3,4,4,5,3,4,5]],
    'kebab' => ['Anatolia Grillhaus', 'Döner', 'Vorbestellen und am Tresen abholen. Fleischsorte und Soße angeben.', '', [3,4,4,5,3,4]],
    'wok' => ['Wok & Reis', 'Asiatisch', 'Gerichtnummer, Beilage und Schärfegrad angeben. Lieferung zum Haupteingang.', '', [5,4,4,5,5,4,5,4,5,4]],
    'sushi' => ['Koi Sushi Bar', 'Asiatisch', 'Nur Vorbestellung zur Abholung am Wochenende.', 'friday,saturday,sunday', [5,5,4,5]],
    'curry' => ['Masala Küche', 'Indisch', 'Schärfegrad je Gericht nennen. Reis ist im Preis enthalten.', 'monday,tuesday,wednesday,thursday,friday', [4,5,4,3,5,5,4]],
    'falafel' => ['Sesam & Minze', 'Levantinisch', 'Bestellung im Laden abholen. Dips getrennt verpacken lassen.', '', []],
    'closed' => ['Burgerwerk Süd', 'Burger', 'Wegen Umbau vorübergehend geschlossen.', '', [2,3,4,3,3]],
];

// Pro Mitglied höchstens zwei Stimmen in verschiedenen Kategorien.
$ballots = [
    ['pizza','wok'], ['pizza','burger'], ['wok','greek'], ['pizza','curry'],
    ['pizza','falafel'], ['burger','wok'], ['pizza','greek'], ['kebab','pizza'],
    ['pizza'], ['wok','pizza'], ['pasta','burger'], ['pizza','curry'],
    ['greek','wok'], ['burger'], ['falafel','kebab'],
];

// Mitglied, Name, Nummer, Gericht, Größe, Preis, Zahlungsart, bezahlt, Bemerkung.
$orders = [
    [0, 'Lea', '12', 'Pizza Margherita', '30 cm', '8.90', 'paypal', 1, ''],
    [1, 'Tobi', '18', 'Pizza Salame', '32 cm', '11.50', 'bar', 0, 'Gut durchbacken'],
    [2, 'Kim', '41', 'Spaghetti Aglio e Olio', '', '10.50', 'paypal', 1, 'Wenig Chili'],
    [3, 'Jonas', '26', 'Pizza Diavola', '32 cm', '12.90', 'bar', 1, 'Extra scharf'],
    [4, 'Mira', '22', 'Pizza Verdure', '30 cm', '11.90', 'paypal', 0, 'Ohne Auberginen'],
    [5, 'Chris', '45', 'Lasagne al forno', '', '12.50', 'bar', 0, ''],
    [6, 'Özge', '16', 'Pizza Funghi', '26 cm', '9.00', 'paypal', 1, ''],
    [7, 'Ben', '29', 'Calzone', 'Groß', '12.00', 'bar', 1, 'Ohne Schinken'],
    [8, 'Franzi', '32', 'Pizza Rucola e Parmigiano', '30 cm', '13.50', 'paypal', 1, 'Rucola getrennt verpacken'],
    [9, 'Alex K.', '7', 'Insalata mista', 'Groß', '7.50', 'bar', 0, 'Dressing separat'],
    [9, 'Alex K.', '3', 'Pizzabrot mit Knoblauch', '26 cm', '4.90', 'bar', 0, ''],
    [10, 'Nico', '48', 'Penne all’Arrabbiata', '', '10.90', 'paypal', 0, ''],
    [11, 'Sam', '12', 'Pizza Margherita', '32 cm', '10.50', 'bar', 1, 'Mit zusätzlichem Basilikum'],
    [0, 'Lea', '', 'Tiramisu', '1 Stück', '5.50', 'paypal', 1, ''],
];

$pdo->beginTransaction();
try {
    $categories = array_column($repo->categories(), 'id', 'name');
    $known = array_column($repo->allSuppliers(), 'id', 'name');
    $ids = [];
    $rating = $pdo->prepare('INSERT INTO n3_essen_supplier_ratings
        (vote_token, supplier_id, rating, created_at, updated_at) VALUES (?, ?, ?, ?, ?)');
    foreach ($suppliers as $key => [$name, $category, $method, $days]) {
        if (isset($known[$name])) {
            $ids[$key] = (int) $known[$name];
            continue;
        }
        if (!isset($categories[$category])) {
            $repo->upsertCategory(null, $category);
            $categories[$category] = (int) $pdo->lastInsertId();
        }
        $repo->upsertSupplier([
            'name' => $name, 'category_id' => $categories[$category], 'order_method' => $method,
            'menu_url' => '', 'available_weekdays' => $days, 'is_active' => (int) ($key !== 'closed'),
        ]);
    }

    $byName = array_column($repo->allSuppliers(), 'id', 'name');
    foreach ($suppliers as $key => [$name, , , $days, $stars]) {
        if (isset($known[$name])) continue;
        $ids[$key] = (int) $byName[$name];
        $lastDelivery = $now->modify('-1 day');
        while ($days !== '' && !in_array(strtolower($lastDelivery->format('l')), explode(',', $days), true)) {
            $lastDelivery = $lastDelivery->modify('-1 day');
        }
        foreach ($stars as $index => $score) {
            $weeks = intdiv($index, 4);
            $at = $lastDelivery->modify("-$weeks weeks")->setTime(19, ($index * 13 + 7) % 60)->format('Y-m-d H:i:s');
            $rating->execute(["demo-rating-$index", $ids[$key], $score, $at, $at]);
        }
    }

    $available = array_column($repo->suppliers(), 'category_id', 'id');
    $dayEnabled = empty($settings['day_disabled_' . $weekday]);
    if ($dayEnabled) {
        foreach ($ballots as $member => $choices) {
            $token = "demo-member-$member";
            if ($repo->voteCountForToken($token)) continue;
            $used = [];
            foreach ($choices as $key) {
                $id = $ids[$key];
                if ($id === $excluded || !isset($available[$id]) || isset($used[$available[$id]])) continue;
                $repo->recordVote($token, $id);
                $used[$available[$id]] = true;
            }
        }
    }

    $winner = $service->winner($settings);
    if ($dayEnabled && (int) ($winner['id'] ?? 0) === $ids['pizza'] && !$repo->orders()) {
        foreach ($orders as [$member, $name, $number, $dish, $size, $price, $method, $paid, $note]) {
            $repo->createOrder([
                'created_by_token' => "demo-member-$member", 'nickname' => $name,
                'dish_no' => $number, 'dish_name' => $dish, 'dish_size' => $size, 'price' => $price,
                'payment_method' => $paypal ? $method : 'bar', 'is_paid' => $paid, 'note' => $note,
            ]);
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

printf("%d Lieferanten, %d Bestellungen. Aktuell vorn: %s\n",
    count($repo->allSuppliers()), count($repo->orders()), $winner['name'] ?? 'niemand');
