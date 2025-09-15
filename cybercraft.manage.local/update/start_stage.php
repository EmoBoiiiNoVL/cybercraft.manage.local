<?php
header('Content-Type: application/json');
session_start();

$host = "localhost";
$db_user = "root";
$db_password = "TheBorsom1901";
$db_name = "cybercraft";

$conn = new mysqli($host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => "Ошибка подключения: " . $conn->connect_error]);
    exit();
}

$productID = $_POST['product_id'] ?? null;
$clientID = $_POST['client_id'] ?? null;
$stageID = $_POST['stage_id'] ?? null;

if (empty($productID) || empty($clientID) || empty($stageID)) {
    echo json_encode(['success' => false, 'error' => "Не переданы все необходимые параметры."]);
    exit();
}

if (!is_numeric($productID) || !is_numeric($clientID) || !is_numeric($stageID)) {
    echo json_encode(['success' => false, 'error' => "product_id, client_id и stage_id должны быть числами."]);
    exit();
}

$sql = "INSERT INTO order_history (ProductID, ClientID, StageID) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(['success' => false, 'error' => "Ошибка подготовки запроса: " . $conn->error]);
    exit();
}

$stmt->bind_param("iii", $productID, $clientID, $stageID);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    error_log("Ошибка SQL: " . $sql . " - " . $stmt->error);
    echo json_encode(['success' => false, 'error' => "Ошибка при добавлении записи в историю: " . $stmt->error]);
}

$conn->close();
?>
