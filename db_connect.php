<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "atp_project";
date_default_timezone_set('Europe/Kiev');
mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error);
    die("Сервіс тимчасово недоступний. Перевірте налаштування бази даних.");
}
$conn->set_charset("utf8mb4");
?>