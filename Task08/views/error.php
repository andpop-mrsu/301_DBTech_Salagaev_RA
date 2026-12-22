<section class="confirm-card">
    <div class="confirm-icon">!</div>
    <h2>Не удалось открыть страницу</h2>
    <p><?= e($pageError ?? 'Произошла неизвестная ошибка.') ?></p>
    <a class="button button-primary" href="<?= e(url('employees')) ?>">Вернуться к мастерам</a>
</section>
