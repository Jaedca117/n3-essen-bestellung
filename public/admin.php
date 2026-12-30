<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '';
if (preg_match('#/admin\.php$#', $requestPath) === 1) {
    $targetPath = (string) preg_replace('#/admin\.php$#', '/admin', $requestPath);
    $query = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);
    header('Location: ' . ($query !== '' ? $targetPath . '?' . $query : $targetPath), true, 301);
    exit;
}

$pdo = Database::connect($config['db']);
$repo = new AppRepository($pdo, (string) ($config['db']['table_prefix'] ?? 'n3_essen_'));
$service = new AppService($repo);
$state = $service->runtimeState();
$needsBootstrapAdmin = $repo->adminUserCount() === 0;
$message = null;
$error = null;
$fieldErrors = [];
$orderErrors = [];
$currentAdmin = null;
$adminRole = null;
$isSuperAdmin = false;

function set_admin_flash(string $type, string $text): void
{
    $_SESSION['admin_flash'] = [
        'type' => $type,
        'text' => $text,
    ];
}

function consume_admin_flash(): ?array
{
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return is_array($flash) ? $flash : null;
}

function redirect_back_to_admin(): void
{
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/admin');
    if ($requestUri === '' || str_contains($requestUri, "\n") || str_contains($requestUri, "\r")) {
        $requestUri = '/admin';
    }
    header('Location: ' . $requestUri);
    exit;
}

if (isset($_GET['logout'])) {
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
    header('Location: /admin');
    exit;
}

if ($needsBootstrapAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'bootstrap_admin')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } elseif (!$service->canProceed('admin_login', client_ip())) {
        $error = 'Warte kurz und versuche es erneut.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if (!is_valid_admin_username($username)) {
            $fieldErrors['username'] = $error = 'Verwende 3 bis 40 Zeichen aus A–Z, a–z, 0–9, Punkt, Unterstrich oder Bindestrich.';
        } elseif (mb_strlen($password) < 12) {
            $fieldErrors['password'] = $error = 'Passwort muss mindestens 12 Zeichen haben.';
        } else {
            $repo->createAdminUser($username, password_hash($password, PASSWORD_DEFAULT), 'admin', '');
            $_SESSION['admin_id'] = (int) ($repo->findAdminByUsername($username)['id'] ?? 0);
            session_regenerate_id(true);
            header('Location: /admin');
            exit;
        }
    }
}

if (!$needsBootstrapAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'login')) {
    if (!$service->canProceed('admin_login', client_ip())) {
        $error = 'Zu viele Anmeldeversuche. Warte kurz und versuche es erneut.';
    } else {
        $user = $repo->findAdminByUsername(trim((string) ($_POST['username'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        if ($user && password_verify($password, (string) $user['password_hash'])) {
            $_SESSION['admin_id'] = (int) $user['id'];
            session_regenerate_id(true);
            header('Location: /admin');
            exit;
        }
        $error = 'Prüfe deinen Benutzernamen und dein Passwort.';
    }
}

$flash = consume_admin_flash();
if ($flash) {
    $flashType = (string) ($flash['type'] ?? '');
    $flashText = (string) ($flash['text'] ?? '');
    if ($flashType === 'success') {
        $message = $flashText;
    } elseif ($flashType === 'error') {
        $error = $flashText;
    }
}

$isAdmin = isset($_SESSION['admin_id']);
if ($isAdmin) {
    $currentAdmin = $repo->findAdminById((int) $_SESSION['admin_id']);
    if (!$currentAdmin) {
        unset($_SESSION['admin_id']);
        session_regenerate_id(true);
        header('Location: /admin');
        exit;
    }
    $adminRole = (string) ($currentAdmin['role'] ?? 'orga');
    $isSuperAdmin = can_manage_users($adminRole);
    $repo->purgeOldAuditLogs(7);
}

$adminSections = admin_sections($isSuperAdmin);
$adminSection = (string) ($_GET['section'] ?? 'current');
if ($adminSection === 'settings') {
    $adminSection = 'general';
}
if ($adminSection === 'print' || !array_key_exists($adminSection, $adminSections)) {
    $adminSection = 'current';
}

$auditActionLabels = [
    'save_current_settings' => 'Tageseinstellungen gespeichert',
    'save_time_settings' => 'Wochenplan gespeichert',
    'save_paypal_settings' => 'PayPal-Links gespeichert',
    'save_general_settings' => 'Einstellungen gespeichert',
    'manual_reset_daily_data' => 'Tagesdaten manuell zurückgesetzt',
    'save_category' => 'Kategorie gespeichert',
    'delete_category' => 'Kategorie gelöscht',
    'save_supplier' => 'Lieferant gespeichert',
    'delete_supplier' => 'Lieferant gelöscht',
    'save_order_admin' => 'Bestellung aktualisiert',
    'delete_order_admin' => 'Bestellung gelöscht',
    'create_admin_user' => 'Konto angelegt',
    'update_admin_user' => 'Konto aktualisiert',
    'delete_admin_user' => 'Konto gelöscht',
];

/**
 * @return array<string, string>
 */
function weekday_labels(): array
{
    return weekday_labels_de();
}

/**
 * @return array<string, string>
 */
function weekday_short_labels(): array
{
    return weekday_short_labels_de();
}

/**
 * @return list<string>
 */
function parse_editable_weekdays(string $raw): array
{
    return parse_weekday_csv($raw);
}

/**
 * @return list<string>
 */
function sanitize_editable_weekday_input($posted): array
{
    return sanitize_weekday_input($posted);
}

/**
 * @return list<string>
 */
function effective_editable_weekdays(array $adminUser): array
{
    if ((string) ($adminUser['role'] ?? '') === 'admin') {
        return array_keys(weekday_labels());
    }
    $fromDb = parse_editable_weekdays((string) ($adminUser['editable_weekdays'] ?? ''));
    if ($fromDb === []) {
        return array_keys(weekday_labels());
    }
    return $fromDb;
}

function normalized_hhmm(string $value, string $fallback): string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return $fallback;
    }
    if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $trimmed) !== 1) {
        return $fallback;
    }
    return substr($trimmed, 0, 5);
}

function is_valid_admin_username(string $username): bool
{
    return preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $username) === 1;
}

function can_manage_users(?string $role): bool
{
    return $role === 'admin';
}

/**
 * @param array<string, scalar|null> $details
 */
function record_audit_log(AppRepository $repo, ?array $currentAdmin, string $actionKey, string $targetType, string $targetId, array $details = []): void
{
    if (!$currentAdmin) {
        return;
    }
    $role = (string) ($currentAdmin['role'] ?? 'orga');
    if (!in_array($role, ['admin', 'orga'], true)) {
        return;
    }

    $repo->logAdminAction(
        (int) $currentAdmin['id'],
        (string) $currentAdmin['username'],
        $role,
        $actionKey,
        $targetType,
        $targetId,
        $details
    );
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'save_current_settings')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } else {
        $dailyNote = trim((string) ($_POST['daily_note'] ?? ''));
        $repo->saveSetting('daily_note', $dailyNote);
        $repo->saveSetting('reset_daily_note', isset($_POST['reset_daily_note']) ? '1' : '0');
        $manualWinnerSupplierId = trim((string) ($_POST['manual_winner_supplier_id'] ?? ''));
        $supplierIds = array_map(static fn(array $supplier): string => (string) $supplier['id'], $repo->allSuppliers());
        if ($manualWinnerSupplierId !== '' && !in_array($manualWinnerSupplierId, $supplierIds, true)) {
            $fieldErrors['manual_winner_supplier_id'] = $error = 'Manueller Gewinner ist ungültig.';
        } else {
            $repo->saveSetting('manual_winner_supplier_id', $manualWinnerSupplierId);
        }

        if ($error === null) {
            $message = 'Tageseinstellungen gespeichert.';
            record_audit_log($repo, $currentAdmin, 'save_current_settings', 'settings', 'current', [
                'reset_daily_note' => isset($_POST['reset_daily_note']) ? '1' : '0',
                'manual_winner_supplier_id' => $manualWinnerSupplierId,
            ]);
            set_admin_flash('success', $message);
            redirect_back_to_admin();
        }
    }
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'save_time_settings')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } else {
        $editableWeekdays = $currentAdmin ? effective_editable_weekdays($currentAdmin) : [];
        foreach (weekday_labels() as $weekdayKey => $_) {
            if (!in_array($weekdayKey, $editableWeekdays, true)) {
                continue;
            }
            $repo->saveSetting(
                'voting_end_time_' . $weekdayKey,
                normalized_hhmm((string) ($_POST['voting_end_time_' . $weekdayKey] ?? ''), '16:00')
            );
            $repo->saveSetting(
                'order_end_time_' . $weekdayKey,
                normalized_hhmm((string) ($_POST['order_end_time_' . $weekdayKey] ?? ''), '18:00')
            );
            $repo->saveSetting(
                'day_disabled_' . $weekdayKey,
                isset($_POST['day_disabled_' . $weekdayKey]) ? '1' : '0'
            );
            $repo->saveSetting(
                'exclude_last_week_supplier_' . $weekdayKey,
                isset($_POST['exclude_last_week_supplier_' . $weekdayKey]) ? '1' : '0'
            );
        }
        $existingPaypalIds = [];
        foreach ($service->paypalLinkOptions($repo->getSettings()) as $entry) {
            $existingPaypalIds[$entry['id']] = true;
        }
        foreach (weekday_labels() as $weekdayKey => $_) {
            if (!in_array($weekdayKey, $editableWeekdays, true)) {
                continue;
            }
            $selectedPaypalId = trim((string) ($_POST['paypal_link_active_id_' . $weekdayKey] ?? ''));
            if ($selectedPaypalId !== '' && !isset($existingPaypalIds[$selectedPaypalId])) {
                $fieldErrors['paypal_link_active_id_' . $weekdayKey] = $error = 'PayPal-Konto für ' . weekday_labels()[$weekdayKey] . ' ist ungültig.';
                break;
            }
            $repo->saveSetting('paypal_link_active_id_' . $weekdayKey, $selectedPaypalId);
        }

        if ($error === null) {
            $message = 'Wochenplan gespeichert.';
            $todayWeekday = current_weekday_key();
            record_audit_log($repo, $currentAdmin, 'save_time_settings', 'settings', 'times', [
                'day_disabled_today' => isset($_POST['day_disabled_' . $todayWeekday]) ? '1' : '0',
            ]);
            set_admin_flash('success', $message);
            redirect_back_to_admin();
        }
    }
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'save_paypal_settings')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } else {
        $editableWeekdays = $currentAdmin ? effective_editable_weekdays($currentAdmin) : [];

        $paypalLinkIds = $_POST['paypal_link_ids'] ?? [];
        $paypalLinkNames = $_POST['paypal_link_names'] ?? [];
        $paypalLinkUrls = $_POST['paypal_link_urls'] ?? [];
        $paypalLinks = [];
        if (is_array($paypalLinkIds) && is_array($paypalLinkNames) && is_array($paypalLinkUrls)) {
            foreach ($paypalLinkNames as $index => $nameValue) {
                $name = trim((string) $nameValue);
                $url = trim((string) ($paypalLinkUrls[$index] ?? ''));
                if ($name === '' || $url === '') {
                    continue;
                }
                $id = trim((string) ($paypalLinkIds[$index] ?? ''));
                if ($id === '') {
                    $id = 'pp_' . substr(sha1($name . '|' . $url), 0, 12);
                }
                $paypalLinks[] = ['id' => $id, 'name' => $name, 'url' => $url];
            }
        }

        $paypalLinkIdsByKey = [];
        foreach ($paypalLinks as $entry) {
            $paypalLinkIdsByKey[$entry['id']] = true;
        }

        if ($error === null) {
            $repo->saveSetting('paypal_links', json_encode($paypalLinks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $updatedSettings = $repo->getSettings();
            foreach (weekday_labels() as $weekdayKey => $_) {
                if (!in_array($weekdayKey, $editableWeekdays, true)) {
                    continue;
                }
                $dayActiveId = trim((string) ($updatedSettings['paypal_link_active_id_' . $weekdayKey] ?? ''));
                if ($dayActiveId !== '' && !isset($paypalLinkIdsByKey[$dayActiveId])) {
                    $repo->saveSetting('paypal_link_active_id_' . $weekdayKey, '');
                }
            }

            $message = 'PayPal-Links gespeichert.';
            record_audit_log($repo, $currentAdmin, 'save_paypal_settings', 'settings', 'paypal', [
                'paypal_links_count' => count($paypalLinks),
            ]);
            set_admin_flash('success', $message);
            redirect_back_to_admin();
        }
        $state = $service->runtimeState();
    }
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'save_general_settings')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } elseif (!$isSuperAdmin) {
        $error = 'Nur Admins dürfen diesen Bereich bearbeiten.';
    } else {
        $resetTime = normalized_hhmm((string) ($_POST['daily_reset_time'] ?? ''), AppService::DEFAULT_RESET_TIME);
        $repo->saveSetting('daily_reset_time', $resetTime);
        $repo->saveSetting('header_subtitle', trim((string) ($_POST['header_subtitle'] ?? '')));
        $repo->saveSetting('day_disabled_notice', trim((string) ($_POST['day_disabled_notice'] ?? '')));
        $message = 'Einstellungen gespeichert.';
        record_audit_log($repo, $currentAdmin, 'save_general_settings', 'settings', 'general', [
            'daily_reset_time' => $resetTime,
        ]);
        set_admin_flash('success', $message);
        redirect_back_to_admin();
    }
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'manual_reset_daily_data')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } elseif (!$isSuperAdmin) {
        $error = 'Nur Admins dürfen diesen Bereich bearbeiten.';
    } else {
        $settings = $repo->getSettings();
        $repo->resetDaily((($settings['reset_daily_note'] ?? '1') === '1'), false);
        $message = 'Tagesdaten zurückgesetzt. Die Stimmen bleiben erhalten.';
        record_audit_log($repo, $currentAdmin, 'manual_reset_daily_data', 'settings', 'general');
        set_admin_flash('success', $message);
        redirect_back_to_admin();
    }
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'save_category')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 80) {
            $fieldErrors['name'] = $error = 'Gib einen Namen mit bis zu 80 Zeichen ein.';
        } else {
            try {
                $repo->upsertCategory((int) ($_POST['id'] ?? 0) ?: null, $name);
            } catch (PDOException $exception) {
                if (($exception->errorInfo[1] ?? null) !== 1062) throw $exception;
                $fieldErrors['name'] = $error = 'Diese Kategorie gibt es schon. Wähle einen anderen Namen.';
            }
            if (!$error) {
                record_audit_log($repo, $currentAdmin, 'save_category', 'category', (string) ((int) ($_POST['id'] ?? 0)), ['name' => $name]);
                set_admin_flash('success', 'Kategorie gespeichert.');
                redirect_back_to_admin();
            }
        }
    }
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'delete_category')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } else {
        $categoryId = (int) ($_POST['id'] ?? 0);
        if ($categoryId <= 0) {
            $error = 'Kategorie-ID ungültig.';
        } elseif (!$repo->deleteCategory($categoryId)) {
            $error = 'Ordne die Lieferanten vor dem Löschen einer anderen Kategorie zu.';
        } else {
            record_audit_log($repo, $currentAdmin, 'delete_category', 'category', (string) $categoryId);
            $message = 'Kategorie gelöscht.';
            set_admin_flash('success', $message);
            redirect_back_to_admin();
        }
    }
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'save_supplier')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } else {
        $payload = [
            'id' => (int) ($_POST['id'] ?? 0),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'category_id' => (int) ($_POST['category_id'] ?? 0),
            'menu_url' => trim((string) ($_POST['menu_url'] ?? '')),
            'order_method' => trim((string) ($_POST['order_method'] ?? '')),
            'available_weekdays' => sanitize_supplier_weekday_input($_POST['available_weekdays'] ?? []),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if ($payload['name'] === '' || $payload['category_id'] <= 0) {
            $key = $payload['name'] === '' ? 'name' : 'category_id';
            $fieldErrors[$key] = $error = $key === 'name' ? 'Gib den Namen ein.' : 'Wähle eine Kategorie.';
        } else {
            $payload['available_weekdays'] = implode(',', $payload['available_weekdays']);
            $repo->upsertSupplier($payload);
            record_audit_log($repo, $currentAdmin, 'save_supplier', 'supplier', (string) $payload['id'], [
                'name' => $payload['name'],
                'category_id' => $payload['category_id'],
                'available_weekdays' => $payload['available_weekdays'],
            ]);
            $message = 'Lieferant gespeichert.';
            set_admin_flash('success', $message);
            redirect_back_to_admin();
        }
    }
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'delete_supplier')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } else {
        $supplierId = (int) ($_POST['id'] ?? 0);
        if ($supplierId <= 0) {
            $error = 'Lieferanten-ID ungültig.';
        } else {
            $repo->deleteSupplier($supplierId);
            record_audit_log($repo, $currentAdmin, 'delete_supplier', 'supplier', (string) $supplierId);
            $message = 'Lieferant gelöscht.';
            set_admin_flash('success', $message);
            redirect_back_to_admin();
        }
    }
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'save_order_admin')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } else {
        $orderId = (int) ($_POST['id'] ?? 0);
        $payload = [
            'nickname' => trim((string) ($_POST['nickname'] ?? '')),
            'dish_no' => trim((string) ($_POST['dish_no'] ?? '')),
            'dish_name' => trim((string) ($_POST['dish_name'] ?? '')),
            'dish_size' => trim((string) ($_POST['dish_size'] ?? '')),
            'price' => (float) ($_POST['price'] ?? 0),
            'payment_method' => (string) ($_POST['payment_method'] ?? 'bar'),
            'is_paid' => isset($_POST['is_paid']) ? 1 : 0,
            'note' => trim((string) ($_POST['note'] ?? '')),
        ];
        if ($orderId <= 0 || !$repo->findOrderById($orderId)) {
            $error = 'Bestellung nicht gefunden.';
        } else {
            $orderErrors = validate_order_payload($payload, $state['paypal_enabled']);
            if ($orderErrors) {
                $fieldErrors = $orderErrors;
                $error = implode(' ', $orderErrors);
            } else {
                $repo->updateOrderById($orderId, $payload);
                record_audit_log($repo, $currentAdmin, 'save_order_admin', 'order', (string) $orderId, [
                    'nickname' => $payload['nickname'],
                    'dish_name' => $payload['dish_name'],
                    'payment_method' => $payload['payment_method'],
                    'is_paid' => $payload['is_paid'],
                ]);
                $message = 'Bestellung aktualisiert.';
                set_admin_flash('success', $message);
                redirect_back_to_admin();
            }
        }
    }
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'delete_order_admin')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } else {
        $orderId = (int) ($_POST['id'] ?? 0);
        if ($orderId <= 0 || !$repo->findOrderById($orderId)) {
            $error = 'Bestellung nicht gefunden.';
        } else {
            $repo->deleteOrderById($orderId);
            record_audit_log($repo, $currentAdmin, 'delete_order_admin', 'order', (string) $orderId);
            $message = 'Bestellung gelöscht.';
            set_admin_flash('success', $message);
            redirect_back_to_admin();
        }
    }
}

if ($isAdmin && $isSuperAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'save_admin_user')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } else {
        $userId = (int) ($_POST['id'] ?? 0);
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role = (string) ($_POST['role'] ?? 'orga');
        $editableWeekdays = sanitize_editable_weekday_input($_POST['editable_weekdays'] ?? []);
        $editableWeekdaysDb = $role === 'orga' ? implode(',', $editableWeekdays) : '';

        if (!is_valid_admin_username($username)) {
            $fieldErrors['username'] = $error = 'Verwende 3 bis 40 Zeichen aus A–Z, a–z, 0–9, Punkt, Unterstrich oder Bindestrich.';
        } elseif (!in_array($role, ['admin', 'orga'], true)) {
            $fieldErrors['role'] = $error = 'Rolle ist ungültig.';
        } elseif ($role === 'orga' && $editableWeekdays === []) {
            $fieldErrors['editable_weekdays'] = $error = 'Wähle mindestens einen Tag für die Orga.';
        } elseif ($userId <= 0 && mb_strlen($password) < 8) {
            $fieldErrors['password'] = $error = 'Passwort muss mindestens 8 Zeichen haben.';
        } else {
            try {
                if ($userId > 0) {
                    $existing = $repo->findAdminById($userId);
                    if (!$existing) {
                        $error = 'Konto nicht gefunden.';
                    } else {
                        $passwordHash = mb_strlen($password) >= 8 ? password_hash($password, PASSWORD_DEFAULT) : null;
                        $repo->updateAdminUser($userId, $username, $role, $editableWeekdaysDb, $passwordHash);
                        record_audit_log($repo, $currentAdmin, 'update_admin_user', 'admin_user', (string) $userId, [
                            'username' => $username,
                            'role' => $role,
                            'editable_weekdays' => $editableWeekdaysDb,
                            'password_changed' => $passwordHash !== null ? '1' : '0',
                        ]);
                        $message = 'Konto geändert.';
                        set_admin_flash('success', $message);
                        redirect_back_to_admin();
                    }
                } else {
                    $repo->createAdminUser($username, password_hash($password, PASSWORD_DEFAULT), $role, $editableWeekdaysDb);
                    record_audit_log($repo, $currentAdmin, 'create_admin_user', 'admin_user', $username, [
                        'username' => $username,
                        'role' => $role,
                        'editable_weekdays' => $editableWeekdaysDb,
                    ]);
                    $message = 'Konto erstellt.';
                    set_admin_flash('success', $message);
                    redirect_back_to_admin();
                }
            } catch (Throwable) {
                $fieldErrors['username'] = $error = 'Benutzername ist bereits vergeben.';
            }
        }
    }
}

if ($isAdmin && $isSuperAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'delete_admin_user')) {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Das Formular ist abgelaufen. Lade die Seite neu.';
    } else {
        $userId = (int) ($_POST['id'] ?? 0);
        if ($userId <= 0) {
            $error = 'Benutzer-ID ungültig.';
        } elseif ((int) $currentAdmin['id'] === $userId) {
            $error = 'Du kannst deinen eigenen Zugang nicht löschen.';
        } else {
            $allUsers = $repo->allAdminUsers();
            $adminCount = count(array_filter($allUsers, static fn(array $row): bool => (string) ($row['role'] ?? '') === 'admin'));
            $toDelete = $repo->findAdminById($userId);
            if (!$toDelete) {
                $error = 'Konto nicht gefunden.';
            } elseif ((string) $toDelete['role'] === 'admin' && $adminCount <= 1) {
                $error = 'Mindestens ein Admin muss bestehen bleiben.';
            } else {
                $repo->deleteAdminUser($userId);
                record_audit_log($repo, $currentAdmin, 'delete_admin_user', 'admin_user', (string) $userId, [
                    'username' => (string) $toDelete['username'],
                    'role' => (string) $toDelete['role'],
                ]);
                $message = 'Konto gelöscht.';
                set_admin_flash('success', $message);
                redirect_back_to_admin();
            }
        }
    }
}

$settings = $repo->getSettings();
$categories = $isAdmin ? $repo->categories() : [];
$suppliers = $isAdmin ? $repo->allSuppliers() : [];
$supplierRatingStats = $repo->supplierRatingStatsBySupplierId();
$orders = $isAdmin ? $repo->orders() : [];
$adminUsers = $isSuperAdmin ? $repo->allAdminUsers() : [];
$auditLogs = $isSuperAdmin ? $repo->auditLogsLastDays(7) : [];
$paypalLinks = $service->paypalLinkOptions($settings);

$title = $isAdmin ? $adminSections[$adminSection] : ($needsBootstrapAdmin ? 'Erstes Admin-Konto anlegen' : 'Anmelden');
page_start($config, $title, $isAdmin ? $adminSection : 'admin', $isAdmin ? $adminSections : [], $currentAdmin);
?>
<h1 class="n3-title"><?= e($title) ?></h1>
<?php
$showMessage = in_array($adminSection, ['general', 'times', 'paypal', 'current'], true);
feedback($fieldErrors ? null : $error, $message, $showMessage);
if (!$isAdmin): ?>
    <form method="post" class="n3-form n3-panel n3-stack">
        <?php post_fields($needsBootstrapAdmin ? 'bootstrap_admin' : 'login');
        field('username', 'Benutzername', (string) ($_POST['username'] ?? ''), 'maxlength="40" autocomplete="username" required', $fieldErrors);
        $passwordAttrs = $needsBootstrapAdmin ? 'minlength="12" autocomplete="new-password"' : 'autocomplete="current-password"';
        field('password', $needsBootstrapAdmin ? 'Passwort (mind. 12 Zeichen)' : 'Passwort', '', 'type="password" required ' . $passwordAttrs, $fieldErrors); ?>
        <div class="n3-actions"><button class="n3-btn n3-btn--primary"><?= $needsBootstrapAdmin ? 'Konto anlegen' : 'Anmelden' ?></button></div>
    </form>
<?php else:
    switch ($adminSection) {
        case 'current':
            require dirname(__DIR__) . '/src/views/current.php';
            break;
        case 'suppliers':
            require dirname(__DIR__) . '/src/views/suppliers.php';
            break;
        case 'times':
        case 'paypal':
        case 'general':
            require dirname(__DIR__) . '/src/views/settings.php';
            break;
        case 'users':
        case 'audit':
            if ($isSuperAdmin) require dirname(__DIR__) . '/src/views/accounts.php';
            break;
    }
endif;
page_end();
