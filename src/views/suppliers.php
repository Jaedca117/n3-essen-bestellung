<div class="workspace">
    <section class="n3-panel">
        <h2 class="n3-heading">Anbieter</h2>
        <?php if (!$suppliers): ?><p class="n3-meta">Noch keine Lieferanten angelegt.</p><?php endif; ?>
        <?php foreach (array_merge([[]], $suppliers) as $supplier): ?>
            <?php
            $id = (int) ($supplier['id'] ?? 0);
            $stats = $supplierRatingStats[$id] ?? null;
            $editing = submitting('save_supplier', $id);
            $values = $editing ? $_POST : $supplier;
            $errors = $editing ? $fieldErrors : [];
            $days = $editing ? sanitize_weekday_input($_POST['available_weekdays'] ?? []) : parse_supplier_weekdays($supplier['available_weekdays'] ?? '');
            ?>
            <details class="entry" <?= $editing || submitting('delete_supplier', $id) ? 'open' : '' ?>>
                <summary>
                    <?= icon($id ? 'down' : 'plus') ?>
                    <?php if ($id): ?>
                        <span>#<?= $id ?> · <?= e($supplier['name']) ?>
                            <span class="sub n3-meta"><?= e($supplier['category_name']) ?> · <?= $stats ? 'Ø ' . number_format($stats['avg'], 2, ',', '.') . ' von 5' : 'Noch nicht bewertet' ?></span>
                        </span>
                        <span class="n3-state" data-tone="<?= $supplier['is_active'] ? 'success' : 'neutral' ?>"><?= $supplier['is_active'] ? 'Aktiv' : 'Inaktiv' ?></span>
                    <?php else: ?>Neuer Lieferant<?php endif; ?>
                </summary>
                <div class="editor n3-stack">
                    <?php if ($stats): ?>
                        <p class="n3-meta"><?= $stats['count'] ?> <?= $stats['count'] === 1 ? 'Bewertung' : 'Bewertungen' ?> · <?= $stats['sum'] ?> <?= $stats['sum'] === 1 ? 'Stern' : 'Sterne' ?> insgesamt</p>
                    <?php endif; ?>
                    <form method="post" class="n3-stack n3-form">
                        <?php post_fields('save_supplier', $id);
                        field('name', 'Name', $values['name'] ?? '', 'maxlength="120" required', $errors); ?>
                        <label class="n3-label">Kategorie *
                            <select class="n3-field" name="category_id" required<?= field_error($errors, 'category_id') ?>>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>" <?= (int) ($values['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php error_text($errors, 'category_id'); ?>
                        </label>
                        <?php if (!$categories): ?><p class="n3-note">Lege zuerst eine Kategorie an.</p><?php endif; ?>
                        <?php field('menu_url', 'Link zur Speisekarte', $values['menu_url'] ?? '', 'maxlength="255" inputmode="url"'); ?>
                        <label class="n3-label">Bestellverfahren
                            <textarea class="n3-field" name="order_method" rows="3" maxlength="1000"><?= e($values['order_method'] ?? '') ?></textarea>
                        </label>
                        <?php weekday_checks('available_weekdays', 'Verfügbar (ohne Auswahl täglich)', $days); ?>
                        <label class="n3-check"><input type="checkbox" name="is_active" value="1" <?= (!$editing && !$id) || !empty($values['is_active']) ? 'checked' : '' ?>>Aktiv</label>
                        <?php save_button(false); ?>
                    </form>
                    <?php if ($id) delete_form('delete_supplier', $id, '„' . $supplier['name'] . '“ mit allen Stimmen und Bewertungen endgültig löschen?'); ?>
                </div>
            </details>
        <?php endforeach; ?>
    </section>
    <section class="n3-panel">
        <h2 class="n3-heading">Kategorien</h2>
        <?php foreach (array_merge([[]], $categories) as $category): ?>
            <?php
            $id = (int) ($category['id'] ?? 0);
            $editing = submitting('save_category', $id);
            ?>
            <details class="entry" <?= $editing || submitting('delete_category', $id) ? 'open' : '' ?>>
                <summary><?= icon($id ? 'down' : 'plus') ?><span><?= $id ? '#' . $id . ' · ' . e($category['name']) : 'Neue Kategorie' ?></span></summary>
                <div class="editor n3-stack">
                    <form method="post" class="n3-stack n3-form">
                        <?php post_fields('save_category', $id);
                        field('name', 'Name', $editing ? $_POST['name'] : ($category['name'] ?? ''), 'maxlength="80" required', $editing ? $fieldErrors : []);
                        save_button(false); ?>
                    </form>
                    <?php if ($id) delete_form('delete_category', $id, 'Kategorie „' . $category['name'] . '“ endgültig löschen?'); ?>
                </div>
            </details>
        <?php endforeach; ?>
    </section>
</div>
