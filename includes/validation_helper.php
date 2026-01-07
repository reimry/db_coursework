<?php

function validate_email($email) {
    if (empty($email)) {
        return true; 
    }
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_phone($phone) {
    if (empty($phone)) {
        return false; 
    }
    
    $phone = preg_replace('/[\s\-\(\)]/', '', $phone);
    return preg_match('/^(\+?380|0)?[0-9]{9}$/', $phone) || strlen($phone) >= 10;
}

function validate_date($date, $allow_future = false, $allow_past = true) {
    if (empty($date)) {
        return false;
    }
    
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return false;
    }
    
    $now = time();
    
    if (!$allow_future && $timestamp > $now) {
        return false;
    }
    
    if (!$allow_past && $timestamp < $now) {
        return false;
    }
    
    return true;
}

function validate_int_range($value, $min = 0, $max = null) {
    if (!is_numeric($value)) {
        return false;
    }
    
    $int_value = (int)$value;
    
    if ($int_value < $min) {
        return false;
    }
    
    if ($max !== null && $int_value > $max) {
        return false;
    }
    
    return true;
}

function validate_string_length($str, $min, $max = null) {
    $length = mb_strlen($str);
    
    if ($length < $min) {
        return false;
    }
    
    if ($max !== null && $length > $max) {
        return false;
    }
    
    return true;
}

function validate_license_plate($plate) {
    if (empty($plate)) {
        return false;
    }
    
    $plate = strtoupper(preg_replace('/[\s\-]/', '', $plate));
    
    return preg_match('/^[A-Z]{1,3}[0-9]{1,4}[A-Z]{0,3}$/', $plate) && strlen($plate) >= 5;
}

function validate_license_category($category) {
    $valid_categories = ['A', 'A1', 'B', 'B1', 'C', 'C1', 'D', 'D1', 'BE', 'CE', 'DE', 'C1E', 'D1E'];
    return in_array(strtoupper($category), $valid_categories);
}

function validate_order($conn, $data, $is_update = false) {
    $errors = [];
    
    
    if (empty($data['client_id'])) {
        $errors[] = "Оберіть клієнта.";
    } elseif (!validate_int_range($data['client_id'], 1)) {
        $errors[] = "Невірний ID клієнта.";
    } else {
        
        if (!function_exists('db_fetch_one')) {
            require_once __DIR__ . '/db_helper.php';
        }
        $client = db_fetch_one($conn, "SELECT client_id FROM clients WHERE client_id = ?", 'i', $data['client_id']);
        if (!$client) {
            $errors[] = "Обраний клієнт не існує.";
        }
    }
    
    
    if (empty($data['cargo_description'])) {
        $errors[] = "Опишіть вантаж.";
    } elseif (!validate_string_length($data['cargo_description'], 3, 1000)) {
        $errors[] = "Опис вантажу має бути від 3 до 1000 символів.";
    }
    
    
    if (!isset($data['cargo_weight_kg']) || !validate_int_range($data['cargo_weight_kg'], 1, 100000)) {
        $errors[] = "Вага має бути числом від 1 до 100000 кг.";
    }
    
    
    if (empty($data['origin_address'])) {
        $errors[] = "Вкажіть адресу відправлення.";
    } elseif (!validate_string_length($data['origin_address'], 5, 255)) {
        $errors[] = "Адреса відправлення має бути від 5 до 255 символів.";
    }
    
    if (empty($data['destination_address'])) {
        $errors[] = "Вкажіть адресу призначення.";
    } elseif (!validate_string_length($data['destination_address'], 5, 255)) {
        $errors[] = "Адреса призначення має бути від 5 до 255 символів.";
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

function validate_driver($conn, $data, $is_update = false) {
    $errors = [];
    
    
    if (empty($data['full_name'])) {
        $errors[] = "ПІБ обов'язкове.";
    } elseif (!validate_string_length($data['full_name'], 3, 150)) {
        $errors[] = "ПІБ має бути від 3 до 150 символів.";
    }
    
    
    if (empty($data['phone_number'])) {
        $errors[] = "Номер телефону обов'язковий.";
    } elseif (!validate_phone($data['phone_number'])) {
        $errors[] = "Невірний формат номера телефону.";
    }
    
    
    if (empty($data['license_category'])) {
        $errors[] = "Категорія водійського посвідчення обов'язкова.";
    } elseif (!validate_license_category($data['license_category'])) {
        $errors[] = "Невірна категорія водійського посвідчення.";
    }
    
    
    if (!$is_update) {
        if (empty($data['employment_date'])) {
            $errors[] = "Дата прийняття на роботу обов'язкова.";
        } elseif (!validate_date($data['employment_date'], true, true)) {
            $errors[] = "Невірний формат дати прийняття на роботу.";
        }
    } elseif (!empty($data['employment_date']) && !validate_date($data['employment_date'], true, true)) {
        
        $errors[] = "Невірний формат дати прийняття на роботу.";
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

function validate_vehicle($conn, $data, $is_update = false, $exclude_id = null) {
    $errors = [];
    
    
    if (empty($data['license_plate'])) {
        $errors[] = "Номерний знак обов'язковий.";
    } elseif (!validate_license_plate($data['license_plate'])) {
        $errors[] = "Невірний формат номерного знаку.";
    } else {
        
        if (!function_exists('db_fetch_one')) {
            require_once __DIR__ . '/db_helper.php';
        }
        $sql = "SELECT vehicle_id FROM vehicles WHERE license_plate = ?";
        $params = [$data['license_plate']];
        $types = 's';
        
        if ($is_update && $exclude_id !== null) {
            $sql .= " AND vehicle_id != ?";
            $params[] = $exclude_id;
            $types .= 'i';
        }
        
        $existing = db_fetch_one($conn, $sql, $types, ...$params);
        if ($existing) {
            $errors[] = "Автомобіль з таким номерним знаком вже існує.";
        }
    }
    
    
    if (empty($data['model'])) {
        $errors[] = "Модель автомобіля обов'язкова.";
    } elseif (!validate_string_length($data['model'], 2, 100)) {
        $errors[] = "Модель має бути від 2 до 100 символів.";
    }
    
    
    if (!isset($data['load_capacity_kg']) || !validate_int_range($data['load_capacity_kg'], 1, 50000)) {
        $errors[] = "Вантажопідйомність має бути від 1 до 50000 кг.";
    }
    
    
    if (!isset($data['mileage']) || !validate_int_range($data['mileage'], 0, 10000000)) {
        $errors[] = "Пробіг має бути від 0 до 10000000 км.";
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

function validate_client($conn, $data, $is_update = false, $exclude_id = null) {
    $errors = [];
    
    
    $company_name = trim($data['company_name'] ?? '');
    $contact_person = trim($data['contact_person'] ?? '');
    
    if (empty($company_name) && empty($contact_person)) {
        $errors[] = "Необхідно вказати або назву компанії, або контактну особу (або обидва).";
    }
    
    
    if (!empty($company_name)) {
        if (!validate_string_length($company_name, 2, 150)) {
            $errors[] = "Назва компанії має бути від 2 до 150 символів.";
        } else {
            
            if (!function_exists('db_fetch_one')) {
                require_once __DIR__ . '/db_helper.php';
            }
            $sql = "SELECT client_id FROM clients WHERE company_name = ?";
            $params = [$company_name];
            $types = 's';
            
            if ($is_update && $exclude_id !== null) {
                $sql .= " AND client_id != ?";
                $params[] = $exclude_id;
                $types .= 'i';
            }
            
            $existing = db_fetch_one($conn, $sql, $types, ...$params);
            if ($existing) {
                $errors[] = "Клієнт з такою назвою компанії вже існує.";
            }
        }
    }
    
    
    if (!empty($contact_person)) {
        if (!validate_string_length($contact_person, 2, 150)) {
            $errors[] = "Ім'я контактної особи має бути від 2 до 150 символів.";
        }
    }
    
    
    $phone = trim($data['client_phone'] ?? '');
    $email = trim($data['client_email'] ?? '');
    
    if (empty($phone) && empty($email)) {
        $errors[] = "Необхідно вказати принаймні один спосіб зв'язку: телефон або email (або обидва).";
    }
    
    
    if (!empty($phone)) {
        if (!validate_phone($phone)) {
            $errors[] = "Невірний формат номера телефону.";
        }
    }
    
    
    if (!empty($email)) {
        if (!validate_email($email)) {
            $errors[] = "Невірний формат email адреси.";
        }
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

function validate_trip_completion($data) {
    $errors = [];
    
    
    if (!isset($data['distance_km']) || !validate_int_range($data['distance_km'], 1, 100000)) {
        $errors[] = "Відстань має бути від 1 до 100000 км.";
    }
    
    
    if (!isset($data['fuel_spent_liters'])) {
        $errors[] = "Витрата пального обов'язкова.";
    } else {
        $fuel = (float)$data['fuel_spent_liters'];
        if ($fuel < 0 || $fuel > 10000) {
            $errors[] = "Витрата пального має бути від 0 до 10000 літрів.";
        }
    }
    
    
    if (isset($data['distance_km']) && isset($data['fuel_spent_liters']) && 
        validate_int_range($data['distance_km'], 1) && 
        $data['distance_km'] > 0) {
        $fuel_per_100km = ($data['fuel_spent_liters'] / $data['distance_km']) * 100;
        if ($fuel_per_100km < 5 || $fuel_per_100km > 100) {
            $errors[] = "Витрата пального виглядає нереалістичною (".number_format($fuel_per_100km, 1)." л/100км). Перевірте дані.";
        }
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

?>

