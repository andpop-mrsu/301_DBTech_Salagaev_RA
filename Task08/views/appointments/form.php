<?php
$isWorkForm = $context === 'works';
$currentMasterId = (int)($appointment['master_id'] ?? $masterId);
$defaultStart = $appointment['start_at'] ?? date('Y-m-d H:i', time() + 3600);
$defaultCompleted = $appointment['completed_at'] ?? date('Y-m-d H:i');
?>
<section class="form-card">
    <p class="form-intro">
        <?php if ($isWorkForm) : ?>
            Работа сохраняется со статусом «Выполнена». Стоимость и процент мастера фиксируются в записи для сохранения истории.
        <?php else : ?>
            Время окончания рассчитывается автоматически по длительности выбранной услуги. Система не позволит занять один бокс или мастера двумя записями одновременно.
        <?php endif; ?>
    </p>
    <form method="post" action="index.php" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_appointment">
        <input type="hidden" name="id" value="<?= e($appointment['id'] ?? '') ?>">
        <input type="hidden" name="context" value="<?= e($context) ?>">

        <label>Клиент <span class="required">*</span>
            <input name="client_name" maxlength="140" required value="<?= e($appointment['client_name'] ?? '') ?>">
        </label>
        <label>Телефон клиента <span class="required">*</span>
            <input name="client_phone" maxlength="40" required value="<?= e($appointment['client_phone'] ?? '') ?>">
        </label>
        <label>Номер автомобиля <span class="required">*</span>
            <input name="car_plate" maxlength="20" required value="<?= e($appointment['car_plate'] ?? '') ?>" placeholder="А123АА">
        </label>
        <label>Категория автомобиля <span class="required">*</span>
            <select name="car_category_id" id="car-category" required>
                <option value="">Выберите категорию</option>
                <?php foreach ($categories as $category) : ?>
                    <option value="<?= e($category['id']) ?>" <?= (int)($appointment['car_category_id'] ?? 0) === (int)$category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="full-width">Услуга <span class="required">*</span>
            <select name="service_id" id="service-select" required data-selected="<?= e($appointment['service_id'] ?? '') ?>">
                <option value="">Сначала выберите категорию</option>
                <?php foreach ($services as $service) : ?>
                    <option value="<?= e($service['id']) ?>" data-category="<?= e($service['category_id']) ?>" data-duration="<?= e($service['duration_minutes']) ?>" data-price="<?= e($service['price']) ?>" <?= (int)($appointment['service_id'] ?? 0) === (int)$service['id'] ? 'selected' : '' ?>><?= e($service['name']) ?> — <?= e($service['duration_minutes']) ?> мин. / <?= e(number_format((float)$service['price'], 2, ',', ' ')) ?> ₽ (<?= e($service['category_name']) ?>)</option>
                <?php endforeach; ?>
            </select>
            <span class="field-hint" id="service-hint">Продолжительность и цена определяются по справочнику услуг.</span>
        </label>
        <label>Мастер <span class="required">*</span>
            <select name="master_id" required <?= $isWorkForm && $appointment ? 'disabled' : '' ?>>
                <?php foreach ($masterOptions as $masterOption) : ?>
                    <option value="<?= e($masterOption['id']) ?>" <?= $currentMasterId === (int)$masterOption['id'] ? 'selected' : '' ?>><?= e($masterOption['full_name']) ?><?= $masterOption['fired_at'] !== null ? ' (уволен — историческая запись)' : '' ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($isWorkForm && $appointment) : ?><input type="hidden" name="master_id" value="<?= e($currentMasterId) ?>"><?php endif; ?>
        </label>
        <label>Бокс <span class="required">*</span>
            <select name="bay_id" required>
                <option value="">Выберите бокс</option>
                <?php foreach ($bays as $bay) : ?>
                    <option value="<?= e($bay['id']) ?>" <?= (int)($appointment['bay_id'] ?? 0) === (int)$bay['id'] ? 'selected' : '' ?>><?= e($bay['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Начало <span class="required">*</span>
            <input type="datetime-local" name="start_at" required value="<?= e(datetime_local_value($defaultStart)) ?>">
        </label>
        <?php if ($isWorkForm) : ?>
            <label>Время выполнения <span class="required">*</span>
                <input type="datetime-local" name="completed_at" required value="<?= e(datetime_local_value($defaultCompleted)) ?>">
            </label>
        <?php else : ?>
            <label>Статус записи
                <select name="status">
                    <?php $currentStatus = $appointment['status'] ?? 'planned'; ?>
                    <option value="planned" <?= $currentStatus === 'planned' ? 'selected' : '' ?>>Запланирована</option>
                    <option value="cancelled" <?= $currentStatus === 'cancelled' ? 'selected' : '' ?>>Отменена</option>
                    <option value="no_show" <?= $currentStatus === 'no_show' ? 'selected' : '' ?>>Клиент не пришёл</option>
                </select>
            </label>
        <?php endif; ?>
        <label class="full-width">Комментарий
            <textarea name="notes" rows="3" maxlength="1000"><?= e($appointment['notes'] ?? '') ?></textarea>
        </label>
        <div class="form-actions full-width">
            <button class="button button-primary" type="submit">Сохранить</button>
            <a class="button button-light" href="<?= e($isWorkForm ? url('works', ['master_id' => $currentMasterId]) : url('schedule', ['master_id' => $currentMasterId])) ?>">Отмена</a>
        </div>
    </form>
</section>
