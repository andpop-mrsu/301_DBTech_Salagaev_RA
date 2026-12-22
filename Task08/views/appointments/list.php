<section class="panel">
    <div class="panel-heading">
        <div>
            <h2><?= e($employee['full_name']) ?></h2>
            <p>Записи мастера: запланированные, отменённые и завершённые.</p>
        </div>
        <?php if ($employee['fired_at'] === null) : ?>
            <a class="button button-primary" href="<?= e(url('appointment-form', ['master_id' => $employee['id'], 'context' => 'schedule'])) ?>">＋ Добавить запись</a>
        <?php endif; ?>
    </div>
    <?php if (!$records) : ?>
        <div class="empty-state">У этого мастера пока нет записей в графике.</div>
    <?php else : ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Начало</th><th>Клиент / автомобиль</th><th>Услуга</th><th>Бокс</th><th>Статус</th><th>Действия</th></tr></thead>
            <tbody>
            <?php foreach ($records as $record) : ?>
                <tr>
                    <td><?= e(format_datetime($record['start_at'])) ?><br><span class="muted">до <?= e((new DateTimeImmutable($record['end_at']))->format('H:i')) ?></span></td>
                    <td><strong><?= e($record['client_name']) ?></strong><br><span class="muted"><?= e($record['car_plate']) ?> · <?= e($record['client_phone']) ?></span></td>
                    <td><?= e($record['service_name']) ?><br><span class="muted"><?= e($record['category_name']) ?></span></td>
                    <td><?= e($record['bay_name']) ?></td>
                    <td><span class="status status-<?= e($record['status']) ?>"><?= e(status_label($record['status'])) ?></span></td>
                    <td><div class="actions">
                        <?php if ($record['status'] === 'completed') : ?>
                            <a class="button button-small button-light" href="<?= e(url('appointment-form', ['id' => $record['id'], 'context' => 'works'])) ?>">Открыть работу</a>
                        <?php elseif ($employee['fired_at'] === null) : ?>
                            <a class="button button-small button-light" href="<?= e(url('appointment-form', ['id' => $record['id'], 'context' => 'schedule'])) ?>">Редактировать</a>
                        <?php endif; ?>
                        <?php if ($employee['fired_at'] === null) : ?>
                            <a class="button button-small button-danger-light" href="<?= e(url('appointment-delete', ['id' => $record['id']])) ?>">Удалить</a>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
