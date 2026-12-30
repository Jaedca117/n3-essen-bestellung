<?php if ($adminSection === 'users'): ?>
    <section class="n3-panel n3-form">
        <?php foreach (array_merge([[]], $adminUsers) as $user): ?>
            <?php
            $id = (int) ($user['id'] ?? 0);
            $editing = submitting('save_admin_user', $id);
            $values = $editing ? $_POST : $user;
            $errors = $editing ? $fieldErrors : [];
            $days = $editing ? sanitize_editable_weekday_input($_POST['editable_weekdays'] ?? []) : effective_editable_weekdays($user);
            $self = $id === (int) $currentAdmin['id'];
            ?>
            <details class="entry" <?= $editing || submitting('delete_admin_user', $id) ? 'open' : '' ?>>
                <summary>
                    <?= icon($id ? 'down' : 'plus') ?>
                    <?php if ($id): ?>
                        <span>#<?= $id ?> · <?= e($user['username']) ?></span><span class="n3-state"><?= $user['role'] === 'admin' ? 'Admin' : 'Orga' ?></span>
                    <?php else: ?>Neues Konto<?php endif; ?>
                </summary>
                <div class="editor n3-stack">
                    <form method="post" class="n3-stack">
                        <?php post_fields('save_admin_user', $id);
                        field('username', 'Benutzername', $values['username'] ?? '', 'maxlength="40" minlength="3" required autocomplete="off"', $errors);
                        field('password', ($id ? 'Neues Passwort' : 'Passwort') . ' (mind. 8 Zeichen)', '', 'type="password" minlength="8" autocomplete="new-password"' . ($id ? '' : ' required'), $errors); ?>
                        <label class="n3-label">Rolle *
                            <select class="n3-field" name="role" required<?= field_error($errors, 'role') ?>>
                                <option value="orga">Orga</option>
                                <option value="admin" <?= ($values['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                            <?php error_text($errors, 'role'); ?>
                        </label>
                        <?php weekday_checks('editable_weekdays', 'Bearbeitbare Tage für Orga *', $days, $errors);
                        save_button(false); ?>
                    </form>
                    <?php if ($id && !$self) delete_form('delete_admin_user', $id, 'Konto „' . $user['username'] . '“ endgültig löschen und den Zugang entfernen?'); ?>
                </div>
            </details>
        <?php endforeach; ?>
    </section>
<?php else: ?>
    <p class="n3-meta">Letzte 7 Tage</p>
    <?php if (!$auditLogs): ?>
        <p class="n3-note">Keine Änderungen in diesem Zeitraum.</p>
    <?php else: ?>
        <div class="n3-panel">
            <table class="n3-data responsive">
                <thead><tr><th>Zeit</th><th>Konto</th><th>Aktion</th><th>Ziel</th><th>Details</th></tr></thead>
                <tbody>
                <?php foreach ($auditLogs as $log): ?>
                    <?php $targets = ['supplier'=>'Lieferant', 'category'=>'Kategorie', 'order'=>'Bestellung', 'settings'=>'Einstellungen', 'admin_user'=>'Konto']; ?>
                    <tr>
                        <td data-label="Zeit"><?= (new DateTimeImmutable($log['created_at']))->format('d.m.Y H:i:s') ?></td>
                        <td data-label="Konto"><?= e($log['actor_username']) ?><span class="sub n3-meta"><?= $log['actor_role'] === 'admin' ? 'Admin' : 'Orga' ?></span></td>
                        <td data-label="Aktion"><?= e($auditActionLabels[$log['action_key']] ?? $log['action_key']) ?></td>
                        <td data-label="Ziel"><?= e($log['target_type'] === 'settings' ? ($adminSections[$log['target_id']] ?? $log['target_id']) : trim(($targets[$log['target_type']] ?? $log['target_type']) . ' ' . ($log['target_id'] ?: ''))) ?></td>
                        <td data-label="Details">
                            <?php if (!in_array($log['details_json'], ['[]', '{}', ''], true)): ?>
                                <details><summary><?= icon('down') ?>Details</summary><?php audit_details($log['details_json']); ?></details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php
function audit_details(string $json): void
{
    $details = json_decode($json, true);
    if (!is_array($details)) {
        echo e($json);
        return;
    }
    $labels = [
        'username' => 'Benutzername', 'role' => 'Rolle', 'password_changed' => 'Passwort geändert',
        'editable_weekdays' => 'Bearbeitbare Tage', 'available_weekdays' => 'Verfügbarkeit',
        'nickname' => 'Name', 'dish_name' => 'Gericht', 'payment_method' => 'Zahlung',
        'is_paid' => 'Bezahlt', 'name' => 'Name', 'category_id' => 'Kategorie',
        'daily_reset_time' => 'Täglicher Reset', 'paypal_links_count' => 'PayPal-Links',
        'reset_daily_note' => 'Tageshinweis zurücksetzen', 'manual_winner_supplier_id' => 'Gewinner',
        'day_disabled_today' => 'Heute deaktiviert',
    ];
    echo '<dl class="audit-info">';
    foreach ($details as $key => $value) {
        $text = match ($key) {
            'password_changed', 'is_paid', 'reset_daily_note', 'day_disabled_today' => $value ? 'Ja' : 'Nein',
            'editable_weekdays', 'available_weekdays' => $value === '' ? 'Täglich' : implode(', ', array_intersect_key(weekday_short_labels_de(), array_flip(parse_weekday_csv((string) $value)))),
            'manual_winner_supplier_id' => $value === '' ? 'Nach Abstimmung' : '#' . $value,
            'payment_method' => $value === 'paypal' ? 'PayPal' : ucfirst((string) $value),
            'role' => ucfirst((string) $value),
            default => is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE),
        };
        echo '<dt>' . e($labels[$key] ?? (string) $key) . '</dt><dd>' . e($text) . '</dd>';
    }
    echo '</dl>';
}
