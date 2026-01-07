<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/search_helper.php';

$search = isset($_GET['q']) ? sanitize_search_term($_GET['q']) : '';

$sort = $_GET['sort'] ?? 'id';
$dir = $_GET['dir'] ?? 'desc';
$allowed_sorts = ['id', 'company', 'contact', 'phone', 'email'];
$allowed_dir = ['asc', 'desc'];
if (!in_array($sort, $allowed_sorts, true)) {
    $sort = 'id';
}
if (!in_array($dir, $allowed_dir, true)) {
    $dir = 'desc';
}

$sql = "SELECT * FROM clients WHERE 1=1";
$types = '';
$params = [];

if ($search !== '') {
    $search_clause = build_search_clause($search, [
        'company_name',
        'contact_person',
        'client_phone',
        'client_email'
    ]);
    $sql .= $search_clause['clause'];
    $types .= $search_clause['types'];
    $params = array_merge($params, $search_clause['params']);
}

$order_by = match($sort) {
    'company' => " ORDER BY company_name $dir, client_id DESC",
    'contact' => " ORDER BY contact_person $dir, client_id DESC",
    'phone' => " ORDER BY client_phone $dir, client_id DESC",
    'email' => " ORDER BY client_email $dir, client_id DESC",
    default => " ORDER BY client_id $dir",
};

if (!empty($params)) {
    $result = db_query_prepared($conn, $sql . $order_by, $types, ...$params);
} else {
    $result = db_query_prepared($conn, $sql . $order_by);
}
?>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <h2 class="mb-0">Клієнти</h2>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <form method="GET" action="/atp_db_1/index.php" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="page" value="clients">
                    <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                    <input type="hidden" name="dir" value="<?php echo htmlspecialchars($dir); ?>">
                    <label class="mb-0"><strong>Пошук:</strong></label>
                    <input type="text" name="q" class="form-control form-control-sm" style="width: 200px;" placeholder="Назва, контакт, телефон, email..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Знайти</button>
                    
                    <?php if($search): ?>
                        <a href="/atp_db_1/index.php?page=clients&sort=<?php echo htmlspecialchars($sort); ?>&dir=<?php echo htmlspecialchars($dir); ?>" class="btn btn-outline-secondary btn-sm">Скинути</a>
                    <?php endif; ?>
                </form>

                <a href="/atp_db_1/index.php?page=clients&action=add" class="btn btn-primary btn-sm">+ Додати клієнта</a>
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
                    function sort_link_clients($label, $field, $currentSort, $currentDir, $search) {
                        $nextDir = ($currentSort === $field && $currentDir === 'asc') ? 'desc' : 'asc';
                        $url = "/atp_db_1/index.php?page=clients&sort={$field}&dir={$nextDir}" . ($search ? "&q=" . urlencode($search) : '');
                        $arrow = '';
                        if ($currentSort === $field) {
                            $arrow = $currentDir === 'asc' ? ' ↑' : ' ↓';
                        }
                        return "<a href=\"{$url}\" class=\"text-white text-decoration-none\">{$label}{$arrow}</a>";
                    }
                ?>
                <th class="id-col" style="width: 60px;"><?php echo sort_link_clients('ID', 'id', $sort, $dir, $search); ?></th>
                <th><?php echo sort_link_clients('Назва компанії', 'company', $sort, $dir, $search); ?></th>
                <th><?php echo sort_link_clients('Контактна особа', 'contact', $sort, $dir, $search); ?></th>
                <th><?php echo sort_link_clients('Телефон', 'phone', $sort, $dir, $search); ?></th>
                <th><?php echo sort_link_clients('Email', 'email', $sort, $dir, $search); ?></th>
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
                echo "<td class='id-col'>" . $row["client_id"] . "</td>";
                
                $company_display = !empty($row["company_name"]) ? htmlspecialchars($row["company_name"]) : '<span class="text-muted">-</span>';
                $contact_display = !empty($row["contact_person"]) ? htmlspecialchars($row["contact_person"]) : '<span class="text-muted">-</span>';
                echo "<td><strong>" . $company_display . "</strong></td>";
                echo "<td>" . $contact_display . "</td>";
                $phone_display = !empty($row["client_phone"]) ? htmlspecialchars($row["client_phone"]) : '<span class="text-muted">-</span>';
                echo "<td>" . $phone_display . "</td>";
                
                $email_display = !empty($row["client_email"]) ? htmlspecialchars($row["client_email"]) : '<span class="text-muted">-</span>';
                echo "<td>" . $email_display . "</td>";
                
                echo "<td>";
                echo "<a href='index.php?page=clients&action=edit&id=" . $row["client_id"] . "' class='btn btn-sm btn-outline-primary'>ред.</a> ";
                echo "<a href='/atp_db_1/index.php?page=clients&action=delete&id=" . $row["client_id"] . "' class='btn btn-sm btn-outline-danger' onclick='return confirm(\"Видалити цього клієнта?\");'>видалити</a>";
                echo "</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='7' class='text-center py-4 text-muted'>Клієнтів не знайдено</td></tr>";
        }
        $conn->close();
        ?>
    </tbody>
</table>
</div>