<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/db_helper.php';
$new_orders_count = db_fetch_value($conn, "SELECT COUNT(*) as count FROM orders WHERE status = ?", 's', 'new') ?? 0;
$free_cars_count = db_fetch_value($conn, "SELECT COUNT(*) as count FROM vehicles WHERE status = ?", 's', 'available') ?? 0;
$free_drivers_count = db_fetch_value($conn, "SELECT COUNT(*) as count FROM drivers WHERE status = ?", 's', 'available') ?? 0;
$result = db_query_prepared($conn, "SELECT COUNT(*) as count FROM drivers");
$total_drivers = ($result && $row = $result->fetch_assoc()) ? $row['count'] : 0;
$active_trips_count = db_fetch_value($conn, "SELECT COUNT(*) as count FROM trips WHERE trip_status IN (?, ?)", 'ss', 'planned', 'departed') ?? 0;
$total_distance = db_fetch_value($conn, "SELECT SUM(distance_km) as total_km FROM trips WHERE trip_status = ?", 's', 'arrived') ?? 0;
$archive_distance = 0;
$result = @db_query_prepared($conn, "SELECT SUM(distance_km) as total_km FROM triparchive");
if ($result && $row = $result->fetch_assoc()) {
    $archive_distance = $row['total_km'] ?? 0;
}
$total_distance += $archive_distance;
$total_fuel = db_fetch_value($conn, "SELECT SUM(fuel_spent_liters) as total_fuel FROM trips WHERE trip_status = ?", 's', 'arrived') ?? 0;
$archive_fuel = 0;
$result = @db_query_prepared($conn, "SELECT SUM(fuel_spent_liters) as total_fuel FROM triparchive");
if ($result && $row = $result->fetch_assoc()) {
    $archive_fuel = $row['total_fuel'] ?? 0;
}
$total_fuel += $archive_fuel;
$conn->close();
?>
<div class="container-fluid">
    <h2 class="mb-3">Панель KPI - Ключові показники ефективності</h2>
    <div class="row g-3">
        <div class="col-md-4 col-lg-3">
            <div class="card border-top border-top-4 border-warning">
                <div class="card-body text-center">
                    <h6 class="card-subtitle mb-2 text-muted text-uppercase small">Нові замовлення</h6>
                    <h1 class="display-4 mb-0"><?php echo $new_orders_count; ?></h1>
                    <p class="text-muted mb-0 small">очікують авто</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-lg-3">
            <div class="card border-top border-top-4 border-success">
                <div class="card-body text-center">
                    <h6 class="card-subtitle mb-2 text-muted text-uppercase small">Вільний транспорт</h6>
                    <h1 class="display-4 mb-0"><?php echo $free_cars_count; ?></h1>
                    <p class="text-muted mb-0 small">готових до виїзду</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-lg-3">
            <div class="card border-top border-top-4 border-info">
                <div class="card-body text-center">
                    <h6 class="card-subtitle mb-2 text-muted text-uppercase small">Вільні водії</h6>
                    <h1 class="display-4 mb-0"><?php echo $free_drivers_count; ?></h1>
                    <p class="text-muted mb-0 small">з <?php echo $total_drivers; ?> загалом</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-lg-3">
            <div class="card border-top border-top-4 border-warning">
                <div class="card-body text-center">
                    <h6 class="card-subtitle mb-2 text-muted text-uppercase small">Активні рейси</h6>
                    <h1 class="display-4 mb-0"><?php echo $active_trips_count; ?></h1>
                    <p class="text-muted mb-0 small">в дорозі / заплановано</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-lg-3">
            <div class="card">
                <div class="card-body text-center">
                    <h6 class="card-subtitle mb-2 text-muted text-uppercase small">Загальний пробіг</h6>
                    <h1 class="display-4 mb-0"><?php echo number_format($total_distance, 0, '.', ' '); ?></h1>
                    <p class="text-muted mb-0 small">кілометрів (всього)</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-lg-3">
            <div class="card border-top border-top-4 border-danger">
                <div class="card-body text-center">
                    <h6 class="card-subtitle mb-2 text-muted text-uppercase small">Витрата пального</h6>
                    <h1 class="display-4 mb-0"><?php echo number_format($total_fuel, 1, '.', ' '); ?></h1>
                    <p class="text-muted mb-0 small">літрів спалено</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-lg-3">
            <div class="card border-top border-top-4 border-dark">
                <div class="card-body text-center">
                    <h6 class="card-subtitle mb-2 text-muted text-uppercase small">POWER BI</h6>
                    <h1 class="display-4 mb-0"><a href="https://app.powerbi.com/groups/me/reports/476821c3-9064-4cc1-a3b9-8a080163edf8/f2d554e2bb53e4876626?experience=power-bi" target="_blank">ATP </a></h1>
                    <p class="text-muted mb-0 small">дивіться наші дані в Power BI</p>
                </div>
            </div>
        </div>
    </div>
</div>
