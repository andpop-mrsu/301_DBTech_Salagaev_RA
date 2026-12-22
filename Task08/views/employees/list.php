<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Работающие мастера</h2>
            <p>Список отсортирован по фамилии. Уволенные сотрудники доступны в архиве.</p>
        </div>
        <a class="button button-primary" href="<?= e(url('employee-form')) ?>">＋ Добавить мастера</a>
    </div>
    <?php if (!$employees) : ?>
        <div class="empty-state">Пока нет действующих мастеров. Добавьте первую запись.</div>
    <?php else : ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>ФИО</th><th>Телефон</th><th>Стаж с</th><th>Процент оплаты</th><th>Действия</th></tr>
                </thead>
                <tbody>
                <?php foreach ($employees as $employee) : ?>
                    <tr>
                        <td class="name-cell"><?= e($employee['full_name']) ?></td>
                        <td><?= e($employee['phone'] ?: '—') ?></td>
                        <td><?= e(format_datetime($employee['hired_at'])) ?></td>
                        <td><span class="percent-pill"><?= e(number_format((float)$employee['commission_percent'], 1, ',', ' ')) ?>%</span></td>
                        <td>
                            <div class="actions">
                                <a class="button button-small button-light" href="<?= e(url('employee-form', ['id' => $employee['id']])) ?>">Редактировать</a>
                                <a class="button button-small button-light" href="<?= e(url('schedule', ['master_id' => $employee['id']])) ?>">График</a>
                                <a class="button button-small button-light" href="<?= e(url('works', ['master_id' => $employee['id']])) ?>">Выполненные работы</a>
                                <a class="button button-small button-danger-light" href="<?= e(url('employee-delete', ['id' => $employee['id']])) ?>">Удалить</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
