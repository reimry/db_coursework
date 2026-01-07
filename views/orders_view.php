<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../filter_core.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/search_helper.php';

$filter = getFilterQuery($conn, 'status', 'O.status');
$search = isset($_GET['q']) ? sanitize_search_term($_GET['q']) : '';
$sort = $_GET['sort'] ?? 'cargo';
$dir = $_GET['dir'] ?? 'desc';
$allowed_sorts = ['cargo', 'client', 'route', 'id', 'status'];
$allowed_dir = ['asc', 'desc'];
if (!in_array($sort, $allowed_sorts, true)) {
    $sort = 'cargo';
}
if (!in_array($dir, $allowed_dir, true)) {
    $dir = 'desc';
}

$sql = "SELECT 
            O.order_id, 
            C.company_name, 
            C.contact_person,
            O.cargo_description, 
            O.cargo_weight_kg, 
            O.origin_address, 
            O.destination_address, 
            O.status 
        FROM 
            orders AS O
        INNER JOIN 
            clients AS C ON O.client_id = C.client_id
        WHERE 1=1";

$types = '';
$params = [];

if ($filter['param'] !== null) {
    $sql .= " AND O.status = ?";
    $types .= 's';
    $params[] = $filter['param'];
}

if ($search !== '') {
    $search_clause = build_search_clause($search, [
        'C.company_name',
        'C.contact_person',
        'O.cargo_description',
        'O.origin_address',
        'O.destination_address',
        'O.order_id'
    ]);
    $sql .= $search_clause['clause'];
    $types .= $search_clause['types'];
    $params = array_merge($params, $search_clause['params']);
}

$order_by = match($sort) {
    'client' => " ORDER BY C.company_name $dir, C.contact_person $dir, O.order_id DESC",
    'route' => " ORDER BY O.origin_address $dir, O.destination_address $dir, O.order_id DESC",
    'id' => " ORDER BY O.order_id $dir",
    'status' => " ORDER BY O.status $dir, O.order_id DESC",
    default => " ORDER BY O.cargo_weight_kg $dir, O.order_id DESC",
};

$result = !empty($params)
    ? db_query_prepared($conn, $sql . $order_by, $types, ...$params)
    : db_query_prepared($conn, $sql . $order_by);
?>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <h2 class="mb-0">Активні замовлення</h2>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <form method="GET" action="/atp_db_1/index.php" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="page" value="orders">
                    <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                    <input type="hidden" name="dir" value="<?php echo htmlspecialchars($dir); ?>">
                    <label class="mb-0"><strong>Фільтр:</strong></label>
                    <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="all" <?php if($filter['value'] == 'all') echo 'selected'; ?>>Всі замовлення</option>
                        <option value="new" <?php if($filter['value'] == 'new') echo 'selected'; ?>>Нові (New)</option>
                        <option value="in_progress" <?php if($filter['value'] == 'in_progress') echo 'selected'; ?>>В роботі (In Progress)</option>
                        <option value="completed" <?php if($filter['value'] == 'completed') echo 'selected'; ?>>Виконані (Completed)</option>
                        <option value="cancelled" <?php if($filter['value'] == 'cancelled') echo 'selected'; ?>>Скасовані (Cancelled)</option>
                    </select>

                    <?php if($filter['value'] != 'all' || $search): ?>
                        <a href="/atp_db_1/index.php?page=orders&sort=<?php echo htmlspecialchars($sort); ?>&dir=<?php echo htmlspecialchars($dir); ?>" class="btn btn-outline-secondary btn-sm">Скинути</a>
                    <?php endif; ?>
                </form>

                <form method="GET" action="/atp_db_1/index.php" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="page" value="orders">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($filter['value']); ?>">
                    <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                    <input type="hidden" name="dir" value="<?php echo htmlspecialchars($dir); ?>">
                    <input type="text" name="q" class="form-control form-control-sm" style="width: 200px;" placeholder="Пошук замовлень..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-outline-primary btn-sm">Пошук</button>
                    <?php if($search): ?>
                        <a href="/atp_db_1/index.php?page=orders&status=<?php echo htmlspecialchars($filter['value']); ?>&sort=<?php echo htmlspecialchars($sort); ?>&dir=<?php echo htmlspecialchars($dir); ?>" class="btn btn-outline-secondary btn-sm">Скинути</a>
                    <?php endif; ?>
                </form>

                <a href="/atp_db_1/index.php?page=orders&action=add" class="btn btn-primary btn-sm">+ Додати замовлення</a>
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
                    
                    function sort_link($label, $field, $currentSort, $currentDir, $filterValue, $search) {
                        $nextDir = ($currentSort === $field && $currentDir === 'asc') ? 'desc' : 'asc';
                        $url = "/atp_db_1/index.php?page=orders&sort={$field}&dir={$nextDir}"
                             . "&status=" . urlencode($filterValue)
                             . ($search ? "&q=" . urlencode($search) : '');
                        $arrow = '';
                        if ($currentSort === $field) {
                            $arrow = $currentDir === 'asc' ? ' ↑' : ' ↓';
                        }
                        return "<a href=\"{$url}\" class=\"text-white text-decoration-none\">{$label}{$arrow}</a>";
                    }
                ?>
                <th class="id-col" style="width: 60px;"><?php echo sort_link('ID', 'id', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link('Клієнт', 'client', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link('Вантаж', 'cargo', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link('Маршрут', 'route', $sort, $dir, $filter['value'], $search); ?></th>
                <th><?php echo sort_link('Статус', 'status', $sort, $dir, $filter['value'], $search); ?></th>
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
                    echo "<td class='id-col'>" . $row["order_id"] . "</td>";
                    $client_label = $row["company_name"];
                    if (empty($client_label)) {
                        $client_label = $row["contact_person"];
                    }
                    echo "<td><strong>" . htmlspecialchars($client_label ?? '') . "</strong></td>";
                    
                    echo "<td>" . htmlspecialchars($row["cargo_description"]) . " <br><small style='color:#888'>(" . number_format($row["cargo_weight_kg"], 0, '.', ' ') . " кг)</small></td>";
                    
                    echo "<td>" . htmlspecialchars($row["origin_address"]) . " &rarr;<br>" . htmlspecialchars($row["destination_address"]) . "</td>";
                    
                    $color = match ($row["status"]) {
                        'new' => 'blue',
                        'in_progress' => 'orange',
                        'completed' => 'green',
                        'cancelled' => 'gray',
                        default => 'black',
                    };

                    $status_text = match ($row["status"]) {
                        'new' => 'Нове',
                        'in_progress' => 'В роботі',
                        'completed' => 'Виконано',
                        'cancelled' => 'Скасовано',
                        default => $row["status"]
                    };
                    
                    echo "<td style='color: $color; font-weight: bold;'>" . $status_text . "</td>";
                    
                    echo "<td>";
                    
                    if ($row["status"] === 'in_progress') {
                        echo "<span class='text-muted'>Заблоковано</span>";
                    } else {
                        if ($row["status"] !== 'completed') {
                            echo "<a href='index.php?page=orders&action=edit&id=" . $row["order_id"] . "' class='btn btn-sm btn-outline-primary'>ред.</a> ";
                        } else {
                            echo "<span class='text-muted me-2'>ред.</span>";
                        }
                        echo "<a href='/atp_db_1/index.php?page=orders&action=delete&id=" . $row["order_id"] . "' onclick='return confirm(\"Ви впевнені? Це незворотно!\");' class='btn btn-sm btn-outline-danger'>видалити</a>";
                    }
                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='7' class='text-center py-4 text-muted'>Замовлень не знайдено</td></tr>";
            }
            $conn->close();
            ?>
        </tbody>
    </table>
</div>

<script></script>
