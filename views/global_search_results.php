<?php
include_once __DIR__ . '/../includes/global_search_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';

$is_driver = function_exists('is_driver') && is_driver();
$search_term = isset($_GET['q']) ? sanitize_search_term($_GET['q']) : '';

if ($search_term === '') {
    echo '<div class="alert alert-info">Введіть запит для пошуку</div>';
    return;
}

$results = perform_global_search($conn, $search_term, $is_driver);
$total_count = get_global_search_count($results);
?>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="mb-3">Результати пошуку: "<strong><?php echo htmlspecialchars($search_term); ?></strong>"</h2>
        <p class="text-muted mb-0">Знайдено записів: <strong><?php echo $total_count; ?></strong></p>
    </div>
</div>

<?php if ($total_count === 0): ?>
    <div class="alert alert-warning">
        <strong>Нічого не знайдено.</strong> Спробуйте інший запит або перевірте правильність написання.
    </div>
<?php else: ?>
    
    <?php if (!empty($results['clients'])): ?>
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Клієнти (<?php echo count($results['clients']); ?>)</h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php foreach ($results['clients'] as $client): ?>
                        <a href="/atp_db_1/index.php?page=clients&action=edit&id=<?php echo $client['client_id']; ?>" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Клієнт #<?php echo htmlspecialchars($client['client_id']); ?></h6>
                            </div>
                            <p class="mb-1">
                                <?php if (!empty($client['company_name'])): ?>
                                    <strong><?php echo htmlspecialchars($client['company_name']); ?></strong>
                                <?php endif; ?>
                                <?php if (!empty($client['contact_person'])): ?>
                                    <?php if (!empty($client['company_name'])): ?> - <?php endif; ?>
                                    <?php echo htmlspecialchars($client['contact_person']); ?>
                                <?php endif; ?>
                            </p>
                            <small class="text-muted">
                                <?php if (!empty($client['client_phone'])): ?>
                                    <?php echo htmlspecialchars($client['client_phone']); ?>
                                <?php endif; ?>
                                <?php if (!empty($client['client_email'])): ?>
                                    <?php if (!empty($client['client_phone'])): ?> | <?php endif; ?>
                                    <?php echo htmlspecialchars($client['client_email']); ?>
                                <?php endif; ?>
                            </small>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($results['orders'])): ?>
        <div class="card mb-3">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">Замовлення (<?php echo count($results['orders']); ?>)</h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php foreach ($results['orders'] as $order): ?>
                        <a href="/atp_db_1/index.php?page=orders&action=edit&id=<?php echo $order['order_id']; ?>" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Замовлення #<?php echo htmlspecialchars($order['order_id']); ?></h6>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($order['status']); ?></span>
                            </div>
                            <p class="mb-1"><strong><?php echo htmlspecialchars($order['cargo_description']); ?></strong></p>
                            <small class="text-muted">
                                Клієнт: <?php echo htmlspecialchars($order['company_name'] ?? $order['contact_person'] ?? 'Невідомо'); ?> | 
                                Маршрут: <?php echo htmlspecialchars($order['origin_address']); ?> → <?php echo htmlspecialchars($order['destination_address']); ?>
                            </small>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($results['trips'])): ?>
        <div class="card mb-3">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Рейси (<?php echo count($results['trips']); ?>)</h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php foreach ($results['trips'] as $trip): ?>
                        <a href="/atp_db_1/index.php?page=trips" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Рейс #<?php echo htmlspecialchars($trip['trip_id']); ?></h6>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($trip['trip_status']); ?></span>
                            </div>
                            <p class="mb-1">
                                <?php if (!empty($trip['cargo_description'])): ?>
                                    <strong><?php echo htmlspecialchars($trip['cargo_description']); ?></strong>
                                <?php else: ?>
                                    Замовлення #<?php echo htmlspecialchars($trip['order_id'] ?? '?'); ?>
                                <?php endif; ?>
                            </p>
                            <small class="text-muted">
                                Водій: <?php echo htmlspecialchars($trip['driver_name'] ?? 'Невідомо'); ?> | 
                                Авто: <?php echo htmlspecialchars($trip['license_plate'] ?? '?'); ?> 
                                <?php if (!empty($trip['model'])): ?>
                                    (<?php echo htmlspecialchars($trip['model']); ?>)
                                <?php endif; ?>
                            </small>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($results['drivers'])): ?>
        <div class="card mb-3">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0">Водії (<?php echo count($results['drivers']); ?>)</h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php foreach ($results['drivers'] as $driver): ?>
                        <a href="/atp_db_1/index.php?page=drivers&action=edit&id=<?php echo $driver['driver_id']; ?>" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Водій #<?php echo htmlspecialchars($driver['driver_id']); ?></h6>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($driver['status']); ?></span>
                            </div>
                            <p class="mb-1"><strong><?php echo htmlspecialchars($driver['full_name']); ?></strong></p>
                            <small class="text-muted">
                                <?php echo htmlspecialchars($driver['phone_number'] ?? 'Не вказано'); ?> | 
                                Категорія: <?php echo htmlspecialchars($driver['license_category'] ?? 'Не вказано'); ?>
                            </small>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($results['vehicles'])): ?>
        <div class="card mb-3">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0">Автопарк (<?php echo count($results['vehicles']); ?>)</h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php foreach ($results['vehicles'] as $vehicle): ?>
                        <a href="/atp_db_1/index.php?page=vehicles&action=edit&id=<?php echo $vehicle['vehicle_id']; ?>" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Авто #<?php echo htmlspecialchars($vehicle['vehicle_id']); ?></h6>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($vehicle['status']); ?></span>
                            </div>
                            <p class="mb-1">
                                <strong><?php echo htmlspecialchars($vehicle['license_plate']); ?></strong> - 
                                <?php echo htmlspecialchars($vehicle['model']); ?>
                            </p>
                            <small class="text-muted">
                                Вантажопідйомність: <?php echo number_format($vehicle['load_capacity_kg'], 0, '.', ' '); ?> кг | 
                                Пробіг: <?php echo number_format($vehicle['mileage'], 0, '.', ' '); ?> км
                            </small>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
<?php endif; ?>

<?php

if (isset($conn)) {
    
}
?>

