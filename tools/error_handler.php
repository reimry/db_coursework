<?php

function handleDbError($conn, $custom_message = null, $use_flash = false) {
    
    
    $error_msg = $conn->error ?? 'Unknown database error';
    $error_no = $conn->errno ?? 0;
    
    error_log("ATP_DB Error: " . $error_msg . " | Error No: " . $error_no);
    
    
    if ($use_flash && function_exists('redirect_with_error')) {
        $message = $custom_message ?? "Сталася технічна помилка. Спробуйте пізніше або зверніться до адміністратора.";
        redirect_with_error('index.php', $message);
        return;
    }
    
    
    
    $message = $custom_message ?? "Вибачте, сталась технічна помилка. Ми вже зафіксували цю проблему і працюємо над її вирішенням.";
    
    echo "<div style='
            background-color: #ffe6e6; 
            border: 1px solid #ffcccc; 
            color: #cc0000; 
            padding: 20px; 
            margin: 20px; 
            border-radius: 5px; 
            font-family: sans-serif;
            text-align: center;
          '>";
    echo "<h3 style='margin-top: 0;'>⚠️ " . htmlspecialchars($message) . "</h3>";
    echo "<p>Будь ласка, спробуйте пізніше або зверніться до адміністратора.</p>";
    
    
    $base_path = str_replace($_SERVER['DOCUMENT_ROOT'], '', dirname($_SERVER['SCRIPT_FILENAME']));
    $base_path = str_replace('\\', '/', $base_path);
    if (substr($base_path, 0, 1) !== '/') {
        $base_path = '/' . $base_path;
    }
    $home_url = $base_path . '/index.php';
    
    echo "<a href='" . htmlspecialchars($home_url) . "' style='
            display: inline-block; 
            margin-top: 10px; 
            padding: 10px 20px; 
            background-color: #cc0000; 
            color: white; 
            text-decoration: none; 
            border-radius: 3px;
          '>Повернутися на головну</a>";
    echo "</div>";
    
    
    exit;
}

function handleValidationErrors($errors, $redirect_url) {
    if (function_exists('redirect_with_errors')) {
        redirect_with_errors($redirect_url, $errors);
    } else {
        
        if (function_exists('redirect_with_error')) {
            redirect_with_error($redirect_url, $errors[0] ?? 'Помилка валідації');
        } else {
            header("Location: " . $redirect_url);
            exit;
        }
    }
}

function handleSuccess($message, $redirect_url) {
    if (function_exists('redirect_with_success')) {
        redirect_with_success($redirect_url, $message);
    } else {
        header("Location: " . $redirect_url);
        exit;
    }
}
?>
