-- Лабораторная работа 7. Автомойка.
-- SQLite. Скрипт пересоздаёт структуру и заполняет её тестовыми данными.

PRAGMA foreign_keys = ON;

BEGIN IMMEDIATE;

DROP VIEW IF EXISTS v_completed_works;
DROP VIEW IF EXISTS v_master_revenue;
DROP TRIGGER IF EXISTS trg_appointments_validate_insert;
DROP TRIGGER IF EXISTS trg_appointments_validate_update;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS bays;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS car_categories;
DROP TABLE IF EXISTS employees;

-- Работники автомойки. Уволенные сотрудники не удаляются:
-- fired_at заполняется датой увольнения, история работ сохраняется.
CREATE TABLE employees (
    id                  INTEGER PRIMARY KEY,
    full_name           TEXT NOT NULL CHECK (length(trim(full_name)) > 0),
    phone               TEXT UNIQUE,
    position            TEXT NOT NULL DEFAULT 'master'
                        CHECK (position IN ('master', 'administrator')),
    commission_percent  REAL NOT NULL DEFAULT 0
                        CHECK (commission_percent >= 0 AND commission_percent <= 100),
    hired_at            TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fired_at            TEXT,
    CHECK (fired_at IS NULL OR datetime(fired_at) IS NOT NULL),
    CHECK (position = 'master' OR commission_percent = 0)
);

-- Категории автомобилей.
CREATE TABLE car_categories (
    id          INTEGER PRIMARY KEY,
    name        TEXT NOT NULL UNIQUE CHECK (length(trim(name)) > 0),
    description TEXT
);

-- Услуга относится к одной категории автомобиля.
CREATE TABLE services (
    id               INTEGER PRIMARY KEY,
    category_id      INTEGER NOT NULL,
    name             TEXT NOT NULL CHECK (length(trim(name)) > 0),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes > 0),
    price            REAL NOT NULL CHECK (price >= 0),
    FOREIGN KEY (category_id) REFERENCES car_categories(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE (category_id, name),
    -- Нужен для составного внешнего ключа в appointments:
    UNIQUE (id, category_id)
);

-- Посты/боксы автомойки.
CREATE TABLE bays (
    id          INTEGER PRIMARY KEY,
    name        TEXT NOT NULL UNIQUE CHECK (length(trim(name)) > 0),
    description TEXT,
    is_active   INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1))
);

-- Запись одновременно является учётной записью выполненной работы:
-- status='completed' означает, что работа выполнена.
-- Клиент и автомобиль хранятся прямо в записи, отдельные таблицы клиентов
-- и автомобилей не создаются, так как спецификация не требует их реестра.
CREATE TABLE appointments (
    id                          INTEGER PRIMARY KEY,
    client_name                 TEXT NOT NULL CHECK (length(trim(client_name)) > 0),
    client_phone                TEXT NOT NULL CHECK (length(trim(client_phone)) > 0),
    car_plate                   TEXT NOT NULL CHECK (length(trim(car_plate)) > 0),
    car_category_id             INTEGER NOT NULL,
    service_id                  INTEGER NOT NULL,
    master_id                   INTEGER NOT NULL,
    bay_id                      INTEGER NOT NULL,
    start_at                    TEXT NOT NULL,
    end_at                      TEXT NOT NULL,
    status                      TEXT NOT NULL DEFAULT 'planned'
                                CHECK (status IN ('planned', 'completed', 'cancelled', 'no_show')),
    price_at_booking            REAL NOT NULL CHECK (price_at_booking >= 0),
    commission_percent_at_work  REAL NOT NULL
                                CHECK (commission_percent_at_work >= 0 AND commission_percent_at_work <= 100),
    completed_at                TEXT,
    notes                       TEXT,
    created_at                  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id, car_category_id) REFERENCES services(id, category_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (master_id) REFERENCES employees(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (bay_id) REFERENCES bays(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CHECK (strftime('%s', start_at) IS NOT NULL),
    CHECK (strftime('%s', end_at) IS NOT NULL),
    CHECK (strftime('%s', end_at) > strftime('%s', start_at)),
    CHECK (
        (status = 'completed' AND completed_at IS NOT NULL AND datetime(completed_at) IS NOT NULL)
        OR
        (status <> 'completed' AND completed_at IS NULL)
    )
);

-- Проверка мастера, длительности услуги, процента мастера и занятости бокса/мастера.
CREATE TRIGGER trg_appointments_validate_insert
BEFORE INSERT ON appointments
BEGIN
    SELECT CASE
        WHEN NOT EXISTS (
            SELECT 1 FROM employees e
            WHERE e.id = NEW.master_id
              AND e.position = 'master'
              AND e.fired_at IS NULL
        ) THEN RAISE(ABORT, 'Выбранный сотрудник не является действующим мастером')
    END;

    SELECT CASE
        WHEN NOT EXISTS (
            SELECT 1
            FROM services s
            WHERE s.id = NEW.service_id
              AND s.category_id = NEW.car_category_id
              AND ROUND((julianday(NEW.end_at) - julianday(NEW.start_at)) * 1440) = s.duration_minutes
        ) THEN RAISE(ABORT, 'Длительность записи должна совпадать с длительностью услуги')
    END;

    SELECT CASE
        WHEN NEW.commission_percent_at_work <> (
            SELECT e.commission_percent FROM employees e WHERE e.id = NEW.master_id
        ) THEN RAISE(ABORT, 'Процент вознаграждения должен соответствовать проценту мастера на момент записи')
    END;

    SELECT CASE
        WHEN NOT EXISTS (SELECT 1 FROM bays b WHERE b.id = NEW.bay_id AND b.is_active = 1)
        THEN RAISE(ABORT, 'Выбранный бокс неактивен')
    END;

    SELECT CASE
        WHEN EXISTS (
            SELECT 1 FROM appointments a
            WHERE a.status IN ('planned', 'completed')
              AND NEW.status IN ('planned', 'completed')
              AND (a.bay_id = NEW.bay_id OR a.master_id = NEW.master_id)
              AND julianday(NEW.start_at) < julianday(a.end_at)
              AND julianday(a.start_at) < julianday(NEW.end_at)
        ) THEN RAISE(ABORT, 'Бокс или мастер уже занят в выбранное время')
    END;
END;

CREATE TRIGGER trg_appointments_validate_update
BEFORE UPDATE OF car_category_id, service_id, master_id, bay_id, start_at, end_at, status, commission_percent_at_work
ON appointments
BEGIN
    SELECT CASE
        WHEN NOT EXISTS (
            SELECT 1 FROM employees e
            WHERE e.id = NEW.master_id
              AND e.position = 'master'
              AND (e.fired_at IS NULL OR NEW.master_id = OLD.master_id)
        ) THEN RAISE(ABORT, 'Нельзя назначить нового мастера, который не работает в автомойке')
    END;

    SELECT CASE
        WHEN NOT EXISTS (
            SELECT 1
            FROM services s
            WHERE s.id = NEW.service_id
              AND s.category_id = NEW.car_category_id
              AND ROUND((julianday(NEW.end_at) - julianday(NEW.start_at)) * 1440) = s.duration_minutes
        ) THEN RAISE(ABORT, 'Длительность записи должна совпадать с длительностью услуги')
    END;

    SELECT CASE
        WHEN NOT EXISTS (SELECT 1 FROM bays b WHERE b.id = NEW.bay_id AND b.is_active = 1)
        THEN RAISE(ABORT, 'Выбранный бокс неактивен')
    END;

    SELECT CASE
        WHEN EXISTS (
            SELECT 1 FROM appointments a
            WHERE a.id <> NEW.id
              AND a.status IN ('planned', 'completed')
              AND NEW.status IN ('planned', 'completed')
              AND (a.bay_id = NEW.bay_id OR a.master_id = NEW.master_id)
              AND julianday(NEW.start_at) < julianday(a.end_at)
              AND julianday(a.start_at) < julianday(NEW.end_at)
        ) THEN RAISE(ABORT, 'Бокс или мастер уже занят в выбранное время')
    END;
END;

-- Индексы для основных сценариев поиска и отчётности.
CREATE INDEX idx_employees_full_name ON employees(full_name);
CREATE INDEX idx_employees_status ON employees(fired_at, position);
CREATE INDEX idx_services_category ON services(category_id, name);
CREATE INDEX idx_appointments_start ON appointments(start_at, end_at);
CREATE INDEX idx_appointments_master_period ON appointments(master_id, status, completed_at);
CREATE INDEX idx_appointments_bay_period ON appointments(bay_id, status, start_at, end_at);
CREATE INDEX idx_appointments_service ON appointments(service_id, status);

-- Представление выполненных работ для отчётов.
CREATE VIEW v_completed_works AS
SELECT
    a.id AS appointment_id,
    a.completed_at,
    e.id AS master_id,
    e.full_name AS master_name,
    b.name AS bay_name,
    cc.name AS car_category,
    s.name AS service_name,
    a.price_at_booking AS revenue,
    a.commission_percent_at_work AS commission_percent,
    ROUND(a.price_at_booking * a.commission_percent_at_work / 100.0, 2) AS master_salary
FROM appointments a
JOIN employees e ON e.id = a.master_id
JOIN bays b ON b.id = a.bay_id
JOIN car_categories cc ON cc.id = a.car_category_id
JOIN services s ON s.id = a.service_id
WHERE a.status = 'completed';

-- Тестовые данные.
INSERT INTO employees (id, full_name, phone, position, commission_percent, hired_at, fired_at) VALUES
    (1, 'Иванов Алексей Сергеевич', '+7-900-100-00-01', 'master', 30, '2024-02-01 09:00:00', NULL),
    (2, 'Петров Дмитрий Андреевич', '+7-900-100-00-02', 'master', 35, '2024-03-15 09:00:00', NULL),
    (3, 'Сидоров Максим Олегович', '+7-900-100-00-03', 'master', 40, '2024-05-10 09:00:00', NULL),
    (4, 'Кузнецова Анна Игоревна', '+7-900-100-00-04', 'administrator', 0, '2024-01-10 09:00:00', NULL),
    (5, 'Орлов Павел Викторович', '+7-900-100-00-05', 'master', 32, '2023-08-01 09:00:00', NULL);

INSERT INTO car_categories (id, name, description) VALUES
    (1, 'Седан', 'Легковые автомобили с кузовом седан'),
    (2, 'Внедорожник', 'Кроссоверы и внедорожники'),
    (3, 'Минивэн', 'Минивэны и крупные семейные автомобили'),
    (4, 'Мотоцикл', 'Мотоциклы и скутеры');

INSERT INTO services (id, category_id, name, duration_minutes, price) VALUES
    (1, 1, 'Экспресс-мойка кузова', 30, 900.00),
    (2, 1, 'Комплексная мойка', 60, 1800.00),
    (3, 1, 'Химчистка салона', 120, 4500.00),
    (4, 2, 'Экспресс-мойка кузова', 40, 1200.00),
    (5, 2, 'Комплексная мойка', 70, 2300.00),
    (6, 2, 'Химчистка салона', 150, 5500.00),
    (7, 3, 'Экспресс-мойка кузова', 45, 1400.00),
    (8, 3, 'Комплексная мойка', 80, 2600.00),
    (9, 3, 'Химчистка салона', 180, 6500.00),
    (10, 4, 'Мойка мотоцикла', 20, 500.00),
    (11, 4, 'Детальная мойка мотоцикла', 45, 1100.00);

INSERT INTO bays (id, name, description, is_active) VALUES
    (1, 'Бокс 1', 'Основной моечный пост', 1),
    (2, 'Бокс 2', 'Моечный пост', 1),
    (3, 'Бокс 3', 'Пост для крупных автомобилей', 1),
    (4, 'Бокс 4', 'Пост для мотоциклов и легковых автомобилей', 1);

-- Одна запись соответствует одной услуге. Сумма и процент фиксируются
-- в записи, чтобы изменение прайса или процента в будущем не меняло историю.
INSERT INTO appointments (
    id, client_name, client_phone, car_plate, car_category_id, service_id,
    master_id, bay_id, start_at, end_at, status, price_at_booking,
    commission_percent_at_work, completed_at, notes
) VALUES
    (1, 'Александр Смирнов', '+7-901-200-00-01', 'А123АА', 1, 1, 5, 4,
     '2026-10-10 09:00:00', '2026-10-10 09:30:00', 'completed', 900.00, 32,
     '2026-10-10 09:35:00', 'Историческая работа сотрудника, впоследствии уволенного'),
    (2, 'Мария Волкова', '+7-901-200-00-02', 'В234ВВ', 1, 2, 1, 1,
     '2026-12-01 09:00:00', '2026-12-01 10:00:00', 'completed', 1800.00, 30,
     '2026-12-01 10:05:00', NULL),
    (3, 'Игорь Павлов', '+7-901-200-00-03', 'Е345ЕЕ', 2, 5, 2, 2,
     '2026-12-01 09:00:00', '2026-12-01 10:10:00', 'completed', 2300.00, 35,
     '2026-12-01 10:15:00', NULL),
    (4, 'Ольга Миронова', '+7-901-200-00-04', 'К456КК', 3, 8, 3, 3,
     '2026-12-01 10:00:00', '2026-12-01 11:20:00', 'completed', 2600.00, 40,
     '2026-12-01 11:25:00', NULL),
    (5, 'Денис Крылов', '+7-901-200-00-05', 'М567ММ', 4, 10, 1, 4,
     '2026-12-02 09:00:00', '2026-12-02 09:20:00', 'completed', 500.00, 30,
     '2026-12-02 09:25:00', NULL),
    (6, 'Елена Соколова', '+7-901-200-00-06', 'Н678НН', 1, 3, 2, 1,
     '2026-12-02 09:00:00', '2026-12-02 11:00:00', 'completed', 4500.00, 35,
     '2026-12-02 11:10:00', NULL),
    (7, 'Сергей Козлов', '+7-901-200-00-07', 'Р789РР', 2, 4, 3, 3,
     '2026-12-03 10:00:00', '2026-12-03 10:40:00', 'completed', 1200.00, 40,
     '2026-12-03 10:45:00', NULL),
    (8, 'Наталья Фёдорова', '+7-901-200-00-08', 'С890СС', 1, 1, 1, 1,
     '2026-12-05 09:00:00', '2026-12-05 09:30:00', 'planned', 900.00, 30,
     NULL, 'Предварительная запись'),
    (9, 'Роман Беляев', '+7-901-200-00-09', 'Т901ТТ', 2, 6, 2, 2,
     '2026-12-05 09:00:00', '2026-12-05 11:30:00', 'planned', 5500.00, 35,
     NULL, 'Предварительная запись'),
    (10, 'Виктория Лебедева', '+7-901-200-00-10', 'У012УУ', 4, 11, 3, 4,
     '2026-12-05 10:00:00', '2026-12-05 10:45:00', 'planned', 1100.00, 40,
     NULL, 'Предварительная запись');

-- Увольняем сотрудника после добавления его исторической выполненной работы.
-- Запись №1 остаётся в appointments и доступна для отчётов.
UPDATE employees
SET fired_at = '2026-10-15 17:00:00'
WHERE id = 5;

COMMIT;

-- Пример расчёта зарплаты за произвольный период:
-- SELECT master_id, master_name,
--        SUM(revenue) AS total_revenue,
--        SUM(master_salary) AS salary
-- FROM v_completed_works
-- WHERE completed_at >= '2026-12-01 00:00:00'
--   AND completed_at <  '2027-01-01 00:00:00'
-- GROUP BY master_id, master_name;

-- Пример статистики востребованности услуг за период:
-- SELECT service_name, COUNT(*) AS completed_count
-- FROM v_completed_works
-- WHERE completed_at >= '2026-12-01 00:00:00'
--   AND completed_at <  '2027-01-01 00:00:00'
-- GROUP BY service_name
-- ORDER BY completed_count DESC;

-- Пример выручки за период:
-- SELECT SUM(revenue) AS total_revenue
-- FROM v_completed_works
-- WHERE completed_at >= '2026-12-01 00:00:00'
--   AND completed_at <  '2027-01-01 00:00:00';

-- Пример загруженности боксов за период (часы занятости):
-- SELECT b.name AS bay_name,
--        ROUND(SUM((julianday(a.end_at) - julianday(a.start_at)) * 24), 2) AS occupied_hours
-- FROM appointments a
-- JOIN bays b ON b.id = a.bay_id
-- WHERE a.status IN ('planned', 'completed')
--   AND a.start_at < '2027-01-01 00:00:00'
--   AND a.end_at > '2026-12-01 00:00:00'
-- GROUP BY b.id, b.name
-- ORDER BY b.name;
