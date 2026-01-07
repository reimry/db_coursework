<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../filter_core.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/search_helper.php';

$filter = getFilterQuery($conn, 'status', 'status');
$search = isset($_GET['q']) ? sanitize_search_term($_GET['q']) : '';
$sort = $_GET['sort'] ?? 'id';
$dir = $_GET['dir'] ?? 'desc';
$allowed_sorts = ['id', 'plate', 'model', 'capacity', 'mileage', 'status'];
$allowed_dir = ['asc', 'desc'];
if (!in_array($sort, $allowed_sorts, true)) {
    $sort = 'id';
}
if (!in_array($dir, $allowed_dir, true)) {
    $dir = 'desc';
}

$sql = "SELECT * FROM vehicles WHERE 1=1";
$types = '';
$params = [];

if ($filter['param'] !== null) {
    $sql .= " AND status = ?";
    $types .= 's';
    $params[] = $filter['param'];
}

if ($search !== '') {
    $search_clause = build_search_clause($search, [
        'license_plate',
        'model',
        'status'
    ]);
    $sql .= $search_clause['clause'];
    $types .= $search_clause['types'];
    $params = array_merge($params, $search_clause['params']);
}

$order_by = match($sort) {
    'plate' => " ORDER BY license_plate $dir, vehicle_id DESC",
    'model' => " ORDER BY model $dir, vehicle_id DESC",
    'capacity' => " ORDER BY load_capacity_kg $dir, vehicle_id DESC",
    'mileage' => " ORDER BY mileage $dir, vehicle_id DESC",
    'status' => " ORDER BY status $dir, vehicle_id DESC",
    default => " ORDER BY vehicle_id $dir",
};

$result = !empty($params)
    ? db_query_prepared($conn, $sql . $order_by, $types, ...$params)
    : db_query_prepared($conn, $sql . $order_by);
?>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <h2 class="mb-0">Автопарк</h2>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <form method="GET" action="/atp_db_1/index.php" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="page" value="vehicles">
                    <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                    <input type="hidden" name="dir" value="<?php echo htmlspecialchars($dir); ?>">
                    <label class="mb-0"><strong>Фільтр:</strong></label>
                    <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="all" <?php if($filter['value'] == 'all') echo 'selected'; ?>>Всі авто</option>
                        <option value="available" <?php if($filter['value'] == 'available') echo 'selected'; ?>>Вільні</option>
                        <option value="on_trip" <?php if($filter['value'] == 'on_trip') echo 'selected'; ?>>У рейсі</option>
                        <option value="reserved" <?php if($filter['value'] == 'reserved') echo 'selected'; ?>>Зарезервовані</option>
                        <option value="in_repair" <?php if($filter['value'] == 'in_repair') echo 'selected'; ?>>В ремонті</option>
                        <option value="decommissioned" <?php if($filter['value'] == 'decommissioned') echo 'selected'; ?>>Списані</option>
                    </select>
                    <?php if($filter['value'] != 'all' || $search): ?>
                        <a href="/atp_db_1/index.php?page=vehicles&sort=<?php echo htmlspecialchars($sort); ?>&dir=<?php echo htmlspecialchars($dir); ?>" class="btn btn-outline-secondary btn-sm">Скинути</a>
                    <?php endif; ?>
                </form>

                <form method="GET" action="/atp_db_1/index.php" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="page" value="vehicles">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($filter['value']); ?>">
                    <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                    <input type="hidden" name="dir" value="<?php echo htmlspecialchars($dir); ?>">
                    <input type="text" name="q" class="form-control form-control-sm" style="width: 200px;" placeholder="Пошук авто..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-outline-primary btn-sm">Пошук</button>
                    <?php if($search): ?>
                        <a href="/atp_db_1/index.php?page=vehicles&status=<?php echo htmlspecialchars($filter['value']); ?>&sort=<?php echo htmlspecialchars($sort); ?>&dir=<?php echo htmlspecialchars($dir); ?>" class="btn btn-outline-secondary btn-sm">Скинути</a>
                    <?php endif; ?>
                </form>

                <a href="/atp_db_1/index.php?page=vehicles&action=add" class="btn btn-primary btn-sm">+ Додати авто</a>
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
                    function sort_link_vehicles($label, $field, $currentSort, $currentDir, $filterValue, $search) {
                        $nextDir = ($currentSort === $field && $currentDir === 'asc') ? 'desc' : 'asc';
                        $url = "/atp_db_1/index.php?page=vehicles&sort={$field}&dir={$nextDir}&status=" . urlencode($filterValue) . ($search ? "&q=" . urlencode($search) : '');
                        $arrow = '';
                        if ($currentSort === $field) {
                            $arrow = $currentDir === 'asc' ? ' ↑' : ' ↓';
                        }
                        return "<a href=\"{$url}\" class=\"text-white text-decoration-none\">{$label}{$arrow}</a>";
                    }
                ?>
                <th class="id-col" style="width: 60px;"><?php echo sort_link_vehicles('ID', 'id', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_vehicles('Номерний знак', 'plate', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_vehicles('Модель', 'model', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_vehicles('Вантаж-сть (кг)', 'capacity', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_vehicles('Пробіг (км)', 'mileage', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_vehicles('Статус', 'status', $sort, $dir, $filter['value'], $search); ?></th>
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
                echo "<td class='id-col'>" . $row["vehicle_id"] . "</td>";
                echo "<td><strong>" . $row["license_plate"] . "</strong></td>";
                echo "<td>" . $row["model"] . "</td>";
                echo "<td>" . number_format($row["load_capacity_kg"], 0, '.', ' ') . "</td>";
                echo "<td>" . number_format($row["mileage"], 0, '.', ' ') . "</td>";
                
                $color = match($row["status"]) {
                    'available' => 'green',
                    'in_repair' => 'red',
                    'on_trip' => 'blue',
                    default => 'black'
                };
                
                echo "<td style='color: $color; font-weight: bold;'>" . $row["status"] . "</td>";
                
                echo "<td>";
                echo "<a href='index.php?page=vehicles&action=edit&id=" . $row["vehicle_id"] . "' class='btn btn-sm btn-outline-primary'>ред.</a> ";
                echo "<a href='/atp_db_1/index.php?page=vehicles&action=delete&id=" . $row["vehicle_id"] . "' onclick='return confirm(\"Видалити авто?\");' class='btn btn-sm btn-outline-danger'>видалити</a>";
                echo "</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='8' class='text-center py-4 text-muted'>Записів не знайдено</td></tr>";
        }
        $conn->close();
        ?>
    </tbody>
</table>
</div>