<section class="confirm-card">
    <div class="confirm-icon">!</div>
    <h2>Перевести мастера в архив?</h2>
    <p>Сотрудник <strong><?= e($employee['full_name']) ?></strong> перестанет отображаться в списке работающих мастеров.</p>
    <p>Записанные выполненные работы сохранятся. Будущие запланированные записи этого мастера будут отменены.</p>
    <div class="stats-row">
        <div><strong><?= e($completedCount) ?></strong><span>выполненных работ останется в истории</span></div>
        <div><strong><?= e($upcomingCount) ?></strong><span>будущих записей будет отменено</span></div>
    </div>
    <form method="post" action="index.php" class="form-actions">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="fire_employee">
        <input type="hidden" name="id" value="<?= e($employee['id']) ?>">
        <button class="button button-danger" type="submit">Да, уволить мастера</button>
        <a class="button button-light" href="<?= e(url('employees')) ?>">Отмена</a>
    </form>
</section>
