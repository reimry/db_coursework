<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
include 'auth_check.php';
include 'includes/flash_messages.php';
$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$is_driver = is_driver();
$allowed_pages = $is_driver
    ? ['trips', 'drivers', 'search']
    : ['dashboard', 'orders', 'trips', 'drivers', 'vehicles', 'clients', 'archive', 'search'];
if ($is_driver && (!isset($_GET['page']) || $page === 'dashboard')) {
    $page = 'trips';
}
if (isset($_GET['layout_switch']) && $is_driver) {
    $page = 'trips';
}
if ($is_driver) {
    $driver_allowed_actions = ['list', 'start', 'complete'];
    if (!in_array($action, $driver_allowed_actions, true)) {
        redirect_with_error('index.php?page=trips', 'Доступ заборонено для ролі водій.');
    }
}
if (!in_array($page, $allowed_pages, true)) {
    $redirect_target = $is_driver ? 'index.php?page=trips' : 'index.php';
    redirect_with_error($redirect_target, 'Доступ заборонено.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($page, $allowed_pages, true) && ($action === 'save' || $action === 'update')) {
    if ($is_driver) {
        redirect_with_error('index.php?page=trips', 'Доступ заборонено для ролі водій.');
    }
    $page_singular = rtrim($page, 's');
    $file_to_include = $action === 'save'
        ? "{$page}/save_{$page_singular}.php"
        : "{$page}/update_{$page_singular}.php";
    if (file_exists($file_to_include)) {
        include $file_to_include;
        exit; 
    } else {
        echo "<div class='error-msg'>Сторінка або дія не знайдена: " . htmlspecialchars($file_to_include) . "</div>";
        exit;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && in_array($page, $allowed_pages, true)) {
    $page_singular = rtrim($page, 's');
    $file_to_include = null;
    if ($action == 'cancel' && $page == 'trips') {
        $file_to_include = "trips/cancel_trip.php";
    } elseif ($action == 'archive' && $page == 'trips') {
        $file_to_include = "trips/archive_trip.php";
    } elseif ($action == 'unarchive' && $page == 'archive') {
        $file_to_include = "trips/unarchive_trip.php";
    } elseif ($action == 'delete_logins' && $page == 'drivers') {
        $file_to_include = "drivers/delete_driver_logins.php";
    } elseif ($action == 'delete' && $page == 'archive') {
        $file_to_include = "trips/delete_archived_trip.php";
    } elseif (($action == 'print') && ($page == 'trips' || $page == 'archive')) {
        $file_to_include = "trips/print_trip.php";
    } elseif ($action == 'delete') {
        $file_to_include = "{$page}/delete_{$page_singular}.php";
    }
    if ($file_to_include && file_exists($file_to_include)) {
        include $file_to_include;
        exit; 
    }
}
if (!isset($_SESSION['layout_position'])) {
    $_SESSION['layout_position'] = 'left';
}
if (isset($_GET['layout_switch'])) {
    $pos = $_GET['layout_switch'];
    if (in_array($pos, ['left', 'top', 'right'])) {
        $_SESSION['layout_position'] = $pos;
    }
    $query = http_build_query(array_filter([
        'page' => $page,
        'action' => ($action !== 'list') ? $action : null,
        'id' => $id,
    ]));
    $target = 'index.php' . ($query ? ('?' . $query) : '');
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");
    header("Location: " . $target, true, 303);
    exit;
}
$layout_position = $_SESSION['layout_position'];
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>АСК "Автотранспортне підприємство"</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="custom.css">
</head>
<body class="app-body" data-layout="<?php echo $layout_position; ?>">
    <header class="navbar navbar-dark bg-dark px-3 py-2">
        <div class="container-fluid d-flex justify-content-between align-items-center w-100">
            <h1 class="h4 mb-0 text-white">АСК "Автотранспортне підприємство"</h1>
            <div class="d-flex align-items-center gap-3">
                <form method="GET" action="index.php" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="page" value="search">
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <input type="text" name="q" class="form-control" placeholder="Глобальний пошук..." value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>" autocomplete="off">
                        <button type="submit" class="btn btn-outline-light" title="Пошук">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </form>
                <span class="text-white-50">
                    Вітаю, <strong class="text-white"><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Вийти</a>
            </div>
        </div>
    </header>
    <?php
    $current_page = $page;
    function isActive($p, $curr) { 
        return $p === $curr ? 'active' : ''; 
    }
    if ($layout_position === 'top') {
        $nav_menu = '
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <ul class="nav nav-pills mb-0 flex-row flex-wrap gap-1">
        ';
    } else {
        $nav_menu = '
            <div class="mb-3">
                <h5 class="mb-2">Навігація</h5>
                <div class="btn-group btn-group-sm" role="group">
                    <a href="?layout_switch=left" class="btn ' . ($layout_position === 'left' ? 'btn-dark' : 'btn-outline-secondary') . '" title="Меню зліва">
                        <i class="bi bi-layout-sidebar"></i> Зліва
                    </a>
                    <a href="?layout_switch=top" class="btn ' . ($layout_position === 'top' ? 'btn-dark' : 'btn-outline-secondary') . '" title="Меню зверху">
                        <i class="bi bi-layout-top"></i> Зверху
                    </a>
                    <a href="?layout_switch=right" class="btn ' . ($layout_position === 'right' ? 'btn-dark' : 'btn-outline-secondary') . '" title="Меню справа">
                        <i class="bi bi-layout-sidebar-reverse"></i> Справа
                    </a>
                </div>
            </div>
            
            <ul class="nav nav-pills flex-column">
        ';
    }
    if ($is_driver) {
        $nav_items = '
                <li class="nav-item">
                    <a href="index.php?page=trips" class="nav-link ' . (isActive('trips', $current_page) ? 'active bg-dark text-white' : '') . '">
                        Мої рейси
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=drivers" class="nav-link ' . (isActive('drivers', $current_page) ? 'active bg-dark text-white' : '') . '">
                        Водії (перегляд)
                    </a>
                </li>
            </ul>';
    } else {
        $nav_items = '
                <li class="nav-item">
                    <a href="index.php?page=dashboard" class="nav-link ' . (isActive('dashboard', $current_page) ? 'active bg-dark text-white' : '') . '">
                        Панель KPI
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=orders" class="nav-link ' . (isActive('orders', $current_page) ? 'active bg-dark text-white' : '') . '">
                        Замовлення
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=trips" class="nav-link ' . (isActive('trips', $current_page) ? 'active bg-dark text-white' : '') . '">
                        Рейси
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=drivers" class="nav-link ' . (isActive('drivers', $current_page) ? 'active bg-dark text-white' : '') . '">
                        Водії
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=vehicles" class="nav-link ' . (isActive('vehicles', $current_page) ? 'active bg-dark text-white' : '') . '">
                        Автопарк
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=clients" class="nav-link ' . (isActive('clients', $current_page) ? 'active bg-dark text-white' : '') . '">
                        Клієнти
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=archive" class="nav-link ' . (isActive('archive', $current_page) ? 'active bg-dark text-white' : '') . '">
                        Архів рейсів
                    </a>
                </li>
            </ul>';
    }
    if ($layout_position === 'top') {
        $nav_menu .= $nav_items . '
                <div class="btn-group btn-group-sm" role="group">
                    <a href="?layout_switch=left" class="btn ' . ($layout_position === 'left' ? 'btn-dark' : 'btn-outline-secondary') . '" title="Меню зліва">
                        <i class="bi bi-layout-sidebar"></i>
                    </a>
                    <a href="?layout_switch=top" class="btn ' . ($layout_position === 'top' ? 'btn-dark' : 'btn-outline-secondary') . '" title="Меню зверху">
                        <i class="bi bi-layout-top"></i>
                    </a>
                    <a href="?layout_switch=right" class="btn ' . ($layout_position === 'right' ? 'btn-dark' : 'btn-outline-secondary') . '" title="Меню справа">
                        <i class="bi bi-layout-sidebar-reverse"></i>
                    </a>
                </div>
            </div>';
    } else {
        $nav_menu .= $nav_items;
    }
    ?>
    <?php if ($layout_position === 'top'): ?>
        <nav class="bg-light border-bottom p-3">
            <?php echo $nav_menu; ?>
        </nav>
    <?php else: ?>
        <div class="d-flex flex-grow-1 overflow-hidden">
            <?php if ($layout_position === 'left'): ?>
                <nav class="bg-light border-end p-3" style="width: 250px; min-width: 250px;">
                    <?php echo $nav_menu; ?>
                </nav>
            <?php endif; ?>
    <?php endif; ?>
    <main class="flex-grow-1 overflow-auto p-4">
        <?php
        if (!(($action === 'add' || $action === 'edit') && $page === 'clients')) {
            echo display_flash_messages();
        }
        ?>
        <?php
        if (in_array($page, $allowed_pages, true)) {
            $file_to_include = null;
            if ($action == 'list' || $page == 'dashboard' || $page == 'archive' || $page == 'search') {
                $file_to_include = "views/{$page}_view.php";
            } elseif ($action == 'save' || $action == 'update') {
                $page_singular = rtrim($page, 's');
                if ($action == 'save') {
                    $file_to_include = "{$page}/save_{$page_singular}.php";
                } else {
                    $file_to_include = "{$page}/update_{$page_singular}.php";
                }
            } else {
                $page_singular = rtrim($page, 's');
                if ($action == 'start' && $page == 'trips') {
                     $file_to_include = "trips/start_trip_form.php";
                } elseif ($action == 'complete' && $page == 'trips') {
                     $file_to_include = "trips/complete_trip.php"; 
                } elseif ($action == 'create_login' && $page == 'drivers') {
                     $file_to_include = "drivers/create_login.php";
                } elseif ($action == 'delete' && $page == 'archive') {
                     $file_to_include = "trips/delete_archived_trip.php";
                } else {
                    $file_to_include = "{$page}/{$action}_{$page_singular}.php";
                }
            }
            if ($file_to_include && file_exists($file_to_include)) {
                include $file_to_include;
            } else {
                echo "<div class='error-msg'>Сторінка або дія не знайдена: " . htmlspecialchars($file_to_include) . "</div>";
            }
        } else {
            echo "<div class='error-msg'>Невідома сторінка.</div>";
        }
        ?>
    </main>
    <?php if ($layout_position === 'right'): ?>
        <nav class="bg-light border-start p-3" style="width: 250px; min-width: 250px;">
            <?php echo $nav_menu; ?>
        </nav>
    <?php endif; ?>
    <?php if ($layout_position !== 'top'): ?>
    </div>
    <?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>