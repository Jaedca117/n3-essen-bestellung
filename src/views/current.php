<?php if ($state['day_disabled']): ?>
    <p class="n3-note"><?= icon('calendar') ?>Bestellungen sind heute deaktiviert.</p>
<?php endif; ?>
<div class="workspace">
    <section class="n3-panel n3-stack">
        <h2 class="n3-heading">Heute</h2>
        <?php if (!$orders): ?><p class="n3-meta">Es liegen keine Bestellungen vor.</p><?php endif; ?>
        <?php foreach ($orders as $order): ?>
            <?php
            $id = (int) $order['id'];
            $editing = submitting('save_order_admin', $id);
            ?>
            <details class="entry" <?= $editing || submitting('delete_order_admin', $id) ? 'open' : '' ?>>
                <summary>
                    <?= icon('down') ?>
                    <span>#<?= $id ?> · <?= e($order['nickname']) ?><span class="sub n3-meta"><?= e($order['dish_name']) ?></span></span>
                    <span class="amount n3-number"><?= money((float) $order['price']) ?>
                        <span class="sub n3-meta"><?= $order['is_paid'] ? 'Bezahlt' : 'Offen' ?></span>
                    </span>
                </summary>
                <div class="editor n3-stack">
                    <form method="post" class="n3-stack n3-form">
                        <?php post_fields('save_order_admin', $id);
                        order_fields($editing ? $_POST : $order, $state['paypal_enabled'], true, $editing ? $fieldErrors : []);
                        save_button(false); ?>
                    </form>
                    <?php delete_form('delete_order_admin', $id, 'Bestellung „' . $order['dish_name'] . '“ von ' . $order['nickname'] . ' endgültig löschen?'); ?>
                </div>
            </details>
        <?php endforeach; ?>
    </section>
    <form method="post" class="n3-panel n3-stack n3-form">
        <h2 class="n3-heading">Tageseinstellungen</h2>
        <?php
        post_fields('save_current_settings');
        $values = submitting('save_current_settings') ? $_POST : $settings;
        field('daily_note', 'Tageshinweis', $values['daily_note'] ?? '', 'maxlength="200"');
        ?>
        <label class="n3-check">
            <input type="checkbox" name="reset_daily_note" value="1" <?= !empty($values['reset_daily_note']) ? 'checked' : '' ?>>Hinweis beim Reset löschen
        </label>
        <label class="n3-label">Gewinner
            <select class="n3-field" name="manual_winner_supplier_id"<?= field_error($fieldErrors, 'manual_winner_supplier_id') ?>>
                <option value="">Nach Abstimmung</option>
                <?php foreach ($suppliers as $supplier): ?>
                    <option value="<?= (int) $supplier['id'] ?>" <?= (int) ($values['manual_winner_supplier_id'] ?? 0) === (int) $supplier['id'] ? 'selected' : '' ?>>
                        #<?= (int) $supplier['id'] ?> · <?= e($supplier['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php error_text($fieldErrors, 'manual_winner_supplier_id'); save_button(); ?>
    </form>
</div>
