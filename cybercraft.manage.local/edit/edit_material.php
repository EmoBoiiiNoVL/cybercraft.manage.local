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
    $id = $_POST['id'];
    $name = $_POST['name'];
    $unit = $_POST['unit'];
    $stock_quantity = $_POST['stock_quantity'];
    $receipt_date = $_POST['receipt_date']; // Получаем дату

    $stmt = $conn->prepare("UPDATE materials SET name = ?, unit = ?, stock_quantity = ?, receipt_date = ? WHERE id = ?");
    $stmt->bind_param("ssdsi", $name, $unit, $stock_quantity, $receipt_date, $id);

    if ($stmt->execute()) {
        $response = ['success' => true, 'message' => "Материал успешно обновлен!"];
    } else {
        $response = ['success' => false, 'error' => "Ошибка при обновлении материала: " . $stmt->error];
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    $conn->close();
    exit;
}
?>
