<?php

include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';

if (!is_admin()) {
    $redirect_page = $_GET['page'] ?? 'trips';
    redirect_with_error('/atp_db_1/index.php?page=' . $redirect_page, 'Доступ заборонено. Тільки адміністратор може друкувати рейси.');
}

$trip_id = isset($id) && $id ? sanitize_int($id) : (isset($_GET['id']) ? sanitize_int($_GET['id']) : 0);
$source_page = $_GET['page'] ?? 'trips';

if (!$trip_id) {
    redirect_with_error('/atp_db_1/index.php?page=' . $source_page, 'ID рейсу не вказано.');
}

$sql = "SELECT 
            t.trip_id,
            t.trip_status,
            t.departure_datetime,
            t.arrival_datetime,
            t.distance_km,
            t.fuel_spent_liters,
            t.is_archived,
            o.order_id,
            o.cargo_description,
            o.cargo_weight_kg,
            o.origin_address,
            o.destination_address,
            o.status AS order_status,
            o.client_id,
            c.company_name,
            c.contact_person,
            c.client_phone,
            c.client_email,
            d.driver_id,
            d.full_name AS driver_name,
            d.phone_number AS driver_phone,
            d.license_category AS license_number,
            v.vehicle_id,
            v.license_plate,
            v.model AS vehicle_model,
            v.load_capacity_kg,
            v.mileage AS vehicle_mileage
        FROM trips t
        LEFT JOIN orders o ON t.order_id = o.order_id
        LEFT JOIN clients c ON o.client_id = c.client_id
        LEFT JOIN drivers d ON t.driver_id = d.driver_id
        LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
        WHERE t.trip_id = ?";

$trip = db_fetch_one($conn, $sql, 'i', $trip_id);

if (!$trip) {
    error_log("Print Trip Error: Trip ID = $trip_id, Source page = $source_page");
    error_log("Print Trip Error: GET params = " . print_r($_GET, true));
    error_log("Print Trip Error: Router \$id = " . (isset($id) ? $id : 'not set'));
    
    $simple_check = db_fetch_one($conn, "SELECT trip_id, trip_status, is_archived FROM trips WHERE trip_id = ?", 'i', $trip_id);
    if ($simple_check) {
        error_log("Print Trip: Simple check found trip: " . print_r($simple_check, true));
        redirect_with_error('/atp_db_1/index.php?page=' . $source_page, 'Рейс знайдено, але дані не завантажились. Спробуйте ще раз.');
    } else {
        redirect_with_error('/atp_db_1/index.php?page=' . $source_page, 'Рейс не знайдено в базі даних. (ID: ' . htmlspecialchars($trip_id) . ')');
    }
}

$is_printable = ($trip['trip_status'] === 'arrived') || ($trip['is_archived'] == 1 || $trip['is_archived'] === true);

if (!$is_printable) {
    redirect_with_error('/atp_db_1/index.php?page=' . $source_page, 'Можна друкувати тільки завершені або архівні рейси.');
}

$duration = null;
if ($trip['departure_datetime'] && $trip['arrival_datetime']) {
    $dep_ts = strtotime($trip['departure_datetime']);
    $arr_ts = strtotime($trip['arrival_datetime']);
    if ($dep_ts && $arr_ts && $arr_ts > $dep_ts) {
        $seconds = $arr_ts - $dep_ts;
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $duration = sprintf("%d год. %d хв.", $hours, $minutes);
    }
}

$departure_date = $trip['departure_datetime'] ? date('d.m.Y H:i', strtotime($trip['departure_datetime'])) : '-';
$arrival_date = $trip['arrival_datetime'] ? date('d.m.Y H:i', strtotime($trip['arrival_datetime'])) : '-';

$client_display = !empty($trip['company_name']) ? $trip['company_name'] : $trip['contact_person'];

$status_text = match($trip['trip_status']) {
    'arrived' => 'Завершено',
    'departed' => 'В дорозі',
    'planned' => 'Заплановано',
    default => $trip['trip_status']
};

$conn->close();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Звіт про рейс №<?php echo htmlspecialchars($trip['trip_id']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            color: #333;
            background: #f5f5f5;
            padding: 20px;
        }
        
        .print-container {
            max-width: 210mm;
            margin: 0 auto;
            background: white;
            padding: 20mm;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .print-header {
            text-align: center;
            border-bottom: 3px solid #333;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        .print-header h1 {
            font-size: 24px;
            color: #333;
            margin-bottom: 5px;
        }
        
        .print-header .subtitle {
            font-size: 14px;
            color: #666;
        }
        
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        
        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #333;
            border-bottom: 2px solid #ddd;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 10px;
        }
        
        .info-item {
            margin-bottom: 8px;
        }
        
        .info-label {
            font-weight: bold;
            color: #555;
            display: inline-block;
            min-width: 120px;
        }
        
        .info-value {
            color: #333;
        }
        
        .route-box {
            background: #f9f9f9;
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
        }
        
        .route-arrow {
            text-align: center;
            font-size: 20px;
            color: #666;
            margin: 5px 0;
        }
        
        .signature-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px dashed #ccc;
        }
        
        .signature-box {
            display: inline-block;
            width: 30%;
            margin-right: 3%;
            vertical-align: top;
            text-align: center;
            padding: 10px;
            border: 1px solid #ddd;
            min-height: 80px;
        }
        
        .signature-box:last-child {
            margin-right: 0;
        }
        
        .signature-label {
            font-weight: bold;
            margin-bottom: 40px;
        }
        
        .no-print {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 0 5px;
            cursor: pointer;
            border: none;
            font-size: 14px;
        }
        
        .btn:hover {
            background: #0056b3;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #545b62;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .print-container {
                box-shadow: none;
                padding: 15mm;
            }
            
            .no-print {
                display: none;
            }
            
            .section {
                page-break-inside: avoid;
            }
            
            .print-header {
                page-break-after: avoid;
            }
        }
        
        @page {
            size: A4;
            margin: 15mm;
        }
    </style>
</head>
<body>
    <div class="print-container">
        <div class="no-print">
            <button onclick="window.print()" class="btn">Друкувати</button>
            <a href="/atp_db_1/index.php?page=<?php echo htmlspecialchars($source_page); ?>" class="btn btn-secondary">← Назад</a>
        </div>
        
        <div class="print-header">
            <h1>ЗВІТ ПРО РЕЙС</h1>
            <div class="subtitle">Рейс №<?php echo htmlspecialchars($trip['trip_id']); ?> | <?php echo htmlspecialchars($status_text); ?><?php echo ($trip['is_archived'] ? ' | Архівний' : ''); ?></div>
        </div>
        
        <!-- Order Information -->
        <div class="section">
            <div class="section-title">ІНФОРМАЦІЯ ПРО ЗАМОВЛЕННЯ</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Номер замовлення:</span>
                    <span class="info-value">№<?php echo htmlspecialchars($trip['order_id'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Статус замовлення:</span>
                    <span class="info-value"><?php echo htmlspecialchars($trip['order_status'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Опис вантажу:</span>
                    <span class="info-value"><?php echo htmlspecialchars($trip['cargo_description'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Вага вантажу:</span>
                    <span class="info-value"><?php echo $trip['cargo_weight_kg'] ? number_format($trip['cargo_weight_kg'], 0, '.', ' ') . ' кг' : 'N/A'; ?></span>
                </div>
            </div>
            <div class="route-box">
                <div><strong>Маршрут:</strong></div>
                <div style="margin-top: 10px;">
                    <div><strong>Відправлення:</strong> <?php echo htmlspecialchars($trip['origin_address'] ?? 'N/A'); ?></div>
                    <div class="route-arrow">↓</div>
                    <div><strong>Призначення:</strong> <?php echo htmlspecialchars($trip['destination_address'] ?? 'N/A'); ?></div>
                </div>
            </div>
        </div>
        
        <!-- Client Information -->
        <div class="section">
            <div class="section-title">ІНФОРМАЦІЯ ПРО КЛІЄНТА</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Назва / Контакт:</span>
                    <span class="info-value"><?php echo htmlspecialchars($client_display ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Телефон:</span>
                    <span class="info-value"><?php echo htmlspecialchars($trip['client_phone'] ?? 'N/A'); ?></span>
                </div>
                <?php if (!empty($trip['client_email'])): ?>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?php echo htmlspecialchars($trip['client_email']); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Driver Information -->
        <div class="section">
            <div class="section-title">ІНФОРМАЦІЯ ПРО ВОДІЯ</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">ПІБ:</span>
                    <span class="info-value"><?php echo htmlspecialchars($trip['driver_name'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Телефон:</span>
                    <span class="info-value"><?php echo htmlspecialchars($trip['driver_phone'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Номер посвідчення:</span>
                    <span class="info-value"><?php echo htmlspecialchars($trip['license_number'] ?? 'N/A'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Vehicle Information -->
        <div class="section">
            <div class="section-title">ІНФОРМАЦІЯ ПРО ТРАНСПОРТ</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Держ. номер:</span>
                    <span class="info-value"><strong><?php echo htmlspecialchars($trip['license_plate'] ?? 'N/A'); ?></strong></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Модель:</span>
                    <span class="info-value"><?php echo htmlspecialchars($trip['vehicle_model'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Вантажопідйомність:</span>
                    <span class="info-value"><?php echo $trip['load_capacity_kg'] ? number_format($trip['load_capacity_kg'], 0, '.', ' ') . ' кг' : 'N/A'; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Пробіг:</span>
                    <span class="info-value"><?php echo $trip['vehicle_mileage'] ? number_format($trip['vehicle_mileage'], 0, '.', ' ') . ' км' : 'N/A'; ?></span>
                </div>
            </div>
        </div>
        
        <!-- Trip Execution -->
        <div class="section">
            <div class="section-title">ВИКОНАННЯ РЕЙСУ</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Виїзд (фактичний):</span>
                    <span class="info-value"><?php echo htmlspecialchars($departure_date); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Прибуття:</span>
                    <span class="info-value"><?php echo htmlspecialchars($arrival_date); ?></span>
                </div>
                <?php if ($duration): ?>
                <div class="info-item">
                    <span class="info-label">Тривалість рейсу:</span>
                    <span class="info-value"><strong><?php echo htmlspecialchars($duration); ?></strong></span>
                </div>
                <?php endif; ?>
                <div class="info-item">
                    <span class="info-label">Пройдено відстань:</span>
                    <span class="info-value"><?php echo $trip['distance_km'] ? number_format($trip['distance_km'], 1, '.', ' ') . ' км' : 'N/A'; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Витрачено палива:</span>
                    <span class="info-value"><?php echo $trip['fuel_spent_liters'] ? number_format($trip['fuel_spent_liters'], 2, '.', ' ') . ' л' : 'N/A'; ?></span>
                </div>
                <?php if ($trip['distance_km'] && $trip['fuel_spent_liters'] && $trip['fuel_spent_liters'] > 0): ?>
                <div class="info-item">
                    <span class="info-label">Витрата палива:</span>
                    <span class="info-value"><?php echo number_format(($trip['distance_km'] / $trip['fuel_spent_liters']), 2, '.', ' ') . ' км/л'; ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Signatures -->
        <div class="section signature-section">
            <div class="section-title">ПІДПИСИ</div>
            <div style="margin-top: 15px;">
                <div class="signature-box">
                    <div class="signature-label">Водій</div>
                </div>
                <div class="signature-box">
                    <div class="signature-label">Клієнт</div>
                </div>
                <div class="signature-box">
                    <div class="signature-label">Диспетчер</div>
                </div>
            </div>
        </div>
        
        <div style="margin-top: 30px; text-align: center; font-size: 12px; color: #666;">
            <p>Документ згенеровано: <?php echo date('d.m.Y H:i'); ?></p>
        </div>
    </div>
</body>
</html>

