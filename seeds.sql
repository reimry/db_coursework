SET NAMES utf8mb4;

INSERT INTO `clients` (`client_id`, `company_name`, `contact_person`, `client_phone`, `client_email`) VALUES
(10, 'Старий Млин (Крафт)', 'Тарас Борошно', '+380671002030', 'bakery@mlyn.ua'),
(11, 'Видавництво "А-БА-БА"', 'Іван Малкович', '+380501112233', 'books@ababahalamaha.ua'),
(12, 'CyberSich Systems', 'Максим Козак', '+380934445566', 'hq@cybersich.io'),
(13, 'Медова Хата', 'Ольга Вулик', '+380667778899', 'honey@pchelka.com.ua'),
(14, 'Вінтажний Львів', 'Марк Антиквар', '+380970009988', 'retro@lviv.ua'),
(15, 'Закарпатська Лоза', 'Йосип Винодел', '+380503004050', 'winery@loza.uz.ua'),
(16, 'Космічні Технології', 'Олена Орбіта', '+380635550011', 'launch@space-tech.dp.ua');

INSERT INTO `drivers` (`driver_id`, `full_name`, `phone_number`, `license_category`, `employment_date`, `status`) VALUES
(10, 'Вертинос Орій', '+380671234567', 'CE', '2023-01-15', 'available'),
(11, 'Міхаель Шумахер', '+380639876543', 'C1E', '2024-05-20', 'available'),
(12, 'Гуртовий Відан', '+380505554433', 'CE', '2023-11-10', 'available'),
(13, 'Шумило Зореслав', '+380993332211', 'C', '2024-02-01', 'available'),
(14, 'Дзюбан Орест', '+380678887766', 'CE', '2022-12-12', 'available'),
(15, 'Бахматюк Мстислав', '+380507770088', 'CE', '2024-08-15', 'available'),
(16, 'Штокало Любомир', '+380634445566', 'CE', '2023-03-30', 'available');

INSERT INTO `vehicles` (`vehicle_id`, `license_plate`, `model`, `load_capacity_kg`, `mileage`, `status`) VALUES
(10, 'KA1234OI', 'Scania "Odin" R500', 25000, 45000, 'available'),
(11, 'BC7777CB', 'MAN "Steppe Wolf"', 22000, 156000, 'available'),
(12, 'AA0001XX', 'Volvo FH "Iceberg"', 26000, 12000, 'available'),
(13, 'BH5505HT', 'Mercedes Actros "Silver"', 24000, 89500, 'available'),
(14, 'AE9911AM', 'DAF XF "Orange Giant"', 21000, 210000, 'available'),
(15, 'AO4433BB', 'Iveco Stralis "Wine-Trans"', 18000, 67000, 'available'),
(16, 'AX2020EE', 'Renault T High "Cosmos"', 23000, 34000, 'available');

INSERT INTO `users` (`user_id`, `username`, `password_hash`, `role`, `driver_id`, `created_at`) VALUES
(1, 'admin', '$2y$10$iIL/TrwH2CkSUJ9muuwhAenv6XFsMcdJuEIr9V.1jTX9VCYWlQqzS', 'admin', NULL, '2025-12-18 10:48:41'),
(2, 'dispatcher', '$2y$10$FWRXJ/NthHB.Ptm1.ZNk2OiNaTqGnyfMTbQ0YQBJhFeJupDIw5yMi', 'admin', NULL, '2025-12-18 10:48:42'),
(3, 'manager', '$2y$10$rIsDO66WyaNGZRstAUljD.zgXxkwQRmDGKBWjFSj7Rb9fFh7rCahS', 'admin', NULL, '2025-12-18 10:48:42'),
(5, 'driver2', '$2y$10$l2JAQNYqgz2qgQsMQpguJ.RaZPbUK8ehjr1tOPCeCSUqYfSTIbDfa', 'driver', 12, '2025-12-18 10:48:42'),
(6, 'driver3', '$2y$10$zpo8T4TuxChB4tZS6KDHt.JREcgtVU6wZve1.TcLOfrcpA3BJgM9e', 'driver', 13, '2025-12-18 10:48:43'),
(7, 'driver4', '$2y$10$hPIW/qhP.0klXTXf5KmEEe5g2DPq0W5M05.KXI59vki934bP2OlHu', 'driver', 14, '2025-12-18 10:48:43'),
(8, 'auditor', '$2y$10$QFp9TEDM4C6rkvi8wq1i5OpxzcPY43JI/QauV.qclJqXV6y3IipRq', 'admin', NULL, '2025-12-18 10:48:43');

INSERT INTO `orders` (`order_id`, `client_id`, `cargo_description`, `cargo_weight_kg`, `origin_address`, `destination_address`, `order_date`, `status`) VALUES
(10, 11, 'Тираж книги "Тіні забутих предків"', 4500, 'Київ, вул. Сковороди 2', 'Львів, пл. Ринок 1', '2025-12-19', 'new'),
(11, 12, 'Кріогенні сервери для дата-центру', 8000, 'Дніпро, КБ Південне', 'Київ, UNIT.City', '2025-12-19', 'new'),
(12, 13, 'Партія липового меду в бочках', 12000, 'Полтава, пасіка #5', 'Одеса, Порт', '2025-12-20', 'new'),
(13, 15, 'Елітні саджанці винограду', 3000, 'Ужгород', 'Миколаїв, Шабо', '2025-12-21', 'new'),
(14, 10, 'Обладнання для млинів', 15000, 'Тернопіль', 'Вінниця', '2025-12-22', 'new'),
(15, 16, 'Деталі для мікросупутників', 1200, 'Дніпро', 'Польща, Варшава', '2025-12-23', 'new'),
(16, 14, 'Антикварні меблі XIX століття', 5500, 'Львів', 'Київ, Андріївський узвіз', '2025-12-24', 'new');

INSERT INTO `trips` (`trip_id`, `order_id`, `vehicle_id`, `driver_id`, `departure_datetime`, `arrival_datetime`, `distance_km`, `fuel_spent_liters`, `trip_status`, `is_archived`) VALUES
(10, 10, 12, 12, '2025-12-25 06:00:00', '2025-12-25 14:00:00', 540, 160.0, 'departed', 0),
(11, 11, 16, 16, '2025-12-26 08:30:00', '2025-12-26 15:45:00', 480, 145.5, 'departed', 0),
(12, 12, 11, 10, '2025-12-27 05:00:00', '2025-12-27 18:00:00', 650, 190.2, 'planned', 0),
(13, 13, 15, 15, '2025-12-28 07:00:00', '2025-12-28 20:00:00', 820, 210.0, 'planned', 0),
(14, 14, 10, 14, '2025-12-29 04:00:00', '2025-12-29 12:00:00', 360, 110.0, 'planned', 0),
(15, 15, 16, 11, '2025-12-30 09:00:00', '2025-12-31 15:00:00', 950, 280.5, 'planned', 0),
(16, 16, 13, 13, '2025-12-31 06:00:00', '2025-12-31 16:00:00', 540, 155.0, 'planned', 0);

INSERT INTO `login_attempts` (`attempt_id`, `username`, `ip_address`, `attempt_time`, `success`) VALUES
(1, 'admin', '127.0.0.1', '2025-12-18 16:56:20', 1),
(2, 'admin', '127.0.0.1', '2025-12-18 17:19:24', 1),
(3, 'driver4', '127.0.0.1', '2025-12-18 17:34:24', 1),
(4, 'driver4', '127.0.0.1', '2025-12-18 17:35:23', 0),
(5, 'driver4', '127.0.0.1', '2025-12-18 17:35:29', 0);