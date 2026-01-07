<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../filter_core.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/search_helper.php';

$filter = getFilterQuery($conn, 'status', 'd.status');
$search = isset($_GET['q']) ? sanitize_search_term($_GET['q']) : '';
$sort = $_GET['sort'] ?? 'id';
$dir = $_GET['dir'] ?? 'desc';
$allowed_sorts = ['id', 'name', 'phone', 'license', 'status', 'employment'];
$allowed_dir = ['asc', 'desc'];
if (!in_array($sort, $allowed_sorts, true)) {
    $sort = 'id';
}
if (!in_array($dir, $allowed_dir, true)) {
    $dir = 'desc';
}

$sql = "SELECT d.*, u.user_id AS driver_user_id, u.username AS driver_username
        FROM drivers d
        LEFT JOIN users u ON u.driver_id = d.driver_id AND u.role = 'driver'
        WHERE 1=1";

$types = '';
$params = [];

if ($filter['param'] !== null) {
    $sql .= " AND d.status = ?";
    $types .= 's';
    $params[] = $filter['param'];
}

if ($search !== '') {
    $search_clause = build_search_clause($search, [
        'd.full_name',
        'd.phone_number',
        'd.license_category',
        'd.status'
    ]);
    $sql .= $search_clause['clause'];
    $types .= $search_clause['types'];
    $params = array_merge($params, $search_clause['params']);
}

$order_by = match($sort) {
    'name' => " ORDER BY d.full_name $dir, d.driver_id DESC",
    'phone' => " ORDER BY d.phone_number $dir, d.driver_id DESC",
    'license' => " ORDER BY d.license_category $dir, d.driver_id DESC",
    'status' => " ORDER BY d.status $dir, d.driver_id DESC",
    'employment' => " ORDER BY d.employment_date $dir, d.driver_id DESC",
    default => " ORDER BY d.driver_id $dir",
};

$result = !empty($params)
    ? db_query_prepared($conn, $sql . $order_by, $types, ...$params)
    : db_query_prepared($conn, $sql . $order_by);
?>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <h2 class="mb-0">Водії</h2>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <form method="GET" action="/atp_db_1/index.php" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="page" value="drivers">
                    <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                    <input type="hidden" name="dir" value="<?php echo htmlspecialchars($dir); ?>">
                    <label class="mb-0"><strong>Фільтр:</strong></label>
                    <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="all" <?php if($filter['value'] == 'all') echo 'selected'; ?>>Всі водії</option>
                        <option value="available" <?php if($filter['value'] == 'available') echo 'selected'; ?>>Вільні</option>
                        <option value="onboarding" <?php if($filter['value'] == 'onboarding') echo 'selected'; ?>>На стадії оформлення</option>
                        <option value="on_trip" <?php if($filter['value'] == 'on_trip') echo 'selected'; ?>>У рейсі</option>
                        <option value="reserved" <?php if($filter['value'] == 'reserved') echo 'selected'; ?>>Зарезервовані</option>
                        <option value="on_vacation" <?php if($filter['value'] == 'on_vacation') echo 'selected'; ?>>У відпустці</option>
                        <option value="fired" <?php if($filter['value'] == 'fired') echo 'selected'; ?>>Звільнені</option>
                    </select>
                    
                    <?php if($filter['value'] != 'all' || $search): ?>
                        <a href="/atp_db_1/index.php?page=drivers&sort=<?php echo htmlspecialchars($sort); ?>&dir=<?php echo htmlspecialchars($dir); ?>" class="btn btn-outline-secondary btn-sm">Скинути</a>
                    <?php endif; ?>
                </form>

                <form method="GET" action="/atp_db_1/index.php" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="page" value="drivers">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($filter['value']); ?>">
                    <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                    <input type="hidden" name="dir" value="<?php echo htmlspecialchars($dir); ?>">
                    <input type="text" name="q" class="form-control form-control-sm" style="width: 200px;" placeholder="Пошук водіїв..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-outline-primary btn-sm">Пошук</button>
                    <?php if($search): ?>
                        <a href="/atp_db_1/index.php?page=drivers&status=<?php echo htmlspecialchars($filter['value']); ?>&sort=<?php echo htmlspecialchars($sort); ?>&dir=<?php echo htmlspecialchars($dir); ?>" class="btn btn-outline-secondary btn-sm">Скинути</a>
                    <?php endif; ?>
                </form>

                <?php if(!function_exists('is_driver') || !is_driver()): ?>
                    <div class="d-flex gap-2">
                        <a href="index.php?page=drivers&action=add" class="btn btn-primary btn-sm">+ Додати водія</a>
                        <a href="/atp_db_1/index.php?page=drivers&action=delete_logins" class="btn btn-outline-danger btn-sm" onclick="return confirm('Видалити всі логіни водіїв?')">Видалити всі логіни водіїв</a>
                    </div>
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
                    function sort_link_drivers($label, $field, $currentSort, $currentDir, $filterValue, $search) {
                        $nextDir = ($currentSort === $field && $currentDir === 'asc') ? 'desc' : 'asc';
                        $url = "/atp_db_1/index.php?page=drivers&sort={$field}&dir={$nextDir}&status=" . urlencode($filterValue) . ($search ? "&q=" . urlencode($search) : '');
                        $arrow = '';
                        if ($currentSort === $field) {
                            $arrow = $currentDir === 'asc' ? ' ↑' : ' ↓';
                        }
                        return "<a href=\"{$url}\" class=\"text-white text-decoration-none\">{$label}{$arrow}</a>";
                    }
                ?>
                <th class="id-col" style="width: 60px;"><?php echo sort_link_drivers('ID', 'id', $sort, $dir, $filter['value'], $search); ?></th> 
                <th><?php echo sort_link_drivers('ПІБ', 'name', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_drivers('Телефон', 'phone', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_drivers('Категорія', 'license', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link_drivers('Статус', 'status', $sort, $dir, $filter['value'], $search); ?></th>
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
                echo "<td class='id-col'>" . $row["driver_id"] . "</td>";
                echo "<td>";
                echo "<strong>" . htmlspecialchars($row["full_name"]) . "</strong>";
                if (!empty($row["employment_date"])) {
                    $emp_date = date("d.m.Y", strtotime($row["employment_date"]));
                    echo "<br><small class='text-muted'>Прийнято: " . htmlspecialchars($emp_date) . "</small>";
                }
                echo "</td>";
                echo "<td>" . htmlspecialchars($row["phone_number"]) . "</td>";
                echo "<td>" . htmlspecialchars($row["license_category"]) . "</td>";
                
                $status_color = match($row["status"]) {
                    'available' => 'green',
                    'onboarding' => 'orange',
                    'on_trip' => 'blue',
                    'on_vacation' => 'orange',
                    'fired' => 'red',
                    default => 'black'
                };
                
                $status_text = match($row["status"]) {
                    'available' => 'Вільний',
                    'onboarding' => 'На стадії оформлення',
                    'on_trip' => 'У рейсі',
                    'on_vacation' => 'У відпустці',
                    'fired' => 'Звільнений',
                    default => $row["status"]
                };

                echo "<td style='color: $status_color; font-weight:bold;'>" . $status_text . "</td>";
                
                echo "<td>";
                if(!function_exists('is_driver') || !is_driver()) {
                    echo "<div class='d-flex flex-column gap-1'>";
                    echo "<div class='d-flex gap-1'>";
                    echo "<a href='index.php?page=drivers&action=edit&id=" . $row["driver_id"] . "' class='btn btn-sm btn-outline-primary'>ред.</a>";
                    echo "<a href='/atp_db_1/index.php?page=drivers&action=delete&id=" . $row["driver_id"] . "' onclick='return confirm(\"Видалити водія?\");' class='btn btn-sm btn-outline-danger'>видалити</a>";
                    echo "</div>";
                    
                    if (empty($row["driver_user_id"])) {
                        echo "<a href='index.php?page=drivers&action=create_login&id=" . $row["driver_id"] . "' class='btn btn-sm btn-success'>Створити логін</a>";
                    } else {
                        echo "<span class='text-muted'>Логін: " . htmlspecialchars($row["driver_username"] ?? '') . "</span>";
                    }
                    echo "</div>";
                } else {
                    echo "<span class='text-muted'>Перегляд</span>";
                }
                echo "</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='7' class='text-center py-4 text-muted'>Водіїв не знайдено</td></tr>";
        }
        $conn->close();
        ?>
    </tbody>
</table>
</div>