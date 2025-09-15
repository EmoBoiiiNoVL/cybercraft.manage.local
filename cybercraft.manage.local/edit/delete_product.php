<?php
session_start();

header('Content-Type: application/json');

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

// Проверяем, что все необходимые данные были переданы
if (!$productId) {
    die(json_encode(['success' => false, 'error' => "Не передан ProductID."]));
}

// 1. Проверяем, есть ли активные заказы с данным продуктом
$sql_check_orders = "SELECT COUNT(*) FROM `order` WHERE ProductID = ?";
$stmt_check_orders = $conn->prepare($sql_check_orders);
$stmt_check_orders->bind_param("i", $productId);
$stmt_check_orders->execute();
$result = $stmt_check_orders->get_result();
$orderCount = $result->fetch_row()[0];

if ($orderCount > 0) {
    die(json_encode(['success' => false, 'error' => "Данное изделие нельзя удалить, пока в производстве есть активные заказы с данным изделием."]));
}

// 2. Если активных заказов нет, удаляем продукт
$sql_delete_product = "DELETE FROM product WHERE ProductID = ?";
$stmt_delete_product = $conn->prepare($sql_delete_product);
$stmt_delete_product->bind_param("i", $productId);

if ($stmt_delete_product->execute()) {
    echo json_encode(['success' => true, 'message' => "Продукт успешно удален."]);
} else {
    echo json_encode(['success' => false, 'error' => "Ошибка при удалении продукта: " . $stmt_delete_product->error]);
}

$conn->close();
?>
