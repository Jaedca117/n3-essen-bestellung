<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '';
if (preg_match('#/index\.php$#', $requestPath) === 1) {
    $targetPath = (string) preg_replace('#/index\.php$#', '/', $requestPath);
    $query = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);
    header('Location: ' . ($query !== '' ? $targetPath . '?' . $query : $targetPath), true, 301);
    exit;
}

$pdo = Database::connect($config['db']);
$repo = new AppRepository($pdo, (string) ($config['db']['table_prefix'] ?? 'n3_essen_'));
$service = new AppService($repo);
$state = $service->runtimeState();

$message = isset($_SESSION['flash_message']) ? (string) $_SESSION['flash_message'] : null;
$error = isset($_SESSION['flash_error']) ? (string) $_SESSION['flash_error'] : null;
$editOrder = null;
$draft = $_SESSION['order_draft'] ?? [];
$fieldErrors = $_SESSION['order_errors'] ?? [];
unset($_SESSION['order_draft'], $_SESSION['order_errors']);
unset($_SESSION['flash_message'], $_SESSION['flash_error']);

if (empty($_COOKIE['vote_token'])) {
    $voteToken = bin2hex(random_bytes(16));
    setcookie('vote_token', $voteToken, ['expires' => time() + 365 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    $_COOKIE['vote_token'] = $voteToken;
}

if (isset($_GET['edit_id'])) {
    $editId = (int) $_GET['edit_id'];
    if ($editId <= 0) {
        $error = 'Ungültige Bestellung.';
    } else {
        $editOrder = $repo->findOrderByIdAndOwnerToken($editId, (string) $_COOKIE['vote_token']);
        if (!$editOrder) {
            $error = 'Bestellung nicht gefunden oder kein Zugriff.';
        }
    }
}

$settings = $state['settings'];
$voteResults = $service->voteResults($settings);
$winner = $service->winner($settings, $voteResults);
$hasPlacedOrder = $repo->hasOrdersByOwnerToken((string) $_COOKIE['vote_token']);
$hasRatedWinner = $winner ? $repo->hasRatingForTokenAndSupplier((string) $_COOKIE['vote_token'], (int) $winner['id']) : false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $orderId = 0;

    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } elseif ($action === 'vote') {
        $supplierId = (int) ($_POST['supplier_id'] ?? 0);
        if ($state['day_disabled'] || $state['phase'] !== 'voting') {
            $error = 'Die Abstimmung ist geschlossen.';
        } elseif (!$service->canProceed('vote', client_ip())) {
            $error = 'Zu viele Abstimmungen in kurzer Zeit. Warte kurz und versuche es erneut.';
        } elseif (!isset(array_column($voteResults, null, 'id')[$supplierId])) {
            $error = 'Dieses Restaurant steht nicht zur Wahl.';
        } else {
            try {
                $count = $repo->recordVote((string) $_COOKIE['vote_token'], $supplierId);
                $message = $count === 2 ? 'Zweite Stimme gespeichert.' : 'Erste Stimme gespeichert.';
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }
    }

    if ($error === null && in_array($action, ['order_create', 'order_update', 'order_delete'], true)) {
        if ($state['phase'] !== 'ordering') {
            $error = 'Bestellungen sind aktuell nicht möglich.';
        } elseif (!$service->canProceed($action === 'order_create' ? 'order_create' : 'order_update', client_ip())) {
            $error = 'Warte kurz und versuche es erneut.';
        } else {
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $errors = [];
            $payload = [];
            if ($action !== 'order_delete') {
                $payload = [
                    'nickname' => trim((string) ($_POST['nickname'] ?? '')),
                    'dish_no' => trim((string) ($_POST['dish_no'] ?? '')),
                    'dish_name' => trim((string) ($_POST['dish_name'] ?? '')),
                    'dish_size' => trim((string) ($_POST['dish_size'] ?? '')),
                    'price' => (float) ($_POST['price'] ?? 0),
                    'payment_method' => (string) ($_POST['payment_method'] ?? 'bar'),
                    'note' => trim((string) ($_POST['note'] ?? '')),
                ];
                $errors = validate_order_payload($payload, $state['paypal_enabled']);
                if (empty($_POST['confirmed'])) {
                    $errors['confirmed'] = 'Bestätige die verbindliche Bestellung.';
                }
            }

            if ($errors) {
                $_SESSION['order_draft'] = $payload + ['confirmed' => !empty($_POST['confirmed'])];
                $_SESSION['order_errors'] = $errors;
            } elseif ($action === 'order_create') {
                $payload['created_by_token'] = (string) $_COOKIE['vote_token'];
                $repo->createOrder($payload);
                $message = 'Bestellung gespeichert.';
            } elseif ($action === 'order_update') {
                if ($orderId <= 0 || !$repo->findOrderByIdAndOwnerToken($orderId, (string) $_COOKIE['vote_token'])) {
                    $error = 'Bestellung nicht gefunden oder kein Zugriff.';
                } else {
                    $repo->updateOrderByIdAndOwnerToken($orderId, (string) $_COOKIE['vote_token'], $payload);
                    $message = 'Bestellung wurde aktualisiert.';
                }
            } elseif ($action === 'order_delete') {
                if ($orderId <= 0 || !$repo->findOrderByIdAndOwnerToken($orderId, (string) $_COOKIE['vote_token'])) {
                    $error = 'Bestellung nicht gefunden oder kein Zugriff.';
                } else {
                    $repo->deleteOrderByIdAndOwnerToken($orderId, (string) $_COOKIE['vote_token']);
                    $message = 'Bestellung wurde gelöscht.';
                }
            }
        }
    }

    if ($error === null && $action === 'supplier_rating') {
        if ($state['day_disabled']) {
            $error = 'Heute sind keine Aktionen möglich.';
        } elseif ($state['phase'] !== 'closed') {
            $error = 'Bewertungen sind erst nach der Bestellphase möglich.';
        } elseif (!$winner) {
            $error = 'Aktuell gibt es keinen Lieferanten zum Bewerten.';
        } elseif (!$hasPlacedOrder) {
            $error = 'Du kannst erst bewerten, nachdem du eine Bestellung abgegeben hast.';
        } elseif ($hasRatedWinner) {
            $error = 'Du hast diesen Lieferanten bereits bewertet.';
        } elseif (!$service->canProceed('supplier_rating', client_ip())) {
            $error = 'Warte kurz und versuche es erneut.';
        } else {
            $supplierId = (int) ($_POST['supplier_id'] ?? 0);
            $rating = (int) ($_POST['rating'] ?? 0);
            if ((int) $winner['id'] !== $supplierId) {
                $error = 'Ungültiger Lieferant für die Bewertung.';
            } elseif ($rating < 1 || $rating > 5) {
                $error = 'Bitte gib eine Bewertung zwischen 1 und 5 Sternen ab.';
            } else {
                $repo->recordSupplierRating((string) $_COOKIE['vote_token'], $supplierId, $rating);
                $hasRatedWinner = true;
                $message = 'Bewertung gespeichert.';
            }
        }
    }

    if ($message !== null) {
        $_SESSION['flash_message'] = $message;
    }
    if ($error !== null) {
        if (in_array($action, ['order_create', 'order_update'], true) && $state['phase'] === 'ordering') {
            $_SESSION['order_draft'] = array_filter(array_intersect_key($_POST, array_flip([
                'nickname', 'dish_no', 'dish_name', 'dish_size', 'price', 'payment_method', 'note', 'confirmed'
            ])), 'is_string');
            $orderId = (int) ($_POST['order_id'] ?? 0);
        }
        $_SESSION['flash_error'] = $error;
    }

    $redirectParams = [];
    if ($action === 'order_update' && ($error !== null || isset($_SESSION['order_errors'])) && $orderId > 0) {
        $redirectParams['edit_id'] = $orderId;
    }

    $redirectUrl = strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '?');
    if ($redirectUrl === false || $redirectUrl === '') {
        $redirectUrl = '/';
    }
    if ($redirectParams !== []) {
        $redirectUrl .= '?' . http_build_query($redirectParams);
    }

    header('Location: ' . $redirectUrl);
    exit;
}

$dailyResetTime = trim((string) ($settings['daily_reset_time'] ?? ''));
if (preg_match('/^\d{2}:\d{2}/', $dailyResetTime) === 1) {
    $dailyResetTime = substr($dailyResetTime, 0, 5);
} else {
    $dailyResetTime = AppService::DEFAULT_RESET_TIME;
}
$supplierRatingStats = $repo->supplierRatingStatsBySupplierId();
$orders = $repo->ordersByOwnerToken((string) $_COOKIE['vote_token']);
$totals = $repo->orderTotalsByOwnerToken((string) $_COOKIE['vote_token']);
$activePaypalLink = $service->activePaypalLinkForWeekday($settings, current_weekday_key());
$displayTotals = $totals;
if (!$state['paypal_enabled']) {
    $displayTotals['paypal'] = 0.0;
    $displayTotals['all'] = (float) $displayTotals['bar'];
}

$disabled = $state['day_disabled'];
$voting = !$disabled && $state['phase'] === 'voting';
$ordering = !$disabled && $state['phase'] === 'ordering';
$choices = $voting ? $repo->votesByCategory((string) $_COOKIE['vote_token']) : [];
$standings = [];
foreach ($voteResults as $row) {
    $standings[(int) $row['category_id']][] = $row;
}
$remaining = min(2 - count($choices), count(array_diff_key($standings, $choices)));
$hasVoted = $remaining <= 0;

// Die Auswahlliste bleibt alphabetisch, auch wenn sich der Zwischenstand ändert.
$groupedSuppliers = $standings;
uasort($groupedSuppliers, static fn(array $a, array $b): int => strnatcasecmp($a[0]['category_name'], $b[0]['category_name']));
foreach ($groupedSuppliers as $categoryId => $items) {
    usort($groupedSuppliers[$categoryId], static fn(array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));
}

$title = match (true) {
    $disabled => 'Bestellungen',
    $voting => $standings && $hasVoted ? 'Zwischenstand' : 'Abstimmen',
    $ordering => $editOrder ? 'Bestellung bearbeiten' : 'Bestellen',
    default => 'Bestellphase beendet',
};
$rating = static function (int $id) use ($supplierRatingStats): string {
    $avg = $supplierRatingStats[$id]['avg'] ?? null;
    return $avg ? 'Ø ' . number_format($avg, 1, ',', '.') . ' von 5' : 'Noch nicht bewertet';
};
page_start($config, $title, 'home');
?>
<div class="n3-task">
    <h1 class="n3-title"><?= e($title) ?></h1>
    <?php if ($voting || $ordering): ?>
        <div class="n3-row deadlines n3-number">
            <span><?= icon('clock') ?><?= $voting ? 'Abstimmung' : 'Bestellung' ?> bis <?= $state[$voting ? 'voting_end' : 'order_end']->format('H:i') ?> Uhr</span>
            <?php if ($voting): ?><span class="n3-meta">Bestellung bis <?= $state['order_end']->format('H:i') ?> Uhr</span><?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php if (!empty($settings['header_subtitle'])): ?><p class="n3-meta"><?= e($settings['header_subtitle']) ?></p><?php endif; ?>
<?php if (!empty($settings['daily_note'])): ?><p class="n3-note"><?= icon('info') ?><?= e($settings['daily_note']) ?></p><?php endif; ?>
<?php feedback($error, $message); ?>

<?php if ($disabled): ?>
    <p class="n3-note"><?= icon('calendar') ?><?= e(trim($settings['day_disabled_notice'] ?? '') ?: 'Bestellungen sind heute deaktiviert.') ?></p>
<?php elseif ($voting): ?>
    <?php if (!$standings): ?>
        <p class="n3-note"><?= icon('info') ?>Heute steht kein Lieferant zur Wahl.</p>
    <?php else: ?>
        <div class="<?= $hasVoted ? 'results-only' : 'workspace' ?>">
        <?php if (!$hasVoted): ?>
            <section class="n3-panel">
                <div class="n3-task">
                    <h2 class="n3-heading">Restaurants</h2>
                    <span class="n3-state"><?= $remaining === 2 ? '2 Stimmen' : ($choices ? 'Noch 1 Stimme' : '1 Stimme') ?></span>
                </div>
                <?php if (count($standings) > 1): ?>
                    <p class="n3-meta vote-rule"><?= $choices ? 'Wähle für deine zweite Stimme eine andere Kategorie.' : 'Pro Kategorie kannst du eine Stimme abgeben.' ?></p>
                <?php endif; ?>
                <?php foreach ($groupedSuppliers as $categoryId => $items): ?>
                    <details class="category" open>
                        <summary><?= icon('down') ?><span><?= e($items[0]['category_name']) ?></span><span class="n3-meta"><?= count($items) ?></span></summary>
                        <ul class="n3-list">
                            <?php foreach ($items as $item): ?>
                                <li class="candidate">
                                    <div>
                                        <h3 class="n3-item"><?= e($item['name']) ?></h3>
                                        <div class="n3-row n3-meta">
                                            <?php menu_link($item); ?>
                                            <span><?= e($rating((int) $item['id'])) ?></span>
                                        </div>
                                    </div>
                                    <?php if (($choices[$categoryId] ?? null) === (int) $item['id']): ?>
                                        <span class="n3-state" data-tone="success"><?= icon('check') ?>Gewählt</span>
                                    <?php elseif (!isset($choices[$categoryId])): ?>
                                        <form method="post">
                                            <?php post_fields('vote', (int) $item['id'], 'supplier_id'); ?>
                                            <button class="n3-btn" aria-label="Für <?= e($item['name']) ?> stimmen"><?= icon('check') ?>Abstimmen</button>
                                        </form>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
        <section class="n3-panel n3-stack">
            <?php if ($hasVoted): ?>
                <p class="n3-state" data-tone="success"><?= icon('checkcircle') ?><?= count($choices) === 2 ? 'Beide Stimmen abgegeben' : 'Stimme abgegeben' ?></p>
            <?php else: ?><h2 class="n3-heading">Zwischenstand</h2><?php endif; ?>
            <table class="n3-data standings" aria-label="Stimmen nach Kategorie und Restaurant">
                <thead><tr><th scope="col">Kategorie und Restaurant</th><th scope="col" class="n3-number">Stimmen</th></tr></thead>
                <?php foreach ($standings as $restaurants): ?>
                    <tbody>
                        <tr class="category-total">
                            <th scope="rowgroup"><?= e($restaurants[0]['category_name']) ?></th>
                            <td class="n3-number"><?= (int) $restaurants[0]['category_votes'] ?></td>
                        </tr>
                        <?php foreach ($restaurants as $row): ?>
                            <tr>
                                <td>
                                    <?= e($row['name']) ?>
                                    <?php if ($winner && $winner['id'] === $row['id']): ?>
                                        <span class="n3-state" data-tone="success"><?= (int) ($settings['manual_winner_supplier_id'] ?? 0) === (int) $row['id'] ? 'Festgelegt' : 'Vorn' ?></span>
                                    <?php endif; ?>
                                    <?php if ($hasVoted): ?>
                                        <?php if (in_array((int) $row['id'], $choices, true)): ?><span class="n3-state"><?= icon('check') ?>Gewählt</span><?php endif; ?>
                                        <div class="n3-meta"><?= e($rating((int) $row['id'])) ?></div>
                                        <?php menu_link($row); ?>
                                    <?php endif; ?>
                                </td>
                                <td class="n3-number"><?= (int) $row['votes'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endforeach; ?>
            </table>
            <?php if (count($voteResults) > 1 && empty($settings['manual_winner_supplier_id'])): ?>
                <p class="n3-meta">Zuerst gewinnt die Kategorie mit den meisten Stimmen, dann das beliebteste Restaurant darin.</p>
            <?php endif; ?>
        </section>
        </div>
    <?php endif; ?>
<?php else: ?>
    <?php if ($winner): ?>
        <div class="n3-task winner">
            <div><h2 class="n3-heading"><?= e($winner['name']) ?></h2><p class="n3-meta"><?= e($winner['category_name']) ?></p></div>
            <?php menu_link($winner); ?>
        </div>
    <?php elseif ($ordering): ?>
        <p class="n3-note" data-tone="warning">Der Lieferant steht noch nicht fest.</p>
    <?php endif; ?>
    <div class="workspace">
        <?php if ($ordering): ?>
            <div class="n3-stack n3-panel">
                <form method="post" class="n3-stack n3-form">
                    <?php post_fields($editOrder ? 'order_update' : 'order_create', (int) ($editOrder['id'] ?? 0), 'order_id'); ?>
                    <?php order_fields($draft ?: ($editOrder ?? []), $state['paypal_enabled'], false, $fieldErrors); ?>
                    <div class="n3-actions">
                        <?php if ($editOrder): ?><a href="/" class="n3-btn">Abbrechen</a><?php endif; ?>
                        <button class="n3-btn n3-btn--primary"><?= $editOrder ? 'Änderungen speichern' : 'Bestellen' ?></button>
                    </div>
                </form>
                <?php if ($editOrder) delete_form('order_delete', (int) $editOrder['id'], 'Bestellung „' . $editOrder['dish_name'] . '“ endgültig löschen?', 'Bestellung löschen'); ?>
            </div>
        <?php endif; ?>
        <section class="n3-panel n3-stack">
            <h2 class="n3-heading" <?= $message && $ordering ? 'tabindex="-1" data-result' : '' ?>>Meine Bestellungen</h2>
            <?php if (!$orders): ?><p class="n3-meta"><?= $ordering ? 'Du hast heute noch nichts bestellt.' : 'Du hast heute nichts bestellt.' ?></p><?php endif; ?>
            <?php foreach ($orders as $order): ?>
                <details class="entry">
                    <summary><?= icon('down') ?><span><?= e($order['dish_name']) ?></span><span class="n3-number"><?= money((float) $order['price']) ?></span></summary>
                    <dl class="facts">
                        <?php foreach (['nickname' => 'Name', 'dish_no' => 'Nr.', 'dish_size' => 'Größe', 'note' => 'Bemerkung'] as $key => $label): ?>
                            <?php if ($order[$key] !== ''): ?><div><dt><?= $label ?></dt><dd><?= e($order[$key]) ?></dd></div><?php endif; ?>
                        <?php endforeach; ?>
                        <div><dt>Zahlung</dt><dd><?= $order['payment_method'] === 'bar' ? 'Bar' : 'PayPal' ?></dd></div>
                        <div><dt>Status</dt><dd><span class="n3-state" data-tone="<?= $order['is_paid'] ? 'success' : 'warning' ?>"><?= $order['is_paid'] ? 'Bezahlt' : 'Offen' ?></span></dd></div>
                    </dl>
                    <?php if ($ordering && ($editOrder['id'] ?? null) !== $order['id']): ?>
                        <a class="text-link" href="?edit_id=<?= (int) $order['id'] ?>"><?= icon('edit') ?>Bearbeiten oder löschen</a>
                    <?php endif; ?>
                </details>
            <?php endforeach; ?>
            <?php if ($orders) totals($displayTotals, $state['paypal_enabled']); ?>
            <?php if ($activePaypalLink && $totals['paypal'] > 0): ?>
                <a class="n3-btn" href="<?= e($activePaypalLink['url']) ?>" target="_blank" rel="noopener">PayPal · <?= e($activePaypalLink['name']) ?><?= icon('arrow') ?></a>
            <?php endif; ?>
        </section>
        <?php if (!$ordering && $winner && $hasPlacedOrder): ?>
            <section class="n3-panel n3-stack">
                <?php if ($hasRatedWinner): ?>
                    <p class="n3-state" data-tone="success"><?= icon('checkcircle') ?>Lieferant bewertet</p>
                <?php else: ?>
                    <h2 class="n3-heading">Lieferant bewerten</h2>
                    <form method="post" class="n3-row stars">
                        <?php post_fields('supplier_rating', (int) $winner['id'], 'supplier_id'); ?>
                        <?php for ($star = 1; $star <= 5; $star++): ?>
                            <button class="n3-btn" name="rating" value="<?= $star ?>" aria-label="<?= $star ?> <?= $star === 1 ? 'Stern' : 'Sterne' ?>"><?= $star ?><svg class="n3-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 15 9 22 9.5 16.5 14.5 18 22 12 18 6 22 7.5 14.5 2 9.5 9 9Z"/></svg></button>
                        <?php endfor; ?>
                    </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
<?php endif; ?>
<footer class="n3-meta" id="datenschutz">
    <strong>Datenschutz</strong>
    <p>Nur du und die Verantwortlichen sehen deine Bestellungen. Beim ersten Seitenaufruf ab <?= e($dailyResetTime) ?> Uhr werden die Stimmen und Bestellungen des Tages gelöscht. Das gilt auch, wenn die Seite erst am nächsten Tag wieder aufgerufen wird. Bewertungen bleiben erhalten. Änderungen durch die Verwaltung können sieben Tage im Protokoll stehen.</p>
</footer>
<?php page_end(); ?>
