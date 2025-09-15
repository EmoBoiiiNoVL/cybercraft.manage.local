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

error_log("finish_stage.php: productID = " . $productID . ", clientID = " . $clientID . ", stageID = " . $stageID);

if (empty($productID) || empty($clientID) || empty($stageID)) {
    echo json_encode(['success' => false, 'error' => "Не переданы все необходимые параметры."]);
    exit();
}

if (!is_numeric($productID) || !is_numeric($clientID) || !is_numeric($stageID)) {
    echo json_encode(['success' => false, 'error' => "product_id, client_id и stage_id должны быть числами."]);
    exit();
}

// 1. Получаем StageName из production_stage
$sql_get_stage_name = "SELECT StageName FROM production_stage WHERE StageID = ?";
$stmt_get_stage_name = $conn->prepare($sql_get_stage_name);
if (!$stmt_get_stage_name) {
    echo json_encode(['success' => false, 'error' => "Ошибка подготовки запроса StageName: " . $conn->error]);
    exit();
}
$stmt_get_stage_name->bind_param("i", $stageID);
$stmt_get_stage_name->execute();
$result_get_stage_name = $stmt_get_stage_name->get_result();

if ($result_get_stage_name->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => "Не найден StageName для StageID: " . $stageID]);
    exit();
}

$row_stage_name = $result_get_stage_name->fetch_assoc();
$newStage = $row_stage_name['StageName'];

// Вставляем запись в историю изменений
$sql = "INSERT INTO order_history (ProductID, ClientID, StageID) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(['success' => false, 'error' => "Ошибка подготовки запроса: " . $conn->error]);
    exit();
}

$stmt->bind_param("iii", $productID, $clientID, $stageID);

if ($stmt->execute()) {
    // Если это этап "Товар упакован", обновляем статус заказа
    if ($stageID == 6) {
        $sql_update_order = "UPDATE `order` SET OrderStatus = 'Завершено' WHERE ProductID = ? AND ClientID = ?";
        $stmt_update_order = $conn->prepare($sql_update_order);

        if (!$stmt_update_order) {
            echo json_encode(['success' => false, 'error' => "Ошибка подготовки запроса обновления заказа: " . $conn->error]);
            exit();
        }

        $stmt_update_order->bind_param("ii", $productID, $clientID);

        if ($stmt_update_order->execute()) {
            $response = ['success' => true, 'message' => 'Этап завершен, статус заказа обновлен.', 'new_stage' => $newStage];
        } else {
            error_log("Ошибка SQL: " . $sql_update_order . " - " . $stmt_update_order->error);
            $response = ['success' => true, 'message' => 'Этап завершен, но не удалось обновить статус заказа: ' . $stmt_update_order->error, 'new_stage' => $newStage];
        }
        $stmt_update_order->close();
    } else {
        $response = ['success' => true, 'new_stage' => $newStage];
    }
} else {
    error_log("Ошибка SQL: " . $sql . " - " . $stmt->error);
    $response = ['success' => false, 'error' => "Ошибка при добавлении записи в историю: " . $stmt->error];
}

$stmt->close();
$conn->close();

echo json_encode($response);
exit();
?>
