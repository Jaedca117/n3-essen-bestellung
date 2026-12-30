<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

[, $mode, $revision] = $argv;
$seed = $mode === 'seed';
require ($seed ? '/old' : dirname(__DIR__)) . '/src/AppRepository.php';
$db = new PDO('mysql:host=127.0.0.1;dbname=upgrade;charset=utf8mb4', 'upgrade', 'upgrade', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$db->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");
$legacy = $revision === 'a13d2e6';
$prefix = $legacy ? 'test_n3_essen_' : 'n3_essen_';
$order = [
    'nickname' => 'Anna', 'dish_name' => 'Pizza Funghi', 'dish_no' => '42', 'dish_size' => '30 cm',
    'price' => '12.50', 'payment_method' => 'bar', 'is_paid' => 1, 'note' => 'ohne Knoblauch',
    'created_by_token' => 'anna',
];

if ($seed) {
    $repo = new AppRepository($db, $prefix);
    $repo->saveSetting('daily_note', 'Treffpunkt im Saal');
    $repo->saveSetting('voting_end_time_monday', '15:45');
    $repo->createAdminUser('orga1', password_hash('Testpasswort', PASSWORD_DEFAULT), 'orga', 'monday,friday');
    $repo->upsertSupplier([
        'category_id' => 1, 'name' => 'La Piazza', 'menu_url' => '', 'order_method' => 'Telefon',
        'is_active' => 1, 'available_weekdays' => 'monday,friday',
    ]);
    $repo->recordVote('anna', 1);
    $repo->recordSupplierRating('anna', 1, 4);
    $repo->createOrder($order);
    exit;
}

$before = $db->query("SELECT * FROM `{$prefix}orders`")->fetch();
$repo = new AppRepository($db, $prefix);
check($before === $repo->findOrderByIdAndOwnerToken(1, 'anna'), 'Alte Bestellung verändert');
check(!$repo->findOrderByIdAndOwnerToken(1, 'fremd'), 'Fremdzugriff möglich');
check($repo->voteCountForToken('anna') === 1, 'Stimme fehlt');
check($repo->supplierRatingStatsBySupplierId()[1]['avg'] === 4.0, 'Bewertung fehlt');
check($repo->allSuppliers()[0]['available_weekdays'] === 'friday,monday', 'Restauranttage verändert');
$user = $repo->findAdminByUsername('orga1');
check($user['role'] === 'orga' && $user['editable_weekdays'] === 'friday,monday'
    && password_verify('Testpasswort', $user['password_hash']), 'Orga-Konto verändert');
$settings = $repo->getSettings();
check($settings['daily_reset_time'] === '10:30:00' && $settings['voting_end_time_monday'] === '15:45'
    && $settings['daily_note'] === 'Treffpunkt im Saal', 'Einstellungen überschrieben');

// Zwei neue Bestellungen decken auch Kollisionen durch leere UNIQUE-Werte auf.
foreach (['ben', 'mira'] as $owner) {
    $repo->createOrder(['created_by_token' => $owner, 'nickname' => ucfirst($owner)] + $order);
}
$repo = new AppRepository($db, $prefix);
check(count($repo->orders()) === 3 && $repo->findOrderById(1) === $before, 'Wiederholung verändert Daten');
if ($legacy) {
    $new = $repo->findOrderById(2);
    check($new['public_id'] === null && $new['edit_token'] === null, 'Alte Kennungen weiterhin erforderlich');
}
$repo->updateOrderByIdAndOwnerToken(1, 'anna', ['dish_name' => 'Pasta'] + $order);
check($repo->findOrderById(1)['dish_name'] === 'Pasta', 'Alte Bestellung nicht bearbeitbar');
$repo->deleteOrderByIdAndOwnerToken(2, 'ben');
check(count($repo->orders()) === 2, 'Neue Bestellung nicht löschbar');
echo "Update von $revision bestanden\n";
