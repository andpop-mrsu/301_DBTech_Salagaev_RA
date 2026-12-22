<section class="form-card narrow-card">
    <p class="form-intro">Укажите персональные данные мастера и индивидуальный процент от выручки за выполненные работы.</p>
    <form method="post" action="index.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_employee">
        <input type="hidden" name="id" value="<?= e($employee['id'] ?? '') ?>">
        <label>ФИО мастера <span class="required">*</span>
            <input type="text" name="full_name" maxlength="160" required value="<?= e($employee['full_name'] ?? '') ?>" placeholder="Иванов Иван Иванович">
        </label>
        <label>Телефон
            <input type="tel" name="phone" maxlength="40" value="<?= e($employee['phone'] ?? '') ?>" placeholder="+7-900-000-00-00">
        </label>
        <label>Процент от выручки, % <span class="required">*</span>
            <input type="number" name="commission_percent" min="0" max="100" step="0.01" required value="<?= e($employee['commission_percent'] ?? '30') ?>">
        </label>
        <div class="form-actions">
            <button class="button button-primary" type="submit">Сохранить</button>
            <a class="button button-light" href="<?= e(url('employees')) ?>">Отмена</a>
        </div>
    </form>
</section>
