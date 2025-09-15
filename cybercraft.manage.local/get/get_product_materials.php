<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);
$host = "localhost";
$db_user = "root";
$db_password = "TheBorsom1901";
$db_name = "cybercraft";

$conn = new mysqli($host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    $error = "Ошибка подключения: " . $conn->connect_error;
    error_log($error); // Логируем ошибку
    die(json_encode(['error' => $error]));
}

$productID = $_GET['product_id'] ?? null;
error_log("productID: " . $productID); // Логируем productID

if (!$productID) {
    $error = "Не указан ProductID.";
    error_log($error); // Логируем ошибку
    echo json_encode(['error' => $error]);
    exit;
}

$sql_product_materials = "SELECT materials.id, materials.name, product_materials.consumption_rate
                          FROM product_materials
                          JOIN materials ON product_materials.material_id = materials.id
                          WHERE product_materials.product_id = ?";
$stmt_product_materials = $conn->prepare($sql_product_materials);
if (!$stmt_product_materials) {
    $error = "Ошибка prepare: " . $conn->error;
    error_log($error); // Логируем ошибку
    die(json_encode(['error' => $error]));
}

$stmt_product_materials->bind_param("i", $productID);
if (!$stmt_product_materials->execute()) {
    $error = "Ошибка execute: " . $stmt_product_materials->error;
    error_log($error); // Логируем ошибку
    die(json_encode(['error' => $error]));
}

$result_product_materials = $stmt_product_materials->get_result();

$materials = [];
while ($row = $result_product_materials->fetch_assoc()) {
    $materials[] = $row;
}

echo json_encode($materials);
?>
