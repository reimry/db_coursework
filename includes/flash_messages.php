<?php

function flash_init() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function set_flash_message($message, $type = 'info') {
    flash_init();
    
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    
    $_SESSION['flash_messages'][] = [
        'message' => $message,
        'type' => $type
    ];
}

function set_flash_success($message) {
    set_flash_message($message, 'success');
}

function set_flash_error($message) {
    set_flash_message($message, 'error');
}

function set_flash_warning($message) {
    set_flash_message($message, 'warning');
}

function set_flash_errors($errors) {
    flash_init();
    
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    
    foreach ($errors as $error) {
        $_SESSION['flash_messages'][] = [
            'message' => $error,
            'type' => 'error'
        ];
    }
}

function peek_flash_messages() {
    flash_init();
    
    if (!isset($_SESSION['flash_messages']) || empty($_SESSION['flash_messages'])) {
        return [];
    }
    
    return $_SESSION['flash_messages'];
}

function get_flash_messages() {
    flash_init();
    
    if (!isset($_SESSION['flash_messages']) || empty($_SESSION['flash_messages'])) {
        return [];
    }
    
    $messages = $_SESSION['flash_messages'];
    unset($_SESSION['flash_messages']);
    
    return $messages;
}

function has_flash_messages() {
    flash_init();
    return isset($_SESSION['flash_messages']) && !empty($_SESSION['flash_messages']);
}

function display_flash_messages($auto_dismiss = true) {
    $messages = get_flash_messages();
    
    if (empty($messages)) {
        return '';
    }
    
    $html = '<div id="flash-messages-container" style="margin: 15px 0;">';
    
    foreach ($messages as $msg) {
        $type = $msg['type'];
        $message = htmlspecialchars($msg['message']);
        
        $colors = [
            'success' => ['bg' => '#d4edda', 'border' => '#c3e6cb', 'text' => '#155724'],
            'error' => ['bg' => '#f8d7da', 'border' => '#f5c6cb', 'text' => '#721c24'],
            'warning' => ['bg' => '#fff3cd', 'border' => '#ffeaa7', 'text' => '#856404'],
            'info' => ['bg' => '#d1ecf1', 'border' => '#bee5eb', 'text' => '#0c5460']
        ];
        
        $color = $colors[$type] ?? $colors['info'];
        
        $html .= '<div class="flash-message flash-' . htmlspecialchars($type) . '" style="
            background-color: ' . $color['bg'] . ';
            border: 1px solid ' . $color['border'] . ';
            color: ' . $color['text'] . ';
            padding: 12px 20px;
            margin-bottom: 10px;
            border-radius: 5px;
            font-family: sans-serif;
            display: flex;
            align-items: center;
            justify-content: space-between;
        ">';
        
        $html .= '<span>' . $message . '</span>';
        
        if ($auto_dismiss) {
            $html .= '<button onclick="this.parentElement.remove()" style="
                background: none;
                border: none;
                color: ' . $color['text'] . ';
                font-size: 20px;
                cursor: pointer;
                padding: 0;
                margin-left: 15px;
                opacity: 0.7;
            ">&times;</button>';
        }
        
        $html .= '</div>';
    }
    
    $html .= '</div>';
    
    if ($auto_dismiss) {
        $html .= '<script>
            setTimeout(function() {
                var messages = document.querySelectorAll(".flash-message");
                messages.forEach(function(msg) {
                    msg.style.transition = "opacity 0.5s";
                    msg.style.opacity = "0";
                    setTimeout(function() { msg.remove(); }, 500);
                });
            }, 5000);
        </script>';
    }
    
    return $html;
}
function redirect_with_flash($url, $message, $type = 'info') {
    set_flash_message($message, $type);
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");
    header("Location: " . $url, true, 303);
    exit;
}
function redirect_with_success($url, $message) {
    redirect_with_flash($url, $message, 'success');
}
function redirect_with_error($url, $message) {
    redirect_with_flash($url, $message, 'error');
}
function redirect_with_errors($url, $errors) {
    set_flash_errors($errors);
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");
    header("Location: " . $url, true, 303);
    exit;
}
?>

