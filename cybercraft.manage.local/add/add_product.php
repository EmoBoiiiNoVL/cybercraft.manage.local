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

// Проверьте, были ли отправлены данные формы
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Получаем данные из формы
    $productName = $_POST['ProductName'];
    $description = $_POST['Description'];
    $productType = $_POST['ProductType'];
    $franchise = $_POST['franchise'];

    // Подготовьте SQL-запрос для вставки продукта
    $sql_insert_product = "INSERT INTO product (ProductName, Description, ProductType, franchise) VALUES (?, ?, ?, ?)";
    $stmt_insert_product = $conn->prepare($sql_insert_product);
    $stmt_insert_product->bind_param("ssss", $productName, $description, $productType, $franchise);

    // Выполните запрос для вставки продукта
    if ($stmt_insert_product->execute()) {
        $product_id = $conn->insert_id; // Получаем ID добавленного продукта

        // Обрабатываем данные о материалах
        if (isset($_POST['material_id']) && isset($_POST['consumption_rate'])) {
            $material_ids = $_POST['material_id'];
            $consumption_rates = $_POST['consumption_rate'];

            // Проходим по массиву материалов и добавляем данные в product_materials
            for ($i = 0; $i < count($material_ids); $i++) {
                $material_id = $material_ids[$i];
                $consumption_rate = $consumption_rates[$i];

                // Подготовьте SQL-запрос для вставки данных о материалах
                $sql_insert_product_material = "INSERT INTO product_materials (product_id, material_id, consumption_rate) VALUES (?, ?, ?)";
                $stmt_insert_product_material = $conn->prepare($sql_insert_product_material);
                $stmt_insert_product_material->bind_param("iid", $product_id, $material_id, $consumption_rate);

                // Выполните запрос для вставки данных о материалах
                if (!$stmt_insert_product_material->execute()) {
                    $response = ['success' => false, 'error' => "Ошибка при добавлении данных о материале: " . $stmt_insert_product_material->error];
                    header('Content-Type: application/json');
                    echo json_encode($response);
                    $conn->close();
                    exit; // Важно: завершаем выполнение скрипта при ошибке
                }
            }
        }

        // Если все успешно, отправьте JSON-ответ об успехе
        $response = ['success' => true, 'message' => "Продукт успешно добавлен!"];
    } else {
        // Произошла ошибка при выполнении запроса для вставки продукта
        $response = ['success' => false, 'error' => "Ошибка при добавлении продукта: " . $stmt_insert_product->error];
    }

    // Отправьте JSON-ответ
    header('Content-Type: application/json');
    echo json_encode($response);

    // Закройте соединение с базой данных
    $conn->close();
    exit;
}
?>