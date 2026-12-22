<section class="panel">
    <div class="panel-heading">
        <div><h2>Уволенные сотрудники</h2><p>Записи показаны только для просмотра истории и отчётов.</p></div>
    </div>
    <?php if (!$employees) : ?>
        <div class="empty-state">Архив пока пуст.</div>
    <?php else : ?>
        <div class="table-wrap"><table>
            <thead><tr><th>ФИО</th><th>Телефон</th><th>Уволен</th><th>Процент</th><th>История</th></tr></thead>
            <tbody>
            <?php foreach ($employees as $employee) : ?>
                <tr>
                    <td class="name-cell"><?= e($employee['full_name']) ?></td>
                    <td><?= e($employee['phone'] ?: '—') ?></td>
                    <td><?= e(format_datetime($employee['fired_at'])) ?></td>
                    <td><?= e(number_format((float)$employee['commission_percent'], 1, ',', ' ')) ?>%</td>
                    <td><div class="actions">
                        <a class="button button-small button-light" href="<?= e(url('schedule', ['master_id' => $employee['id']])) ?>">График</a>
                        <a class="button button-small button-light" href="<?= e(url('works', ['master_id' => $employee['id']])) ?>">Выполненные работы</a>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
