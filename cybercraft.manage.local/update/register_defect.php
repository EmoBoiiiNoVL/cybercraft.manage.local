<?php
header('Content-Type: application/json');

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
$currentStageID = $_POST['current_stage_id'] ?? null;
$defectDescription = $_POST['defect_description'] ?? null;

if (empty($productID) || empty($clientID) || empty($defectDescription) || empty($currentStageID)) {
    echo json_encode(['success' => false, 'error' => "Не переданы все необходимые параметры."]);
    exit();
}

if (!is_numeric($productID) || !is_numeric($clientID) || !is_numeric($currentStageID)) {
    echo json_encode(['success' => false, 'error' => "product_id, client_id и current_stage_id должны быть числами."]);
    exit();
}

// Определяем StageID для исправления дефекта
$defectStageID = null;
switch ($currentStageID) {
    case '1': //Начало отливки
    case null: //Еще не начинали
        $defectStageID = 7; //Отливка (исправление дефекта)
        break;
    case '3': //Начало покраски
        $defectStageID = 8; //Покраска (исправление дефекта)
        break;
    case '5': //Начало сборки
        $defectStageID = 9; //Сборка (исправление дефекта)
        break;
    default:
        echo json_encode(['success' => false, 'error' => "Неизвестный этап производства."]);
        exit();
}

// Защита от SQL-инъекций:
$defectDescription = $conn->real_escape_string($defectDescription);

// 1. Вставляем запись в order_history
$sql_insert_history = "INSERT INTO order_history (ProductID, ClientID, StageID, DefectNote, DefectReason) VALUES (?, ?, ?, ?, ?)";
$stmt_insert_history = $conn->prepare($sql_insert_history);

if (!$stmt_insert_history) {
    echo json_encode(['success' => false, 'error' => "Ошибка подготовки запроса: " . $conn->error]);
    exit();
}

$stmt_insert_history->bind_param("iiis", $productID, $clientID, $defectStageID, $defectDescription);

if ($stmt_insert_history->execute()) {
    echo json_encode(['success' => true, 'message' => 'Дефект успешно зарегистрирован!']);
} else {
    error_log("Ошибка SQL: " . $sql_insert_history . " - " . $stmt_insert_history->error);
    echo json_encode(['success' => false, 'error' => "Ошибка при добавлении записи о дефекте: " . $stmt_insert_history->error]);
}

$conn->close();
?>
