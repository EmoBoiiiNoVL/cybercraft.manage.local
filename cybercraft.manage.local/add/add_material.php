<?php
session_start();

$host = "localhost";
$db_user = "root";
$db_password = "TheBorsom1901";
$db_name = "cybercraft";

$conn = new mysqli($host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'error' => "Ошибка подключения: " . $conn->connect_error]));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $unit = $_POST['unit'];
    $stock_quantity = $_POST['stock_quantity'];
    $receipt_date = $_POST['receipt_date']; // Получаем дату

    $stmt = $conn->prepare("INSERT INTO materials (name, unit, stock_quantity, receipt_date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssds", $name, $unit, $stock_quantity, $receipt_date);

    if ($stmt->execute()) {
        $response = ['success' => true, 'message' => "Материал успешно добавлен!"];
    } else {
        $response = ['success' => false, 'error' => "Ошибка при добавлении материала: " . $stmt->error];
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    $conn->close();
    exit;
}
?>
