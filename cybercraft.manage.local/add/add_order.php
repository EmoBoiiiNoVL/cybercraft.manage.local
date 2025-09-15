<?php
session_start();

error_log("add_order.php: START");

$host = "localhost";
$db_user = "root";
$db_password = "TheBorsom1901";
$db_name = "cybercraft";

$conn = new mysqli($host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'error' => "Ошибка подключения: " . $conn->connect_error]));
}

error_log("add_order.php: Подключение к базе данных успешно.");

// Получаем данные из POST-запроса
$clientSurname = $_POST['clientSurname'] ?? null;
$clientName = $_POST['clientName'] ?? null;
$phoneNumber = $_POST['PhoneNumber'] ?? null;
$email = $_POST['Email'] ?? null;
$productName = $_POST['productName'] ?? null;
$quantity = $_POST['quantity'] ?? null;
$targetDate = $_POST['targetDate'] ?? null; // Получаем плановую дату выполнения

error_log("add_order.php: Данные из POST: " . print_r($_POST, true));

// Проверяем, что все необходимые данные были переданы
if (!$clientSurname || !$clientName || !$phoneNumber || !$email || !$productName || !$quantity || !$targetDate) {
    die(json_encode(['success' => false, 'error' => "Не переданы все необходимые параметры."]));
}

// Проверяем, является ли $targetDate корректной датой
try {
    $targetDateObj = new DateTime($targetDate);
    $formattedTargetDate = $targetDateObj->format('Y-m-d'); // Форматируем в формат YYYY-MM-DD
} catch (Exception $e) {
    die(json_encode(['success' => false, 'error' => "Некорректный формат плановой даты выполнения. Используйте формат YYYY-MM-DD."]));
}

// 1. Проверяем, существует ли клиент с указанными данными
$sql_check_client = "SELECT ClientID FROM client WHERE ClientSurname = ? AND ClientName = ? AND PhoneNumber = ? AND EMail = ?";
$stmt_check_client = $conn->prepare($sql_check_client);
$stmt_check_client->bind_param("ssss", $clientSurname, $clientName, $phoneNumber, $email);
$stmt_check_client->execute();
$result_check_client = $stmt_check_client->get_result();

if ($result_check_client->num_rows > 0) {
    // Клиент существует, получаем его ID
    $row_client = $result_check_client->fetch_assoc();
    $clientID = $row_client['ClientID'];
    error_log("add_order.php: Клиент существует, ClientID: " . $clientID);
} else {
    // Клиент не существует, добавляем его
    $sql_add_client = "INSERT INTO client (ClientSurname, ClientName, PhoneNumber, EMail) VALUES (?, ?, ?, ?)";
    $stmt_add_client = $conn->prepare($sql_add_client);
    $stmt_add_client->bind_param("ssss", $clientSurname, $clientName, $phoneNumber, $email);

    if ($stmt_add_client->execute()) {
        $clientID = $conn->insert_id;
        error_log("add_order.php: Клиент добавлен, ClientID: " . $clientID);
    } else {
        $error = "Ошибка при добавлении клиента: " . $stmt_add_client->error;
        error_log("add_order.php: " . $error);
        die(json_encode(['success' => false, 'error' => $error]));
    }
}

// 2. Получаем ID продукта по названию продукта
$sql_get_product_id = "SELECT ProductID FROM product WHERE ProductName = ?";
$stmt_get_product_id = $conn->prepare($sql_get_product_id);
$stmt_get_product_id->bind_param("s", $productName);
$stmt_get_product_id->execute();
$result_get_product_id = $stmt_get_product_id->get_result();

if ($result_get_product_id->num_rows > 0) {
    $row_product = $result_get_product_id->fetch_assoc();
    $productID = $row_product['ProductID'];
    error_log("add_order.php: ProductID: " . $productID);
} else {
    $error = "Продукт с названием \"$productName\" не найден.";
    error_log("add_order.php: " . $error);
    die(json_encode(['success' => false, 'error' => $error]));
}

// 3. Добавляем заказ
$sql_add_order = "INSERT INTO `order` (ClientID, ProductID, OrderDate, TargetDate, OrderStatus, Quantity) VALUES (?, ?, NOW(), ?, 'Не завершено', ?)";
$stmt_add_order = $conn->prepare($sql_add_order);

if (!$stmt_add_order) {
    $error = "Ошибка при подготовке запроса добавления заказа: " . $conn->error;
    error_log("add_order.php: " . $error);
    die(json_encode(['success' => false, 'error' => $error]));
}

$stmt_add_order->bind_param("iisi", $clientID, $productID, $formattedTargetDate, $quantity);

if ($stmt_add_order->execute()) {
    error_log("add_order.php: Заказ добавлен успешно.");
    echo json_encode(['success' => true]);
} else {
    $error = "Ошибка при добавлении заказа: " . $stmt_add_order->error;
    error_log("add_order.php: " . $error);
    echo json_encode(['success' => false, 'error' => $error]);
}

$conn->close();
error_log("add_order.php: END");
?>
