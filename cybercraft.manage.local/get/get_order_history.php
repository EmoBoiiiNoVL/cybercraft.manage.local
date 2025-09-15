<?php
header('Content-Type: application/json');

$host = "localhost";
$db_user = "root";
$db_password = "TheBorsom1901";
$db_name = "cybercraft";

$conn = new mysqli($host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Ошибка подключения к базе данных']));
}

$productID = $_GET['product_id'] ?? null;
$clientID = $_GET['client_id'] ?? null;

if (!$productID || !$clientID) {
    die(json_encode(['error' => "Не переданы все необходимые параметры."]));
}

if (!is_numeric($productID) || !is_numeric($clientID)) {
    die(json_encode(['error' => "product_id и client_id должны быть числами."]));
}

$sql = "SELECT production_stage.StageName, order_history.ChangeDate, order_history.DefectNote
        FROM order_history
        JOIN production_stage ON order_history.StageID = production_stage.StageID
        WHERE order_history.ProductID = ? AND order_history.ClientID = ?
        ORDER BY order_history.ChangeDate";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die(json_encode(['error' => 'Ошибка подготовки запроса: ' . $conn->error]));
}
$stmt->bind_param("ii", $productID, $clientID);

if (!$stmt->execute()) {
    die(json_encode(['error' => 'Ошибка выполнения запроса: ' . $stmt->error]));
}

$result = $stmt->get_result();
if (!$result) {
    die(json_encode(['error' => 'Ошибка получения результата: ' . $stmt->error]));
}
$history = [];
while ($row = $result->fetch_assoc()) {
    // Форматируем дату
    $row['ChangeDate'] = date('d.m.Y, H:i:s', strtotime($row['ChangeDate']));
    $history[] = $row;
}

header('Content-Type: application/json');
echo json_encode($history);

$stmt->close();
$conn->close();
?>
