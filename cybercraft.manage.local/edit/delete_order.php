<?php
session_start();

header('Content-Type: application/json'); // Обязательно!

$host = "localhost";
$db_user = "root";
$db_password = "TheBorsom1901";
$db_name = "cybercraft";

$conn = new mysqli($host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'error' => "Ошибка подключения: " . $conn->connect_error]));
}

// Получаем данные из POST-запроса
$productId = $_POST['product_id'] ?? null;
$clientId = $_POST['client_id'] ?? null;
$orderNumber = $_POST['order_number'] ?? null;

// Проверяем, что все необходимые данные были переданы
if (!$productId || !$clientId || !$orderNumber) {
    die(json_encode(['success' => false, 'error' => "Не переданы все необходимые параметры."]));
}

// Начинаем транзакцию
$conn->begin_transaction();

try {
    // 1. Удаляем записи из order_history
    $sql_delete_history = "DELETE FROM order_history WHERE ProductID = ? AND ClientID = ?";
    $stmt_delete_history = $conn->prepare($sql_delete_history);
    $stmt_delete_history->bind_param("ii", $productId, $clientId);
    $stmt_delete_history->execute();

    // 2. Удаляем заказ из таблицы order
    $sql_delete_order = "DELETE FROM `order` WHERE ProductID = ? AND ClientID = ?";
    $stmt_delete_order = $conn->prepare($sql_delete_order);
    $stmt_delete_order->bind_param("ii", $productId, $clientId);
    $stmt_delete_order->execute();

    // 3. Проверяем, есть ли у клиента другие заказы
    $sql_check_orders = "SELECT COUNT(*) FROM `order` WHERE ClientID = ?";
    $stmt_check_orders = $conn->prepare($sql_check_orders);
    $stmt_check_orders->bind_param("i", $clientId);
    $stmt_check_orders->execute();
    $result = $stmt_check_orders->get_result();
    $orderCount = $result->fetch_row()[0];

    // 4. Удаляем клиента, если это его единственный заказ
    if ($orderCount == 0) {
        $sql_delete_client = "DELETE FROM client WHERE ClientID = ?";
        $stmt_delete_client = $conn->prepare($sql_delete_client);
        $stmt_delete_client->bind_param("i", $clientId);
        $stmt_delete_client->execute();
    }

    // Подтверждаем транзакцию
    $conn->commit();

    echo json_encode(['success' => true, 'message' => "Заказ успешно удален."]);

} catch (Exception $e) {
    // Откатываем транзакцию в случае ошибки
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => "Ошибка при удалении заказа: " . $e->getMessage()]);
}

$conn->close();
?>
