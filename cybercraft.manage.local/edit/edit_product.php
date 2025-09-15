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
$productName = $_POST['product_name'] ?? null;
$productType = $_POST['product_type'] ?? null;
$franchise = $_POST['franchise'] ?? null;
$description = $_POST['description'] ?? null;
$materialsData = $_POST['materials'] ?? null;

// Проверяем, что все необходимые данные были переданы
if (!$productId || !$productName || !$productType || !$franchise || !$description || !$materialsData) {
    die(json_encode(['success' => false, 'error' => "Не переданы все необходимые параметры."]));
}

// Декодируем JSON-строку с данными о материалах
$materials = json_decode($materialsData, true);

// Начинаем транзакцию
$conn->begin_transaction();

try {
    // 1. Обновляем данные в таблице product
    $sql_update_product = "UPDATE product SET ProductName = ?, ProductType = ?, franchise = ?, Description = ? WHERE ProductID = ?";
    $stmt_update_product = $conn->prepare($sql_update_product);
    $stmt_update_product->bind_param("ssssi", $productName, $productType, $franchise, $description, $productId);
    $stmt_update_product->execute();

    // 2. Удаляем существующие данные о материалах для данного продукта
    $sql_delete_materials = "DELETE FROM product_materials WHERE product_id = ?";
    $stmt_delete_materials = $conn->prepare($sql_delete_materials);
    $stmt_delete_materials->bind_param("i", $productId);
    $stmt_delete_materials->execute();

    // 3. Добавляем новые данные о материалах
    foreach ($materials as $material) {
        $materialId = $material['material_id'];
        $consumptionRate = $material['consumption_rate'];

        $sql_insert_material = "INSERT INTO product_materials (product_id, material_id, consumption_rate) VALUES (?, ?, ?)";
        $stmt_insert_material = $conn->prepare($sql_insert_material);
        $stmt_insert_material->bind_param("iid", $productId, $materialId, $consumptionRate);
        $stmt_insert_material->execute();
    }

    // Подтверждаем транзакцию
    $conn->commit();

    echo json_encode(['success' => true, 'message' => "Продукт успешно обновлен."]);

} catch (Exception $e) {
    // Откатываем транзакцию в случае ошибки
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => "Ошибка при обновлении продукта: " . $e->getMessage()]);
}

$conn->close();
?>
