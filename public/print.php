<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '';
if (preg_match('#/print\.php$#', $requestPath) === 1) {
    $targetPath = (string) preg_replace('#/print\.php$#', '/print', $requestPath);
    $query = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);
    header('Location: ' . ($query !== '' ? $targetPath . '?' . $query : $targetPath), true, 301);
    exit;
}

$pdo = Database::connect($config['db']);
$repo = new AppRepository($pdo, (string) ($config['db']['table_prefix'] ?? 'n3_essen_'));
$service = new AppService($repo);
$state = $service->runtimeState();
$settings = $state['settings'];

if (!isset($_SESSION['admin_id'])) {
    header('Location: /admin');
    exit;
}

$currentAdmin = $repo->findAdminById((int) $_SESSION['admin_id']);
if (!$currentAdmin) {
    header('Location: /admin');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'toggle_paid_print')) {
    if (verify_csrf_token($_POST['csrf'] ?? null)) {
        $orderId = (int) ($_POST['id'] ?? 0);
        if ($orderId > 0 && $repo->findOrderById($orderId)) {
            $repo->setOrderPaidStatus($orderId, isset($_POST['is_paid']));
            $_SESSION['paid_order_id'] = $orderId;
        } else {
            $_SESSION['print_error'] = 'Diese Bestellung ist nicht mehr vorhanden.';
        }
    } else {
        $_SESSION['print_error'] = 'Der Zahlungsstatus wurde nicht gespeichert. Versuche es erneut.';
    }
    header('Location: /print');
    exit;
}

$paidOrder = $_SESSION['paid_order_id'] ?? null;
$printError = $_SESSION['print_error'] ?? null;
unset($_SESSION['paid_order_id'], $_SESSION['print_error']);
$winner = $service->winner($settings);
$orders = $repo->orders();
$totals = $repo->orderTotals();

page_start($config, 'Druckansicht', 'print', admin_sections($currentAdmin['role'] === 'admin'), $currentAdmin);
?>
<div class="n3-task">
    <h1 class="n3-title">Druckansicht · <?= date('d.m.Y') ?></h1>
    <button class="n3-btn n3-btn--primary" data-print hidden>Drucken</button>
</div>
<?php feedback($printError, $paidOrder ? 'Zahlungsstatus gespeichert.' : null); ?>
<?php if ($winner): ?>
    <section class="n3-stack">
        <h2 class="n3-heading"><?= e($winner['name']) ?> · <?= e($winner['category_name']) ?></h2>
        <?php if ($winner['menu_url']): ?><a class="text-link" href="<?= e($winner['menu_url']) ?>" target="_blank" rel="noopener">Speisekarte<span class="print-only"> <?= e($winner['menu_url']) ?></span></a><?php endif; ?>
        <?php if ($winner['order_method']): ?><p><strong>Bestellverfahren</strong><br><?= nl2br(e($winner['order_method'])) ?></p><?php endif; ?>
    </section>
<?php else: ?><p class="n3-note">Noch kein Gewinner.</p><?php endif; ?>
<?php if (!empty($settings['daily_note'])): ?><p class="n3-note"><?= icon('info') ?><?= e($settings['daily_note']) ?></p><?php endif; ?>
<?php if (!$orders): ?>
    <p class="n3-meta">Es liegen keine Bestellungen vor.</p>
<?php else: ?>
    <div class="n3-panel print-list">
        <table class="n3-data responsive">
            <thead>
                <tr><th>Name</th><th>Nr.</th><th>Gericht</th><th>Größe</th><th class="n3-number">Preis</th><th>Zahlung</th><th>Bemerkung</th><th>Bezahlt</th></tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td data-label="Name"><?= e($order['nickname']) ?></td>
                    <td data-label="Nr."><?= e($order['dish_no']) ?></td>
                    <td data-label="Gericht"><?= e($order['dish_name']) ?></td>
                    <td data-label="Größe"><?= e($order['dish_size']) ?></td>
                    <td data-label="Preis" class="n3-number"><?= money((float) $order['price']) ?></td>
                    <td data-label="Zahlung"><?= $order['payment_method'] === 'bar' ? 'Bar' : 'PayPal' ?></td>
                    <td data-label="Bemerkung"><?= e($order['note']) ?></td>
                    <td data-label="Bezahlt">
                        <form method="post" class="paid">
                            <?php post_fields('toggle_paid_print', (int) $order['id']); ?>
                            <label class="n3-check">
                                <input type="checkbox" name="is_paid" value="1" <?= $paidOrder === (int) $order['id'] ? 'autofocus' : '' ?> <?= $order['is_paid'] ? 'checked' : '' ?>
                                       aria-label="<?= e($order['nickname'] . ' · ' . $order['dish_name']) ?> bezahlt">
                            </label>
                            <noscript><button class="n3-btn">Speichern</button></noscript>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php totals($totals, true); ?>
<?php endif; ?>
<?php page_end(); ?>
