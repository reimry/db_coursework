<?php
function getFilterQuery($conn, $url_param = 'status', $db_column = 'status', $allowed_values = null) {
    $val = isset($_GET[$url_param]) ? $_GET[$url_param] : 'all';
    $common_status_columns = ['status', 'trip_status', 'client_id', 'driver_id', 'vehicle_id', 'order_id'];
    $allowed_columns = $common_status_columns;
    $clean_column = preg_replace('/^[a-zA-Z_]+\./', '', $db_column);
    if (!in_array($clean_column, $allowed_columns) && !in_array($db_column, $allowed_columns)) {
        error_log("Filter: Using non-standard column: " . $db_column);
    }
    if ($allowed_values !== null && $val !== 'all' && $val !== '') {
        if (!in_array($val, $allowed_values)) {
            $val = 'all';
        }
    }
    $sql_fragment = "";
    $param_value = null;
    if ($val !== 'all' && $val !== '') {
        $safe_val = $conn->real_escape_string($val);
        $sql_fragment = " WHERE $db_column = '$safe_val' ";
        $param_value = $val;
    }
    return [
        'sql' => $sql_fragment,
        'value' => $val,
        'param' => $param_value
    ];
}
?>