<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../filter_core.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/search_helper.php';
if (!function_exists('is_admin')) {
    include_once __DIR__ . '/../auth_check.php';
}
$filter = getFilterQuery($conn, 'status', 't.trip_status');
$search = isset($_GET['q']) ? sanitize_search_term($_GET['q']) : '';
$sort = $_GET['sort'] ?? 'id';
$dir = $_GET['dir'] ?? 'desc';
$allowed_sorts = ['id', 'order', 'driver', 'vehicle', 'status', 'dep', 'arr'];
$allowed_dir = ['asc', 'desc'];
if (!in_array($sort, $allowed_sorts, true)) {
    $sort = 'id';
}
if (!in_array($dir, $allowed_dir, true)) {
    $dir = 'desc';
}
$sql = "SELECT 
            t.trip_id, 
            t.trip_status, 
            t.departure_datetime, 
            t.arrival_datetime,
            t.is_archived,
            t.driver_id,
            o.order_id, 
            o.cargo_description, 
            d.full_name AS driver_name, 
            v.license_plate, 
            v.model 
        FROM trips t
        LEFT JOIN orders o ON t.order_id = o.order_id
        LEFT JOIN drivers d ON t.driver_id = d.driver_id
        LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
        WHERE (t.is_archived IS NULL OR t.is_archived = FALSE)";
$params = [];
$types = '';
$session_driver_id = null;
if (function_exists('is_driver') && is_driver()) {
    $session_driver_id = $_SESSION['driver_id'] ?? null;
    if (!$session_driver_id) {
        http_response_code(403);
        echo "Доступ заборонено: не визначено водія для сесії.";
        exit;
    }
    $sql .= " AND t.driver_id = ?";
    $types .= 'i';
    $params[] = (int)$session_driver_id;
}
if ($filter['param'] !== null) {
    $sql .= " AND t.trip_status = ?";
    $types .= 's';
    $params[] = $filter['param'];
}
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
    'order' => " ORDER BY o.order_id $dir, t.trip_id DESC",
    'driver' => " ORDER BY d.full_name $dir, t.trip_id DESC",
    'vehicle' => " ORDER BY v.license_plate $dir, t.trip_id DESC",
    'status' => " ORDER BY t.trip_status $dir, t.trip_id DESC",
    'dep' => " ORDER BY t.departure_datetime $dir, t.trip_id DESC",
    'arr' => " ORDER BY t.arrival_datetime $dir, t.trip_id DESC",
    default => " ORDER BY t.trip_id $dir",
};
$result = db_query_prepared($conn, $sql . $order_by, $types, ...$params);
?>
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <h2 class="mb-0">Журнал рейсів</h2>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <form method="GET" action="/atp_db_1/index.php" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="page" value="trips">
                    <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                    <input type="hidden" name="dir" value="<?php echo htmlspecialchars($dir); ?>">
                    <label class="mb-0"><strong>Фільтр:</strong></label>
                    <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="all" <?php if($filter['value'] == 'all') echo 'selected'; ?>>Всі рейси</option>
                        <option value="planned" <?php if($filter['value'] == 'planned') echo 'selected'; ?>>Заплановані</option>
                        <option value="departed" <?php if($filter['value'] == 'departed') echo 'selected'; ?>>В дорозі (Departed)</option>
                        <option value="arrived" <?php if($filter['value'] == 'arrived') echo 'selected'; ?>>Завершені (Arrived)</option>
                    </select>
                    <?php if($filter['value'] != 'all' || $search): ?>
                        <a href="/atp_db_1/index.php?page=trips&sort=<?php echo htmlspecialchars($sort); ?>&dir=<?php echo htmlspecialchars($dir); ?>" class="btn btn-outline-secondary btn-sm">Скинути</a>
                    <?php endif; ?>
                </form>
                <form method="GET" action="/atp_db_1/index.php" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="page" value="trips">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($filter['value']); ?>">
                    <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                    <input type="hidden" name="dir" value="<?php echo htmlspecialchars($dir); ?>">
                    <input type="text" name="q" class="form-control form-control-sm" style="width: 200px;" placeholder="Пошук рейсів..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-outline-primary btn-sm">Пошук</button>
                    <?php if($search): ?>
                        <a href="/atp_db_1/index.php?page=trips&status=<?php echo htmlspecialchars($filter['value']); ?>&sort=<?php echo htmlspecialchars($sort); ?>&dir=<?php echo htmlspecialchars($dir); ?>" class="btn btn-outline-secondary btn-sm">Скинути</a>
                    <?php endif; ?>
                </form>
                <?php if(!function_exists('is_driver') || !is_driver()): ?>
                    <a href="/atp_db_1/index.php?page=trips&action=add" class="btn btn-primary btn-sm">+ Створити рейс</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<div class="table-responsive">
    <table class="table table-striped table-hover">
        <thead class="table-dark">
            <tr>
                <th class="count-col" style="width: 40px;"></th> 
                <?php
                    function sort_link_trips($label, $field, $currentSort, $currentDir, $filterValue, $search) {
                        $nextDir = ($currentSort === $field && $currentDir === 'asc') ? 'desc' : 'asc';
                        $url = "/atp_db_1/index.php?page=trips&sort={$field}&dir={$nextDir}&status=" . urlencode($filterValue) . ($search ? "&q=" . urlencode($search) : '');
                        $arrow = '';
                        if ($currentSort === $field) {
                            $arrow = $currentDir === 'asc' ? ' ↑' : ' ↓';
                        }
                        return "<a href=\"{$url}\" class=\"text-white text-decoration-none\">{$label}{$arrow}</a>";
                    }
                ?>
                <th class="id-col" style="width: 60px;"><?php echo sort_link_trips('ID', 'id', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_trips('Замовлення', 'order', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_trips('Водій', 'driver', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_trips('Авто', 'vehicle', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_trips('Виїзд', 'dep', $sort, $dir, $filter['value'], $search); ?> / <?php echo sort_link_trips('Прибуття', 'arr', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_trips('Статус', 'status', $sort, $dir, $filter['value'], $search); ?></th>
                <th>Дії</th>
            </tr>
        </thead>
    <tbody>
        <?php
        if ($result && $result->num_rows > 0) {
            $i = 1;
            while($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td class='count-col'>" . $i++ . "</td>";
                echo "<td class='id-col'>" . $row["trip_id"] . "</td>";
                echo "<td><strong>№" . ($row["order_id"] ?? '?') . "</strong> <br><small>" . htmlspecialchars($row["cargo_description"] ?? '') . "</small></td>";
                echo "<td>" . htmlspecialchars($row["driver_name"] ?? 'Невідомий') . "</td>";
                echo "<td>" . htmlspecialchars($row["license_plate"] ?? '') . " <br><small style='color:#888'>" . htmlspecialchars($row["model"] ?? '') . "</small></td>";
                $dep = $row["departure_datetime"] ? date("d.m H:i", strtotime($row["departure_datetime"])) : '-';
                $arr = $row["arrival_datetime"] ? date("d.m H:i", strtotime($row["arrival_datetime"])) : '...';
                echo "<td>Виїзд: $dep<br>Приб: $arr</td>";
                $status_data = match($row["trip_status"]) {
                    'planned' => ['color' => 'orange', 'text' => 'Заплановано'],
                    'departed' => ['color' => 'blue', 'text' => 'В дорозі'],
                    'arrived' => ['color' => 'green', 'text' => 'Прибув'],
                    default => ['color' => 'black', 'text' => $row["trip_status"]]
                };
                echo "<td style='color: {$status_data['color']}; font-weight: bold;'>" . $status_data['text'] . "</td>";
                echo "<td>";
                $is_driver_role = function_exists('is_driver') && is_driver();
                $owns_trip = $is_driver_role && $session_driver_id && ((int)$row["driver_id"] === (int)$session_driver_id);
                if (!$is_driver_role) {
                    if ($row["trip_status"] == 'planned') {
                        echo "<div class='d-flex gap-1'>";
                        echo "<a href='/atp_db_1/index.php?page=trips&action=start&id=" . $row["trip_id"] . "' class='btn btn-sm btn-primary'>Почати</a>";
                        echo "<a href='/atp_db_1/index.php?page=trips&action=cancel&id=" . $row["trip_id"] . "' onclick='return confirm(\"Скасувати рейс? Водія та авто буде звільнено.\");' class='btn btn-sm btn-danger'>Скасувати</a>";
                        echo "</div>";
                    }
                    if ($row["trip_status"] == 'departed') {
                        echo "<a href='/atp_db_1/index.php?page=trips&action=complete&id=" . $row["trip_id"] . "' class='btn btn-sm btn-success'>Завершити</a>";
                    }
                    if ($row["trip_status"] == 'arrived') {
                        echo "<a href='/atp_db_1/index.php?page=trips&action=archive&id=" . $row["trip_id"] . "' onclick='return confirm(\"Перемістити рейс в архів?\");' class='btn btn-sm btn-secondary'>В архів</a>";
                        
                        if (function_exists('is_admin') && is_admin()) {
                            echo " <a href='/atp_db_1/index.php?page=trips&action=print&id=" . $row["trip_id"] . "' target='_blank' class='btn btn-sm btn-outline-info'>Друк</a>";
                        }
                    }
                } elseif ($owns_trip) {
                    if ($row["trip_status"] == 'planned') {
                        echo "<a href='/atp_db_1/index.php?page=trips&action=start&id=" . $row["trip_id"] . "' class='btn btn-sm btn-primary'>Почати</a>";
                    } elseif ($row["trip_status"] == 'departed') {
                        echo "<a href='/atp_db_1/index.php?page=trips&action=complete&id=" . $row["trip_id"] . "' class='btn btn-sm btn-success'>Завершити</a>";
                    } else {
                        echo "<span class='text-muted'>Перегляд</span>";
                    }
                } else {
                    echo "<span class='text-muted'>Перегляд</span>";
                }
                echo "</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='8' class='text-center py-4 text-muted'>Рейсів не знайдено</td></tr>";
        }
        $conn->close();
        ?>
    </tbody>
</table>
</div>