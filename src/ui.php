<?php

declare(strict_types=1);

function icon(string $name): string
{
    static $icons = [];
    if (!isset($icons[$name])) {
        $svg = file_get_contents(dirname(__DIR__) . '/public/ui/n3/assets/icons/' . basename($name) . '.svg');
        $icons[$name] = str_replace(['<svg ', '#1B1B1B'], ['<svg class="n3-icon icon-' . e($name) . '" ', 'currentColor'], $svg);
    }
    return $icons[$name];
}

function page_start(array $config, string $title, string $active, array $sections = [], ?array $account = null): void
{
    $brand = $config['app_name'] ?? 'Vereins-Essen';
    $logo = trim((string) ($config['app_logo'] ?? ''));
    if (!$logo || ($logo === 'assets/vereinslogo.png' && !is_file(dirname(__DIR__) . '/public/' . $logo))) {
        $logo = '/ui/n3/assets/n3.png';
    }
    $rail = $sections !== [];
    $current = '<span class="n3-sr">, aktuelle Seite</span>';
    ?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e($brand) ?></title>
    <link rel="stylesheet" href="/ui/n3/n3.css">
    <link rel="stylesheet" href="/style.css">
    <script defer src="/ui/n3/n3.js"></script>
    <script defer src="/app.js"></script>
</head>
<body class="n3" data-n3-theme="system" data-n3-storage="n3.modus">
<header class="n3-header">
    <div class="n3-wrap n3-bar">
        <div class="n3-brand"><img class="n3-logo" src="<?= e($logo) ?>" alt="Nerd Nexus Nürnberg"><?= e($brand) ?></div>
        <div class="n3-facet" aria-hidden="true"></div>
        <label class="n3-theme">
            <span class="n3-sr">Farbmodus</span>
            <select data-n3-picker>
                <option value="system">System</option><option value="light">Hell</option><option value="dark">Dunkel</option>
            </select>
        </label>
        <button hidden type="button" class="n3-btn n3-btn--icon <?= $rail ? 'n3-rail-toggle' : 'n3-nav-toggle' ?>"
                data-n3-toggle aria-label="Menü" aria-controls="navigation" aria-expanded="false"><?= icon('menu') ?></button>
        <?php if (!$rail): ?>
            <nav id="navigation" class="n3-nav" aria-label="Hauptmenü">
                <a href="/" <?= $active === 'home' ? 'aria-current="page"' : '' ?>>Startseite<?= $active === 'home' ? $current : '' ?></a>
                <a href="/admin" <?= $active === 'admin' ? 'aria-current="page"' : '' ?>>Verwaltung<?= $active === 'admin' ? $current : '' ?></a>
            </nav>
        <?php endif; ?>
    </div>
</header>
<div class="<?= $rail ? 'n3-frame' : 'page' ?>">
    <?php if ($rail): ?>
        <nav id="navigation" class="n3-sidenav" aria-label="Verwaltung">
            <a href="/"><?= icon('arrow') ?> Startseite</a>
            <?php foreach (['Heute' => ['current', 'print'], 'Planung' => ['suppliers', 'times', 'paypal'], 'Administration' => ['general', 'users', 'audit']] as $group => $keys): ?>
                <?php if (!array_intersect($keys, array_keys($sections))) continue; ?>
                <h2><?= e($group) ?></h2>
                <?php foreach ($keys as $key): ?>
                    <?php if (!isset($sections[$key])) continue; ?>
                    <a href="<?= $key === 'print' ? '/print' : '/admin?section=' . e($key) ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= e($sections[$key]) ?><?= $active === $key ? $current : '' ?></a>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <div class="account">
                <p class="n3-meta"><?= e($account['username']) ?> · <?= $account['role'] === 'admin' ? 'Admin' : 'Orga' ?></p>
                <a href="/admin?logout=1">Abmelden</a>
            </div>
        </nav>
    <?php endif; ?>
    <main class="n3-wrap n3-main view-<?= e($active) ?>">
    <?php
}

function page_end(): void
{
    echo '</main></div></body></html>';
}

function post_fields(string $action, int $id = 0, string $key = 'id'): void
{
    ?>
    <input type="hidden" name="action" value="<?= e($action) ?>">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <?php if ($id): ?><input type="hidden" name="<?= e($key) ?>" value="<?= $id ?>"><?php endif;
}

function money(float $amount): string
{
    return number_format($amount, 2, ',', '.') . ' €';
}

function feedback(?string $error, ?string $message, bool $visible = false): void
{
    if ($error): ?>
        <p class="n3-note" data-tone="danger" role="alert" tabindex="-1"><?= icon('alert') ?><?= e($error) ?></p>
    <?php elseif ($message): ?>
        <p class="<?= $visible ? 'n3-note' : 'n3-sr' ?>" data-tone="success" data-feedback><?= e($message) ?></p>
        <div class="n3-sr" role="status" aria-atomic="true"></div>
    <?php endif;
}

function field_error(array $errors, string $key): string
{
    if (empty($errors[$key])) return '';
    return ' aria-invalid="true" aria-describedby="error-' . e($key) . '"';
}

function error_text(array $errors, string $key): void
{
    if (!empty($errors[$key])): ?>
        <span class="n3-error" id="error-<?= e($key) ?>" role="alert"><?= e($errors[$key]) ?></span>
    <?php endif;
}

function field(string $name, string $label, string $value = '', string $attributes = '', array $errors = []): void
{
    ?>
    <label class="n3-label"><?= e($label) ?><?= str_contains($attributes, 'required') ? ' *' : '' ?>
        <input class="n3-field" name="<?= e($name) ?>" value="<?= e($value) ?>" <?= $attributes ?><?= field_error($errors, $name) ?>>
        <?php error_text($errors, $name); ?>
    </label>
    <?php
}

function order_fields(array $data, bool $paypal, bool $admin, array $errors): void
{
    field('nickname', 'Name', $data['nickname'] ?? '', 'minlength="2" maxlength="40" required', $errors);
    ?>
    <div class="pair dish">
        <?php field('dish_no', 'Nr.', $data['dish_no'] ?? '', 'maxlength="20"', $errors);
        field('dish_name', 'Gericht', $data['dish_name'] ?? '', 'minlength="2" maxlength="120" required', $errors); ?>
    </div>
    <div class="pair">
        <?php field('dish_size', 'Größe', $data['dish_size'] ?? '', 'maxlength="40"', $errors);
        field('price', 'Preis in €', (string) ($data['price'] ?? ''), 'type="number" inputmode="decimal" step="0.01" min="0.01" max="999" required', $errors); ?>
    </div>
    <?php if ($paypal): ?>
        <label class="n3-label">Zahlungsart *
            <select class="n3-field" name="payment_method" required<?= field_error($errors, 'payment_method') ?>>
                <option value="bar">Bar</option>
                <option value="paypal" <?= ($data['payment_method'] ?? '') === 'paypal' ? 'selected' : '' ?>>PayPal</option>
            </select>
        </label>
    <?php else: ?>
        <input type="hidden" name="payment_method" value="bar">
        <p class="n3-meta">Heute nur Barzahlung</p>
    <?php endif; ?>
    <?php error_text($errors, 'payment_method');
    field('note', 'Bemerkung', $data['note'] ?? '', 'maxlength="200"', $errors); ?>
    <?php if ($admin): ?>
        <label class="n3-check"><input type="checkbox" name="is_paid" value="1" <?= !empty($data['is_paid']) ? 'checked' : '' ?>>Bezahlt</label>
    <?php else: ?>
        <label class="n3-check"><input type="checkbox" name="confirmed" value="1" required <?= !empty($data['confirmed']) ? 'checked' : '' ?><?= field_error($errors, 'confirmed') ?>>Ich bestelle verbindlich. *</label>
        <?php error_text($errors, 'confirmed'); ?>
    <?php endif;
}

function delete_form(string $action, int $id, string $question, string $label = 'Löschen', bool $disabled = false): void
{
    ?>
    <form method="post" data-confirm="<?= e($question) ?>">
        <?php post_fields($action, $id, $action === 'order_delete' ? 'order_id' : 'id'); ?>
        <button class="n3-btn destructive" <?= $disabled ? 'disabled' : '' ?>><?= icon('trash') ?><?= e($label) ?></button>
    </form>
    <?php
}

function menu_link(array $supplier): void
{
    if (trim((string) $supplier['menu_url']) !== ''): ?>
        <a class="text-link" href="<?= e($supplier['menu_url']) ?>" target="_blank" rel="noopener" aria-label="Speisekarte von <?= e($supplier['name']) ?>">Speisekarte<?= icon('arrow') ?></a>
    <?php endif;
}

function totals(array $totals, bool $paypal): void
{
    ?>
    <dl class="totals n3-number">
        <?php if ($paypal): ?>
            <div><dt>Bar</dt><dd><?= money($totals['bar']) ?></dd></div>
            <div><dt>PayPal</dt><dd><?= money($totals['paypal']) ?></dd></div>
        <?php endif; ?>
        <div><dt>Gesamt</dt><dd><?= money($totals['all']) ?></dd></div>
    </dl>
    <?php
}

function admin_sections(bool $admin): array
{
    $sections = [
        'current' => 'Bestellungen',
        'print' => 'Druckansicht',
        'suppliers' => 'Lieferanten',
        'times' => 'Wochenplan',
        'paypal' => 'PayPal',
    ];
    return $admin ? $sections + [
        'general' => 'Einstellungen',
        'users' => 'Benutzerkonten',
        'audit' => 'Änderungsprotokoll',
    ] : $sections;
}

function submitting(string $action, int $id = 0): bool
{
    return ($_POST['action'] ?? '') === $action && (int) ($_POST['id'] ?? 0) === $id;
}

function weekday_checks(string $name, string $legend, array $selected, array $errors = []): void
{
    ?>
    <fieldset<?= field_error($errors, $name) ?>>
        <legend><?= e($legend) ?></legend>
        <div class="n3-row">
            <?php foreach (weekday_short_labels_de() as $key => $label): ?>
                <label class="n3-check">
                    <input type="checkbox" name="<?= e($name) ?>[]" value="<?= e($key) ?>" <?= in_array($key, $selected, true) ? 'checked' : '' ?>><?= e($label) ?>
                </label>
            <?php endforeach; ?>
        </div>
        <?php error_text($errors, $name); ?>
    </fieldset>
    <?php
}

function save_button(bool $primary = true): void
{
    ?>
    <div class="n3-actions"><button class="n3-btn<?= $primary ? ' n3-btn--primary' : '' ?>">Speichern</button></div>
    <?php
}
