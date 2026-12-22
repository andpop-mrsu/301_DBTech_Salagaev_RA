<section class="confirm-card">
    <div class="confirm-icon">!</div>
    <h2>Удалить эту запись?</h2>
    <p>Клиент: <strong><?= e($appointment['client_name']) ?></strong>, автомобиль: <strong><?= e($appointment['car_plate']) ?></strong>.</p>
    <p>Дата и время: <strong><?= e(format_datetime($appointment['start_at'])) ?></strong>.</p>
    <?php if ($appointment['status'] === 'completed') : ?>
        <p class="warning-text">Это удалит запись о выполненной работе из истории мастера.</p>
    <?php else : ?>
        <p>Запись будет удалена из графика.</p>
    <?php endif; ?>
    <form method="post" action="index.php" class="form-actions">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="delete_appointment">
        <input type="hidden" name="id" value="<?= e($appointment['id']) ?>">
        <button class="button button-danger" type="submit">Удалить запись</button>
        <a class="button button-light" href="<?= e($appointment['status'] === 'completed' ? url('works', ['master_id' => $appointment['master_id']]) : url('schedule', ['master_id' => $appointment['master_id']])) ?>">Отмена</a>
    </form>
</section>
