<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$page = (string)($_GET['page'] ?? 'employees');
$allowedPages = [
    'employees', 'employee-form', 'employee-delete', 'archive',
    'schedule', 'appointment-form', 'appointment-delete', 'works'
];
if (!in_array($page, $allowedPages, true)) {
    http_response_code(404);
    $page = 'employees';
}

$pageError = null;
$formValues = [];
$flash = get_flash();

/* Все операции изменения данных выполняются POST-запросами и подготовленными PDO-запросами. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'save_employee') {
            $id = (int)($_POST['id'] ?? 0);
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $phone = trim((string)($_POST['phone'] ?? ''));
            $commission = filter_var($_POST['commission_percent'] ?? null, FILTER_VALIDATE_FLOAT);

            if ($fullName === '') {
                throw new InvalidArgumentException('Укажите ФИО мастера.');
            }
            if ($commission === false || $commission < 0 || $commission > 100) {
                throw new InvalidArgumentException('Процент оплаты должен быть числом от 0 до 100.');
            }

            if ($id > 0) {
                $statement = $pdo->prepare("UPDATE employees
                    SET full_name = :full_name, phone = :phone, commission_percent = :commission
                    WHERE id = :id AND position = 'master' AND fired_at IS NULL");
                $statement->execute([
                    'full_name' => $fullName,
                    'phone' => $phone !== '' ? $phone : null,
                    'commission' => $commission,
                    'id' => $id,
                ]);
                if ($statement->rowCount() === 0 && !get_employee($pdo, $id)) {
                    throw new RuntimeException('Действующий мастер не найден.');
                }
                set_flash('success', 'Данные мастера обновлены.');
            } else {
                $statement = $pdo->prepare("INSERT INTO employees
                    (full_name, phone, position, commission_percent)
                    VALUES (:full_name, :phone, 'master', :commission)");
                $statement->execute([
                    'full_name' => $fullName,
                    'phone' => $phone !== '' ? $phone : null,
                    'commission' => $commission,
                ]);
                set_flash('success', 'Новый мастер добавлен.');
            }
            redirect(url('employees'));
        }

        if ($action === 'fire_employee') {
            $id = (int)($_POST['id'] ?? 0);
            $employee = get_employee($pdo, $id);
            if (!$employee || $employee['fired_at'] !== null) {
                throw new RuntimeException('Действующий мастер не найден.');
            }
            $pdo->beginTransaction();
            // Будущие запланированные визиты отменяются, выполненные работы остаются в истории.
            $cancel = $pdo->prepare("UPDATE appointments
                SET status = 'cancelled'
                WHERE master_id = :id AND status = 'planned' AND start_at >= CURRENT_TIMESTAMP");
            $cancel->execute(['id' => $id]);
            $fire = $pdo->prepare('UPDATE employees SET fired_at = CURRENT_TIMESTAMP WHERE id = :id');
            $fire->execute(['id' => $id]);
            $pdo->commit();
            set_flash('success', 'Мастер переведён в архив. История его работ сохранена.');
            redirect(url('employees'));
        }

        if ($action === 'save_appointment') {
            $id = (int)($_POST['id'] ?? 0);
            $context = (string)($_POST['context'] ?? 'schedule');
            $context = $context === 'works' ? 'works' : 'schedule';
            $oldAppointment = $id > 0 ? get_appointment($pdo, $id) : null;
            if ($id > 0 && !$oldAppointment) {
                throw new RuntimeException('Запись не найдена.');
            }

            $clientName = trim((string)($_POST['client_name'] ?? ''));
            $clientPhone = trim((string)($_POST['client_phone'] ?? ''));
            $carPlate = trim((string)($_POST['car_plate'] ?? ''));
            $categoryId = (int)($_POST['car_category_id'] ?? 0);
            $serviceId = (int)($_POST['service_id'] ?? 0);
            $bayId = (int)($_POST['bay_id'] ?? 0);
            $startInput = trim((string)($_POST['start_at'] ?? ''));
            $notes = trim((string)($_POST['notes'] ?? ''));

            if ($clientName === '' || $clientPhone === '' || $carPlate === '') {
                throw new InvalidArgumentException('Заполните имя клиента, телефон и номер автомобиля.');
            }
            if (!$categoryId || !$serviceId || !$bayId || $startInput === '') {
                throw new InvalidArgumentException('Выберите категорию, услугу, бокс и время начала.');
            }

            $serviceStatement = $pdo->prepare('SELECT * FROM services WHERE id = :id AND category_id = :category_id');
            $serviceStatement->execute(['id' => $serviceId, 'category_id' => $categoryId]);
            $service = $serviceStatement->fetch();
            if (!$service) {
                throw new InvalidArgumentException('Выбранная услуга не относится к указанной категории автомобиля.');
            }

            if ($context === 'works' && $oldAppointment) {
                // Для редактирования исторической работы мастер и его процент фиксируются.
                $masterId = (int)$oldAppointment['master_id'];
                $commission = (float)$oldAppointment['commission_percent_at_work'];
            } else {
                $masterId = (int)($_POST['master_id'] ?? 0);
                $masterStatement = $pdo->prepare("SELECT * FROM employees WHERE id = :id AND position = 'master'");
                $masterStatement->execute(['id' => $masterId]);
                $master = $masterStatement->fetch();
                if (!$master || ($master['fired_at'] !== null && (!$oldAppointment || (int)$oldAppointment['master_id'] !== $masterId))) {
                    throw new InvalidArgumentException('Выберите действующего мастера.');
                }
                $commission = (float)$master['commission_percent'];
            }

            $startDate = DateTimeImmutable::createFromFormat('Y-m-d\\TH:i', $startInput);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (!$startDate || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))) {
                throw new InvalidArgumentException('Укажите корректные дату и время начала.');
            }
            $endDate = $startDate->modify('+' . (int)$service['duration_minutes'] . ' minutes');
            $startAt = $startDate->format('Y-m-d H:i:s');
            $endAt = $endDate->format('Y-m-d H:i:s');

            if ($context === 'works') {
                $status = 'completed';
                $completedInput = trim((string)($_POST['completed_at'] ?? ''));
                $completedDate = $completedInput !== ''
                    ? DateTimeImmutable::createFromFormat('Y-m-d\\TH:i', $completedInput)
                    : new DateTimeImmutable();
                if (!$completedDate) {
                    throw new InvalidArgumentException('Укажите корректное время выполнения работы.');
                }
                $completedAt = $completedDate->format('Y-m-d H:i:s');
            } else {
                $status = (string)($_POST['status'] ?? 'planned');
                if (!in_array($status, ['planned', 'cancelled', 'no_show'], true)) {
                    throw new InvalidArgumentException('Недопустимый статус записи.');
                }
                $completedAt = null;
            }

            $params = [
                'client_name' => $clientName,
                'client_phone' => $clientPhone,
                'car_plate' => $carPlate,
                'car_category_id' => $categoryId,
                'service_id' => $serviceId,
                'master_id' => $masterId,
                'bay_id' => $bayId,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'status' => $status,
                'price_at_booking' => (float)$service['price'],
                'commission_percent_at_work' => $commission,
                'completed_at' => $completedAt,
                'notes' => $notes !== '' ? $notes : null,
            ];

            if ($id > 0) {
                $params['id'] = $id;
                $statement = $pdo->prepare('UPDATE appointments SET
                    client_name = :client_name, client_phone = :client_phone, car_plate = :car_plate,
                    car_category_id = :car_category_id, service_id = :service_id, master_id = :master_id,
                    bay_id = :bay_id, start_at = :start_at, end_at = :end_at, status = :status,
                    price_at_booking = :price_at_booking, commission_percent_at_work = :commission_percent_at_work,
                    completed_at = :completed_at, notes = :notes WHERE id = :id');
                $statement->execute($params);
                set_flash('success', $context === 'works' ? 'Выполненная работа обновлена.' : 'Запись в графике обновлена.');
            } else {
                $statement = $pdo->prepare('INSERT INTO appointments
                    (client_name, client_phone, car_plate, car_category_id, service_id, master_id, bay_id,
                     start_at, end_at, status, price_at_booking, commission_percent_at_work, completed_at, notes)
                    VALUES (:client_name, :client_phone, :car_plate, :car_category_id, :service_id, :master_id, :bay_id,
                     :start_at, :end_at, :status, :price_at_booking, :commission_percent_at_work, :completed_at, :notes)');
                $statement->execute($params);
                set_flash('success', $context === 'works' ? 'Выполненная работа добавлена.' : 'Запись добавлена в график.');
            }
            redirect($context === 'works'
                ? url('works', ['master_id' => $masterId])
                : url('schedule', ['master_id' => $masterId]));
        }

        if ($action === 'delete_appointment') {
            $id = (int)($_POST['id'] ?? 0);
            $appointment = get_appointment($pdo, $id);
            if (!$appointment) {
                throw new RuntimeException('Запись не найдена.');
            }
            $masterId = (int)$appointment['master_id'];
            $wasWork = $appointment['status'] === 'completed';
            $delete = $pdo->prepare('DELETE FROM appointments WHERE id = :id');
            $delete->execute(['id' => $id]);
            set_flash('success', $wasWork ? 'Запись о выполненной работе удалена.' : 'Запись из графика удалена.');
            redirect($wasWork ? url('works', ['master_id' => $masterId]) : url('schedule', ['master_id' => $masterId]));
        }

        throw new RuntimeException('Неизвестная операция.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = $exception->getMessage();
        if ($exception instanceof PDOException && str_contains($message, 'UNIQUE constraint failed')) {
            $message = 'Такой номер телефона уже используется другим сотрудником.';
        } elseif ($exception instanceof PDOException && str_contains($message, 'Бокс или мастер уже занят')) {
            $message = 'Выбранный мастер или бокс уже занят в это время. Выберите другой интервал.';
        }
        $pageError = $message;
        $flash = ['type' => 'error', 'message' => $message];
        $formValues = $_POST;
        if ($action === 'save_employee') {
            $page = 'employee-form';
        } elseif ($action === 'save_appointment') {
            $page = 'appointment-form';
        }
    }
}

$view = '';
$title = 'Автомойка — управление';

try {
    if ($page === 'employees') {
        $title = 'Действующие мастера';
        $statement = $pdo->query("SELECT * FROM employees
            WHERE position = 'master' AND fired_at IS NULL
            ORDER BY substr(full_name, 1, instr(full_name || ' ', ' ') - 1) COLLATE NOCASE, full_name COLLATE NOCASE");
        $employees = $statement->fetchAll();
        $view = __DIR__ . '/../views/employees/list.php';
    } elseif ($page === 'employee-form') {
        $id = (int)($_GET['id'] ?? ($formValues['id'] ?? 0));
        $employee = $id > 0 ? get_employee($pdo, $id) : null;
        if ($formValues) {
            $employee = array_merge($employee ?? [], $formValues);
        }
        if ($id > 0 && (!$employee || (isset($employee['fired_at']) && $employee['fired_at'] !== null))) {
            throw new RuntimeException('Действующий мастер не найден.');
        }
        $title = $id > 0 ? 'Редактирование мастера' : 'Добавление мастера';
        $view = __DIR__ . '/../views/employees/form.php';
    } elseif ($page === 'employee-delete') {
        $id = (int)($_GET['id'] ?? 0);
        $employee = get_employee($pdo, $id);
        if (!$employee || $employee['fired_at'] !== null) {
            throw new RuntimeException('Действующий мастер не найден.');
        }
        $statement = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE master_id = :id AND status = 'completed'");
        $statement->execute(['id' => $id]);
        $completedCount = (int)$statement->fetchColumn();
        $statement = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE master_id = :id AND status = 'planned' AND start_at >= CURRENT_TIMESTAMP");
        $statement->execute(['id' => $id]);
        $upcomingCount = (int)$statement->fetchColumn();
        $title = 'Удаление мастера';
        $view = __DIR__ . '/../views/employees/delete.php';
    } elseif ($page === 'archive') {
        $title = 'Архив уволенных мастеров';
        $statement = $pdo->query("SELECT * FROM employees WHERE position = 'master' AND fired_at IS NOT NULL
            ORDER BY fired_at DESC, full_name COLLATE NOCASE");
        $employees = $statement->fetchAll();
        $view = __DIR__ . '/../views/employees/archive.php';
    } elseif ($page === 'schedule' || $page === 'works') {
        $masterId = (int)($_GET['master_id'] ?? 0);
        $employee = get_employee($pdo, $masterId);
        if (!$employee) {
            throw new RuntimeException('Мастер не найден.');
        }
        $isWorks = $page === 'works';
        $title = $isWorks ? 'Выполненные работы' : 'График мастера';
        $records = fetch_appointment_details($pdo, $masterId, $isWorks);
        $view = $isWorks ? __DIR__ . '/../views/works/list.php' : __DIR__ . '/../views/appointments/list.php';
    } elseif ($page === 'appointment-form') {
        $id = (int)($_GET['id'] ?? ($formValues['id'] ?? 0));
        $context = (($_GET['context'] ?? $formValues['context'] ?? 'schedule') === 'works') ? 'works' : 'schedule';
        $appointment = $id > 0 ? get_appointment($pdo, $id) : null;
        if ($id > 0 && !$appointment) {
            throw new RuntimeException('Запись не найдена.');
        }
        if ($appointment) {
            if ($context === 'works' && $appointment['status'] !== 'completed') {
                throw new RuntimeException('Эта запись не является выполненной работой.');
            }
            if ($context === 'schedule' && $appointment['status'] === 'completed') {
                throw new RuntimeException('Выполненную работу редактируйте в разделе выполненных работ.');
            }
            $masterId = (int)$appointment['master_id'];
            $employee = get_employee($pdo, $masterId);
            if ($context === 'schedule' && $employee && $employee['fired_at'] !== null) {
                throw new RuntimeException('График уволенного мастера доступен только для просмотра.');
            }
        } else {
            $masterId = (int)($_GET['master_id'] ?? ($formValues['master_id'] ?? 0));
            $employee = get_employee($pdo, $masterId);
            if (!$employee || $employee['fired_at'] !== null) {
                throw new RuntimeException('Для новой записи выберите действующего мастера.');
            }
        }
        if ($formValues) {
            $appointment = array_merge($appointment ?? [], $formValues);
        }
        $masterStatement = $pdo->query("SELECT id, full_name, commission_percent, fired_at FROM employees WHERE position = 'master' AND fired_at IS NULL ORDER BY full_name COLLATE NOCASE");
        $masterOptions = $masterStatement->fetchAll();
        if ($employee && $employee['fired_at'] !== null) {
            $masterOptions[] = $employee;
        }
        $categories = $pdo->query('SELECT * FROM car_categories ORDER BY name')->fetchAll();
        $services = $pdo->query('SELECT s.*, c.name AS category_name FROM services s JOIN car_categories c ON c.id = s.category_id ORDER BY c.name, s.name')->fetchAll();
        $bays = $pdo->query('SELECT * FROM bays WHERE is_active = 1 ORDER BY name')->fetchAll();
        $title = $context === 'works'
            ? ($id > 0 ? 'Редактирование выполненной работы' : 'Добавление выполненной работы')
            : ($id > 0 ? 'Редактирование записи' : 'Новая запись в график');
        $view = __DIR__ . '/../views/appointments/form.php';
    } elseif ($page === 'appointment-delete') {
        $id = (int)($_GET['id'] ?? 0);
        $appointment = get_appointment($pdo, $id);
        if (!$appointment) {
            throw new RuntimeException('Запись не найдена.');
        }
        $employee = get_employee($pdo, (int)$appointment['master_id']);
        $title = $appointment['status'] === 'completed' ? 'Удаление выполненной работы' : 'Удаление записи';
        $view = __DIR__ . '/../views/appointments/delete.php';
    }
} catch (Throwable $exception) {
    $pageError = $exception->getMessage();
    $title = 'Не удалось открыть страницу';
    $view = __DIR__ . '/../views/error.php';
}

require __DIR__ . '/../views/layout/header.php';
if ($flash) :
    ?>
    <div class="notice notice-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php
endif;
if ($pageError && !$flash) :
    ?>
    <div class="notice notice-error"><?= e($pageError) ?></div>
    <?php
endif;
if ($view !== '') :
    require $view;
endif;
require __DIR__ . '/../views/layout/footer.php';
