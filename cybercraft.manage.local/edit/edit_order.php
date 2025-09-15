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

// Получаем данные из POST-запроса
$productId = $_POST['product_id'] ?? null;
$clientId = $_POST['client_id'] ?? null;
$orderNumber = $_POST['order_number'] ?? null;

$clientSurname = $_POST['client_surname'] ?? null;
$clientName = $_POST['client_name'] ?? null;
$phoneNumber = $_POST['phone_number'] ?? null;
$email = $_POST['email'] ?? null;
$productName = $_POST['product_name'] ?? null;
$productType = $_POST['product_type'] ?? null;
$quantity = $_POST['quantity'] ?? null;
$targetDate = $_POST['target_date'] ?? null;

// Проверяем, что все необходимые данные были переданы
if (!$productId || !$clientId || !$orderNumber || !$clientSurname || !$clientName || !$phoneNumber || !$email || !$productName || !$productType || !$quantity || !$targetDate) {
    die(json_encode(['success' => false, 'error' => "Не переданы все необходимые параметры."]));
}

// Обновляем данные в таблице client
$sql_update_client = "UPDATE client SET ClientSurname = ?, ClientName = ?, PhoneNumber = ?, EMail = ? WHERE ClientID = ?";
$stmt_update_client = $conn->prepare($sql_update_client);
$stmt_update_client->bind_param("ssssi", $clientSurname, $clientName, $phoneNumber, $email, $clientId);

if ($stmt_update_client->execute()) {
    // Обновляем данные в таблице order
    $sql_update_order = "UPDATE `order` SET Quantity = ?, TargetDate = ? WHERE ProductID = ? AND ClientID = ?";
    $stmt_update_order = $conn->prepare($sql_update_order);
    $stmt_update_order->bind_param("isii", $quantity, $targetDate, $productId, $clientId);

    if ($stmt_update_order->execute()) {
        // Обновляем данные в таблице product
        $sql_update_product = "UPDATE product SET ProductName = ?, ProductType = ? WHERE ProductID = ?";
        $stmt_update_product = $conn->prepare($sql_update_product);
        $stmt_update_product->bind_param("ssi", $productName, $productType, $productId);

        if ($stmt_update_product->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => "Ошибка при обновлении продукта: " . $stmt_update_product->error]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => "Ошибка при обновлении заказа: " . $stmt_update_order->error]);
    }
} else {
    echo json_encode(['success' => false, 'error' => "Ошибка при обновлении клиента: " . $stmt_update_client->error]);
}

$conn->close();
?>
