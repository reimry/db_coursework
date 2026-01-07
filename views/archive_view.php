<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/search_helper.php';

if (!function_exists('is_admin')) {
    include_once __DIR__ . '/../auth_check.php';
}

$search = isset($_GET['q']) ? sanitize_search_term($_GET['q']) : '';
$sort = $_GET['sort'] ?? 'arr';
$dir = $_GET['dir'] ?? 'desc';
$allowed_sorts = ['id', 'order', 'driver', 'vehicle', 'status', 'dep', 'arr', 'distance', 'fuel'];
$allowed_dir = ['asc', 'desc'];
if (!in_array($sort, $allowed_sorts, true)) {
    $sort = 'arr';
}
if (!in_array($dir, $allowed_dir, true)) {
    $dir = 'desc';
}

$sql = "SELECT 
            t.trip_id,
            t.trip_status,
            t.departure_datetime,
            t.arrival_datetime,
            t.distance_km,
            t.fuel_spent_liters,
            o.order_id,
            o.cargo_description,
            d.full_name AS driver_name,
            v.license_plate,
            v.model
        FROM trips t
        LEFT JOIN orders o ON t.order_id = o.order_id
        LEFT JOIN drivers d ON t.driver_id = d.driver_id
        LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
        WHERE t.is_archived = TRUE";

$types = '';
$params = [];

if ($search !== '') {
    $search_clause = build_search_clause($search, [
        't.trip_id',
        'o.order_id',
        'o.cargo_description',
        'd.full_name',
        'v.license_plate',
        'v.model',
        't.trip_status'
    ]);
    $sql .= $search_clause['clause'];
    $types .= $search_clause['types'];
    $params = array_merge($params, $search_clause['params']);
}

$order_by = match($sort) {
    'id' => " ORDER BY t.trip_id $dir",
    'order' => " ORDER BY o.order_id $dir, t.trip_id DESC",
    'driver' => " ORDER BY d.full_name $dir, t.trip_id DESC",
    'vehicle' => " ORDER BY v.license_plate $dir, t.trip_id DESC",
    'status' => " ORDER BY t.trip_status $dir, t.trip_id DESC",
    'dep' => " ORDER BY t.departure_datetime $dir, t.trip_id DESC",
    'arr' => " ORDER BY t.arrival_datetime $dir, t.trip_id DESC",
    'distance' => " ORDER BY t.distance_km $dir, t.trip_id DESC",
    'fuel' => " ORDER BY t.fuel_spent_liters $dir, t.trip_id DESC",
    default => " ORDER BY t.arrival_datetime $dir, t.trip_id DESC",
};

$result = !empty($params)
    ? db_query_prepared($conn, $sql . $order_by, $types, ...$params)
    : db_query_prepared($conn, $sql . $order_by);
?>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h2 class="mb-1">Архів завершених рейсів</h2>
                <p class="text-muted small mb-0">Історія всіх завершених та архівованих рейсів</p>
            </div>
            <form method="GET" action="/atp_db_1/index.php" class="d-flex align-items-center gap-2">
                <input type="hidden" name="page" value="archive">
                <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                <input type="hidden" name="dir" value="<?php echo htmlspecialchars($dir); ?>">
                <input type="text" name="q" class="form-control form-control-sm" style="width: 200px;" placeholder="Пошук архіву..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-outline-primary btn-sm">Пошук</button>
                <?php if($search): ?>
                    <a href="/atp_db_1/index.php?page=archive&sort=<?php echo htmlspecialchars($sort); ?>&dir=<?php echo htmlspecialchars($dir); ?>" class="btn btn-outline-secondary btn-sm">Скинути</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
 </div>

<?php if ($result && $result->num_rows > 0): ?>
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead class="table-dark">
                <tr>
                <th class="count-col" style="width: 40px;"></th>
                <?php
                    function sort_link_archive($label, $field, $currentSort, $currentDir, $search) {
                        $nextDir = ($currentSort === $field && $currentDir === 'asc') ? 'desc' : 'asc';
                        $url = "/atp_db_1/index.php?page=archive&sort={$field}&dir={$nextDir}" . ($search ? "&q=" . urlencode($search) : '');
                        $arrow = '';
                        if ($currentSort === $field) {
                            $arrow = $currentDir === 'asc' ? ' ↑' : ' ↓';
                        }
                        return "<a href=\"{$url}\" class=\"text-white text-decoration-none\">{$label}{$arrow}</a>";
                    }
                ?>
                <th class="id-col" style="width: 60px;"><?php echo sort_link_archive('ID', 'id', $sort, $dir, $search); ?></th>
                <th><?php echo sort_link_archive('Замовлення', 'order', $sort, $dir, $search); ?></th>
                <th><?php echo sort_link_archive('Водій', 'driver', $sort, $dir, $search); ?></th>
                <th><?php echo sort_link_archive('Авто', 'vehicle', $sort, $dir, $search); ?></th>
                <th><?php echo sort_link_archive('Виїзд', 'dep', $sort, $dir, $search); ?></th>
                <th><?php echo sort_link_archive('Прибуття', 'arr', $sort, $dir, $search); ?></th>
                <th><?php echo sort_link_archive('Відстань', 'distance', $sort, $dir, $search); ?></th>
                <th><?php echo sort_link_archive('Пальне', 'fuel', $sort, $dir, $search); ?></th>
                <th>Дії</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = 1;
                while($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td class='count-col'>" . $i++ . "</td>";
                    echo "<td class='id-col'>" . $row["trip_id"] . "</td>";
                    echo "<td><strong>№" . ($row["order_id"] ?? '?') . "</strong><br><small>" . htmlspecialchars($row["cargo_description"] ?? '') . "</small></td>";
                    echo "<td>" . htmlspecialchars($row["driver_name"] ?? 'Невідомий водій') . "</td>";
                    echo "<td>" . htmlspecialchars($row["license_plate"] ?? '') . " <br><small style='color:#888'>" . htmlspecialchars($row["model"] ?? '') . "</small></td>";
                    
                    $dep = $row["departure_datetime"] ? date("d.m.Y H:i", strtotime($row["departure_datetime"])) : '-';
                    $arr = $row["arrival_datetime"] ? date("d.m.Y H:i", strtotime($row["arrival_datetime"])) : '-';
                    echo "<td>$dep</td>";
                    echo "<td>$arr</td>";
                    
                    echo "<td>" . ($row["distance_km"] ? number_format($row["distance_km"], 0, '.', ' ') . " км" : '-') . "</td>";
                    echo "<td>" . ($row["fuel_spent_liters"] ? number_format($row["fuel_spent_liters"], 1, '.', ' ') . " л" : '-') . "</td>";
                    
                    echo "<td>";
                    echo "<div class='d-flex gap-1'>";
                    if (function_exists('is_admin') && is_admin()) {
                        echo "<a href='/atp_db_1/index.php?page=archive&action=print&id=" . $row["trip_id"] . "' target='_blank' class='btn btn-sm btn-outline-info'>Друк</a> ";
                    }
                    echo "<a href='/atp_db_1/index.php?page=archive&action=unarchive&id=" . $row["trip_id"] . "' onclick='return confirm(\"Відновити рейс з архіву?\");' class='btn btn-sm btn-primary'>Відновити</a>";
                    echo "<a href='/atp_db_1/index.php?page=archive&action=delete&id=" . $row["trip_id"] . "' onclick='return confirm(\"УВАГА! Це назавжди видалить рейс з архіву.\\n\\nЦю дію неможливо скасувати.\\n\\nВи впевнені?\");' class='btn btn-sm btn-outline-danger'>Видалити</a>";
                    echo "</div>";
                    echo "</td>";
                    
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
    
    <div class="card mt-3">
        <div class="card-body text-center">
            <strong>Всього архівних записів:</strong> <?php echo $result->num_rows; ?>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <h3>Архів порожній</h3>
            <p class="text-muted">Тут з'являться завершені рейси після їх архівації.</p>
            <p class="text-muted small">
                Після завершення рейсу ви можете перемістити його в архів за допомогою кнопки "В архів".
            </p>
        </div>
    </div>
<?php endif; ?>
<?php $conn->close(); ?>