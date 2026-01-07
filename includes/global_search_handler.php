<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/search_helper.php';
include_once __DIR__ . '/../includes/security_helper.php';
function perform_global_search($conn, $search_term, $is_driver = false) {
    $results = [
        'clients' => [],
        'orders' => [],
        'trips' => [],
        'drivers' => [],
        'vehicles' => []
    ];
    $search = sanitize_search_term($search_term);
    if ($search === '') {
        return $results;
    } 
    $limit = 10;
    if (!$is_driver) {
        $sql = "SELECT client_id, company_name, contact_person, client_phone, client_email 
                FROM clients WHERE 1=1";
        $types = '';
        $params = []; 
        $search_clause = build_search_clause($search, [
            'client_id',
            'company_name',
            'contact_person',
            'client_phone',
            'client_email'
        ]);
        $sql .= $search_clause['clause'];
        $types .= $search_clause['types'];
        $params = array_merge($params, $search_clause['params']);
        $sql .= " ORDER BY client_id DESC LIMIT ?";
        $types .= 'i';
        $params[] = $limit;
        if (!empty($params)) {
            $result = db_query_prepared($conn, $sql, $types, ...$params);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $results['clients'][] = $row;
                }
            }
        }
    }
    if (!$is_driver) {
        $sql = "SELECT O.order_id, O.cargo_description, O.origin_address, O.destination_address, 
                       O.status, C.company_name, C.contact_person
                FROM orders O
                INNER JOIN clients C ON O.client_id = C.client_id
                WHERE 1=1";
        $types = '';
        $params = [];
        $search_clause = build_search_clause($search, [
            'O.order_id',
            'O.cargo_description',
            'O.origin_address',
            'O.destination_address',
            'C.company_name',
            'C.contact_person'
        ]);
        $sql .= $search_clause['clause'];
        $types .= $search_clause['types'];
        $params = array_merge($params, $search_clause['params']);
        $sql .= " ORDER BY O.order_id DESC LIMIT ?";
        $types .= 'i';
        $params[] = $limit;
        if (!empty($params)) {
            $result = db_query_prepared($conn, $sql, $types, ...$params);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $results['orders'][] = $row;
                }
            }
        }
    }
    $sql = "SELECT t.trip_id, t.trip_status, t.departure_datetime, t.arrival_datetime,
                   o.order_id, o.cargo_description,
                   d.driver_id, d.full_name AS driver_name,
                   v.vehicle_id, v.license_plate, v.model
            FROM trips t
            LEFT JOIN orders o ON t.order_id = o.order_id
            LEFT JOIN drivers d ON t.driver_id = d.driver_id
            LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
            WHERE 1=1";
    $types = '';
    $params = [];
    if ($is_driver) {
        $session_driver_id = $_SESSION['driver_id'] ?? null;
        if ($session_driver_id) {
            $sql .= " AND t.driver_id = ?";
            $types .= 'i';
            $params[] = (int)$session_driver_id;
        }
    }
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
    $sql .= " ORDER BY t.trip_id DESC LIMIT ?";
    $types .= 'i';
    $params[] = $limit;
    if (!empty($params)) {
        $result = db_query_prepared($conn, $sql, $types, ...$params);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $results['trips'][] = $row;
            }
        }
    }
    $sql = "SELECT driver_id, full_name, phone_number, license_category, status 
            FROM drivers WHERE 1=1";
    $types = '';
    $params = [];
    $search_clause = build_search_clause($search, [
        'driver_id',
        'full_name',
        'phone_number',
        'license_category',
        'status'
    ]);
    $sql .= $search_clause['clause'];
    $types .= $search_clause['types'];
    $params = array_merge($params, $search_clause['params']);
    $sql .= " ORDER BY driver_id DESC LIMIT ?";
    $types .= 'i';
    $params[] = $limit;
    if (!empty($params)) {
        $result = db_query_prepared($conn, $sql, $types, ...$params);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $results['drivers'][] = $row;
            }
        }
    }
    if (!$is_driver) {
        $sql = "SELECT vehicle_id, license_plate, model, load_capacity_kg, mileage, status 
                FROM vehicles WHERE 1=1";
        $types = '';
        $params = [];
        $search_clause = build_search_clause($search, [
            'vehicle_id',
            'license_plate',
            'model',
            'status'
        ]);
        $sql .= $search_clause['clause'];
        $types .= $search_clause['types'];
        $params = array_merge($params, $search_clause['params']);
        $sql .= " ORDER BY vehicle_id DESC LIMIT ?";
        $types .= 'i';
        $params[] = $limit;
        if (!empty($params)) {
            $result = db_query_prepared($conn, $sql, $types, ...$params);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $results['vehicles'][] = $row;
                }
            }
        }
    }  
    return $results;
}
function get_global_search_count($results) {
    return array_sum(array_map('count', $results));
}
?>

