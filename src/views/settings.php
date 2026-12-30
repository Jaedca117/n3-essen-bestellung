<?php if ($adminSection === 'times'): ?>
    <form method="post" class="n3-panel n3-form n3-stack">
        <?php post_fields('save_time_settings');
        $editable = effective_editable_weekdays($currentAdmin); ?>
        <div>
        <?php foreach (weekday_labels() as $key => $label): ?>
            <?php
            $allowed = in_array($key, $editable, true);
            $values = $allowed && submitting('save_time_settings') ? $_POST : $settings;
            $voteTime = normalized_hhmm($values['voting_end_time_' . $key] ?? '', '16:00');
            $orderTime = normalized_hhmm($values['order_end_time_' . $key] ?? '', '18:00');
            $paypalKey = 'paypal_link_active_id_' . $key;
            $off = !empty($values['day_disabled_' . $key]);
            ?>
            <details class="entry" <?= isset($fieldErrors[$paypalKey]) ? 'open' : '' ?>>
                <summary>
                    <?= icon('down') ?><span><?= e($label) ?><?php if (!$allowed): ?><span class="sub n3-meta">Nur lesen</span><?php endif; ?></span>
                    <span class="n3-state n3-number"><?= $off ? 'Deaktiviert' : 'Bestellen bis ' . e($orderTime) ?></span>
                </summary>
                <fieldset class="editor n3-stack" <?= $allowed ? '' : 'disabled' ?>>
                    <legend class="n3-sr"><?= e($label) ?></legend>
                    <div class="pair">
                        <?php field('voting_end_time_' . $key, 'Abstimmen bis', $voteTime, 'type="time" step="60"');
                        field('order_end_time_' . $key, 'Bestellen bis', $orderTime, 'type="time" step="60"'); ?>
                    </div>
                    <label class="n3-check">
                        <input type="checkbox" name="day_disabled_<?= e($key) ?>" value="1" <?= $off ? 'checked' : '' ?>>Bestellungen deaktivieren
                    </label>
                    <label class="n3-check">
                        <input type="checkbox" name="exclude_last_week_supplier_<?= e($key) ?>" value="1" <?= !empty($values['exclude_last_week_supplier_' . $key]) ? 'checked' : '' ?>>Lieferanten der Vorwoche ausblenden
                    </label>
                    <label class="n3-label">PayPal-Konto
                        <select class="n3-field" name="<?= e($paypalKey) ?>"<?= field_error($fieldErrors, $paypalKey) ?>>
                            <option value="">Nur Barzahlung</option>
                            <?php foreach ($paypalLinks as $entry): ?>
                                <option value="<?= e($entry['id']) ?>" <?= ($values[$paypalKey] ?? '') === $entry['id'] ? 'selected' : '' ?>><?= e($entry['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php error_text($fieldErrors, $paypalKey); ?>
                    </label>
                </fieldset>
            </details>
        <?php endforeach; ?>
        </div>
        <?php save_button(); ?>
    </form>
<?php elseif ($adminSection === 'paypal'): ?>
    <form method="post" class="n3-form n3-panel n3-stack" data-paypal>
        <?php post_fields('save_paypal_settings'); ?>
        <div>
            <?php foreach (array_merge($paypalLinks, [['id' => '', 'name' => '', 'url' => '']]) as $index => $entry): ?>
                <?php $new = $entry['id'] === ''; ?>
                <details class="entry" <?= !$paypalLinks || submitting('save_paypal_settings') ? 'open' : '' ?>>
                    <summary>
                        <?= icon($new ? 'plus' : 'down') ?>
                        <span><?= $new ? 'Neuer PayPal-Link' : e($entry['name']) ?>
                            <?php if (!$new): ?><span class="sub n3-meta"><?= e($entry['url']) ?></span><?php endif; ?>
                        </span>
                    </summary>
                    <div class="editor n3-stack">
                        <input type="hidden" name="paypal_link_ids[]" value="<?= e($entry['id']) ?>">
                        <?php field('paypal_link_names[]', 'Name', $_POST['paypal_link_names'][$index] ?? $entry['name'], 'maxlength="80"');
                        field('paypal_link_urls[]', 'Link', $_POST['paypal_link_urls'][$index] ?? $entry['url'], 'maxlength="255" inputmode="url"'); ?>
                        <?php if (!$new): ?><p class="n3-meta">Ein leeres Feld entfernt diesen Link beim Speichern.</p><?php endif; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
        <?php save_button(); ?>
    </form>
<?php elseif ($adminSection === 'general' && $isSuperAdmin): ?>
    <div class="n3-stack n3-form">
        <form method="post" class="n3-stack n3-panel">
            <?php
            $values = submitting('save_general_settings') ? $_POST : $settings;
            post_fields('save_general_settings');
            field('daily_reset_time', 'Täglicher Reset', normalized_hhmm($values['daily_reset_time'] ?? '', AppService::DEFAULT_RESET_TIME), 'type="time" step="60"');
            field('header_subtitle', 'Untertitel der Startseite', $values['header_subtitle'] ?? '', 'maxlength="200"');
            field('day_disabled_notice', 'Hinweis bei deaktivierten Bestellungen', $values['day_disabled_notice'] ?? '', 'maxlength="250"');
            save_button();
            ?>
        </form>
        <section class="n3-stack">
            <h2 class="n3-heading">Manueller Reset</h2>
            <p>Alle Bestellungen<?= !empty($settings['reset_daily_note']) ? ', der Tageshinweis' : '' ?> und die manuelle Gewinnerauswahl werden gelöscht. Stimmen und Bewertungen bleiben erhalten.</p>
            <?php delete_form('manual_reset_daily_data', 0, 'Alle Bestellungen' . (!empty($settings['reset_daily_note']) ? ', den Tageshinweis' : '') . ' und die manuelle Gewinnerauswahl endgültig löschen?', 'Tagesdaten zurücksetzen'); ?>
        </section>
    </div>
<?php endif; ?>
