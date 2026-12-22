<section class="panel">
    <div class="panel-heading">
        <div><h2><?= e($employee['full_name']) ?></h2><p>Выполненные услуги с датой, стоимостью и рассчитанным вознаграждением.</p></div>
        <?php if ($employee['fired_at'] === null) : ?>
            <a class="button button-primary" href="<?= e(url('appointment-form', ['master_id' => $employee['id'], 'context' => 'works'])) ?>">＋ Добавить работу</a>
        <?php endif; ?>
    </div>
    <?php if (!$records) : ?>
        <div class="empty-state">Выполненных работ пока нет.</div>
    <?php else : ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Дата выполнения</th><th>Клиент / автомобиль</th><th>Услуга</th><th>Бокс</th><th>Стоимость</th><th>Вознаграждение</th><th>Действия</th></tr></thead>
            <tbody>
            <?php foreach ($records as $record) : ?>
                <tr>
                    <td><?= e(format_datetime($record['completed_at'])) ?></td>
                    <td><strong><?= e($record['client_name']) ?></strong><br><span class="muted"><?= e($record['car_plate']) ?></span></td>
                    <td><?= e($record['service_name']) ?><br><span class="muted"><?= e($record['category_name']) ?></span></td>
                    <td><?= e($record['bay_name']) ?></td>
                    <td class="money-cell"><?= e(number_format((float)$record['price_at_booking'], 2, ',', ' ')) ?> ₽</td>
                    <td><?= e(number_format((float)$record['price_at_booking'] * (float)$record['commission_percent_at_work'] / 100, 2, ',', ' ')) ?> ₽</td>
                    <td><div class="actions">
                        <a class="button button-small button-light" href="<?= e(url('appointment-form', ['id' => $record['id'], 'context' => 'works'])) ?>">Редактировать</a>
                        <a class="button button-small button-danger-light" href="<?= e(url('appointment-delete', ['id' => $record['id']])) ?>">Удалить</a>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="4">Итого по отображённым работам</th><th><?= e(number_format(array_sum(array_map(static fn($r) => (float)$r['price_at_booking'], $records)), 2, ',', ' ')) ?> ₽</th><th><?= e(number_format(array_sum(array_map(static fn($r) => (float)$r['price_at_booking'] * (float)$r['commission_percent_at_work'] / 100, $records)), 2, ',', ' ')) ?> ₽</th><th></th></tr></tfoot>
        </table></div>
    <?php endif; ?>
</section>
