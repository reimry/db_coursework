<?php

function sanitize_search_term($term) {
    if (!is_string($term)) {
        return '';
    }
    $term = trim($term);
    
    return $term;
}

function build_search_clause($term, array $columns) {
    $term = sanitize_search_term($term);
    if ($term === '') {
        return ['clause' => '', 'types' => '', 'params' => []];
    }

    $like = '%' . $term . '%';
    $parts = [];
    $types = '';
    $params = [];

    foreach ($columns as $col) {
        
        if (!preg_match('/^[a-zA-Z0-9_\.]+$/', $col)) {
            continue;
        }
        $parts[] = "$col LIKE ?";
        $types .= 's';
        $params[] = $like;
    }

    if (empty($parts)) {
        return ['clause' => '', 'types' => '', 'params' => []];
    }

    return [
        'clause' => ' AND (' . implode(' OR ', $parts) . ')',
        'types' => $types,
        'params' => $params
    ];
}
?>

