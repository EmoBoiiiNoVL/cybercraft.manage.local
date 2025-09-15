<?php
session_start();

$host = "localhost";
$db_user = "root";
$db_password = "TheBorsom1901";
$db_name = "cybercraft";

$conn = new mysqli($host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}

// Обработка данных формы
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $productName = $_POST['ProductName'];
    $productType = $_POST['ProductType'];
    $franchise = $_POST['franchise'];
    $description = $_POST['Description'];

    // Добавляем продукт в таблицу product
    $sql_insert_product = "INSERT INTO product (ProductName, ProductType, franchise, Description) VALUES (?, ?, ?, ?)";
    $stmt_insert_product = $conn->prepare($sql_insert_product);
    $stmt_insert_product->bind_param("ssss", $productName, $productType, $franchise, $description);

    if ($stmt_insert_product->execute()) {
        $product_id = $conn->insert_id; // Получаем ID добавленного продукта

        // Обрабатываем данные о материалах
        $material_ids = $_POST['material_id'];
        $consumption_rates = $_POST['consumption_rate'];

        // Проходим по массиву материалов и добавляем данные в product_materials
        for ($i = 0; $i < count($material_ids); $i++) {
            $material_id = $material_ids[$i];
            $consumption_rate = $consumption_rates[$i];

            $sql_insert_product_material = "INSERT INTO product_materials (product_id, material_id, consumption_rate) VALUES (?, ?, ?)";
            $stmt_insert_product_material = $conn->prepare($sql_insert_product_material);
            $stmt_insert_product_material->bind_param("iid", $product_id, $material_id, $consumption_rate);

            $stmt_insert_product_material->execute();
        }

        echo "<script>alert('Продукт успешно добавлен!'); window.location.href='ProductManagement.php';</script>";
    } else {
        echo "<script>alert('Ошибка при добавлении продукта: " . $conn->error . "');</script>";
    }
}

$conn->close();
?>
