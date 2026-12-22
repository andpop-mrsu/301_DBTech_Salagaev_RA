<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = (string)($_POST['csrf_token'] ?? '');
    if ($token === '' || !hash_equals(csrf_token(), $token)) {
        throw new RuntimeException('Срок действия формы истёк. Обновите страницу и повторите действие.');
    }
}

function get_employee(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare("SELECT * FROM employees WHERE id = :id AND position = 'master'");
    $statement->execute(['id' => $id]);
    $row = $statement->fetch();
    return $row ?: null;
}

function get_appointment(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare('SELECT * FROM appointments WHERE id = :id');
    $statement->execute(['id' => $id]);
    $row = $statement->fetch();
    return $row ?: null;
}

function format_datetime(?string $value): string
{
    if (!$value) {
        return '—';
    }
    try {
        return (new DateTimeImmutable($value))->format('d.m.Y H:i');
    } catch (Throwable) {
        return $value;
    }
}

function datetime_local_value(?string $value): string
{
    if (!$value) {
        return '';
    }
    try {
        return (new DateTimeImmutable($value))->format('Y-m-d\\TH:i');
    } catch (Throwable) {
        return '';
    }
}

function status_label(string $status): string
{
    return match ($status) {
        'planned' => 'Запланирована',
        'completed' => 'Выполнена',
        'cancelled' => 'Отменена',
        'no_show' => 'Клиент не пришёл',
        default => $status,
    };
}

function fetch_appointment_details(PDO $pdo, int $masterId, bool $completedOnly = false): array
{
    $sql = "SELECT a.*, e.full_name AS master_name, s.name AS service_name,
                   cc.name AS category_name, b.name AS bay_name
            FROM appointments a
            JOIN employees e ON e.id = a.master_id
            JOIN services s ON s.id = a.service_id
            JOIN car_categories cc ON cc.id = a.car_category_id
            JOIN bays b ON b.id = a.bay_id
            WHERE a.master_id = :master_id";
    if ($completedOnly) {
        $sql .= " AND a.status = 'completed'";
    }
    $sql .= $completedOnly ? ' ORDER BY a.completed_at DESC, a.id DESC' : ' ORDER BY a.start_at ASC, a.id ASC';
    $statement = $pdo->prepare($sql);
    $statement->execute(['master_id' => $masterId]);
    return $statement->fetchAll();
}
