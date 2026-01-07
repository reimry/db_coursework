<?php
function db_query_prepared($conn, $sql, $types = '', ...$params) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("DB Helper Error: " . $conn->error);
        return false;
    }
    if (!empty($types) && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        error_log("DB Helper Execute Error: " . $stmt->error);
        $stmt->close();
        return false;
    }
    $result = $stmt->get_result();
    $stmt->close();
    return $result;
}
function db_fetch_one($conn, $sql, $types = '', ...$params) {
    $result = db_query_prepared($conn, $sql, $types, ...$params);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}
function db_fetch_all($conn, $sql, $types = '', ...$params) {
    $result = db_query_prepared($conn, $sql, $types, ...$params);
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}
function db_fetch_value($conn, $sql, $types = '', ...$params) {
    $row = db_fetch_one($conn, $sql, $types, ...$params);
    if ($row) {
        return reset($row); 
    }
    return null;
}
function db_validate_column($column, $allowed_columns) {
    $clean_column = preg_replace('/^[a-zA-Z_]+\./', '', $column);
    if (in_array($clean_column, $allowed_columns)) {
        return $column; 
    }
    if (strpos($column, '.') !== false) {
        list($table, $col) = explode('.', $column, 2);
        if (in_array($col, $allowed_columns)) {
            return $column;
        }
    }
    error_log("DB Helper: Невірна назва колонки: " . $column);
    return false;
}
?>

