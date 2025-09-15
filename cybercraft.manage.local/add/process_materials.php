<?php
header('Content-Type: application/json');
session_start();

error_log("process_materials.php: START");

// 1. Подключение к базе данных
$host = "localhost";
$db_user = "root";
$db_password = "TheBorsom1901";
$db_name = "cybercraft";

$conn = new mysqli($host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    $error = "Ошибка подключения к базе данных: " . $conn->connect_error;
    error_log("process_materials.php: " . $error);
    echo json_encode(['success' => false, 'error' => $error]);
    exit();
}

error_log("process_materials.php: Подключение к базе данных успешно.");

$success = true;
$error_message = '';

// 2. Получение данных из POST-запроса
$productID = isset($_POST['productId']) ? intval($_POST['productId']) : 0;
$clientID = isset($_POST['clientId']) ? intval($_POST['clientId']) : 0; // Добавляем получение ClientID
$stageID = isset($_POST['stage_id']) ? intval($_POST['stage_id']) : 0; // Добавляем получение StageID
$materials = isset($_POST['materials']) ? $_POST['materials'] : [];

error_log("process_materials.php: ProductID: " . $productID);
error_log("process_materials.php: ClientID: " . $clientID);  // Добавляем логирование ClientID
error_log("process_materials.php: StageID: " . $stageID); // Добавляем логирование StageID
error_log("process_materials.php: Materials: " . print_r($materials, true));

//Проверяем что выбрали хотя бы 1 материал
if (empty($materials)) {
    $error = "Не указан ни один материал";
    error_log("process_materials.php: " . $error);
    echo json_encode(['success' => false, 'error' => $error]);
    exit();
}

//Проверяем что ProductID и ClientID не равны 0
if ($productID === 0 || $clientID === 0) {
    $error = "Некорректный ProductID или ClientID";
    error_log("process_materials.php: " . $error);
    echo json_encode(['success' => false, 'error' => $error]);
    exit();
}

// Проверяем существование ProductID и ClientID в базе данных
$sql_check_product = "SELECT ProductID FROM product WHERE ProductID = ?";
$stmt_check_product = $conn->prepare($sql_check_product);
$stmt_check_product->bind_param("i", $productID);
$stmt_check_product->execute();
$stmt_check_product->store_result();

$sql_check_client = "SELECT ClientID FROM client WHERE ClientID = ?";
$stmt_check_client = $conn->prepare($sql_check_client);
$stmt_check_client->bind_param("i", $clientID);
$stmt_check_client->execute();
$stmt_check_client->store_result();

if ($stmt_check_product->num_rows == 0 || $stmt_check_client->num_rows == 0) {
    $error = "ProductID или ClientID не существуют в базе данных.";
    error_log("process_materials.php: " . $error);
    echo json_encode(['success' => false, 'error' => $error]);
    exit();
}

error_log("process_materials.php: Данные прошли первичную проверку.");

foreach ($materials as $materialID) {
    // 4. Получаем consumption_rate из product_materials
    $sql_get_consumption_rate = "SELECT consumption_rate FROM product_materials WHERE product_id = ? AND material_id = ?";
    $stmt_get_consumption_rate = $conn->prepare($sql_get_consumption_rate);

    if (!$stmt_get_consumption_rate) {
        $error = "Некорректные данные. Ошибка подготовки запроса";
        error_log("process_materials.php: " . $error);
        echo json_encode(['success' => false, 'error' => $error]);
        exit();
    }
    $stmt_get_consumption_rate->bind_param("ii", $productID, $materialID);
    $stmt_get_consumption_rate->execute();
    $result_get_consumption_rate = $stmt_get_consumption_rate->get_result();

    if (!$result_get_consumption_rate) {
        $error = "Некорректные данные. Ошибка запроса";
        error_log("process_materials.php: " . $error);
        echo json_encode(['success' => false, 'error' => $error]);
        exit();
    }


    if ($result_get_consumption_rate->num_rows == 0) {
        $error = "Не найдена норма расхода для материала с ID " . $materialID;
        error_log("process_materials.php: " . $error);
        echo json_encode(['success' => false, 'error' => $error]);
        exit();
    }

    $row = $result_get_consumption_rate->fetch_assoc();
    $consumptionRate = (float)$row['consumption_rate'];
    error_log("process_materials.php: Cписания материала " . $materialID ." consumptionRate = ". $consumptionRate);

    // Обновляем количество материала на складе
    $sql_update_material = "UPDATE materials SET stock_quantity = stock_quantity - ? WHERE id = ?";
    $stmt_update_material = $conn->prepare($sql_update_material);

    if (!$stmt_update_material) {
        $error = "Некорректные данные. Не получилось подготовить запрос обновления";
        error_log("process_materials.php: " . $error);
        echo json_encode(['success' => false, 'error' => $error]);
        exit();
    }
    $stmt_update_material->bind_param("di", $consumptionRate, $materialID); // "d" для decimal, "i" для integer

    if (!$stmt_update_material->execute()) {
        $error = "Ошибка при обновлении материала с ID " . $materialID . ": " . $stmt_update_material->error;
        error_log("process_materials.php: " . $error);
        echo json_encode(['success' => false, 'error' => "Ошибка при обновлении материала с ID " . $materialID . ": " . $stmt_update_material->error]);
        exit();
    }

    // Добавляем запись о расходе материала в таблицу material_usage
    $sql_insert_usage = "INSERT INTO material_usage (product_id, client_id, material_id, quantity) VALUES (?, ?, ?, ?)";
    $stmt_insert_usage = $conn->prepare($sql_insert_usage);

    if (!$stmt_insert_usage) {
        $error = "Ошибка при подготовке запроса на добавление расхода материала: " . $conn->error;
        error_log("process_materials.php: " . $error);
        echo json_encode(['success' => false, 'error' => $error]);
        exit();
    }

    $stmt_insert_usage->bind_param("iiid", $productID, $clientID, $materialID, $consumptionRate); // "iiid" - int, int, int, decimal

    if ($stmt_insert_usage->execute()) {
        // Успешно добавлена запись о расходе материала
        error_log("Расход материала с ID " . $materialID . " успешно зарегистрирован.");
    } else {
        $error = "Ошибка при регистрации расхода материала с ID " . $materialID . ": " . $stmt_insert_usage->error;
        error_log("process_materials.php: " . $error);
        echo json_encode(['success' => false, 'error' => $error]);
        exit();
    }
}

// После успешного списания материалов:
$sql = "INSERT INTO order_history (ProductID, ClientID, StageID, ChangeDate) VALUES (?, ?, ?, NOW())";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    $error = "Ошибка при подготовке запроса на добавление этапа в историю заказов";
    error_log("process_materials.php: " . $error);
    echo json_encode(['success' => false, 'error' => $error]);
    exit();
}

$stmt->bind_param("iii", $productID, $clientID, $stageID);

if (!$stmt->execute()) {
    $error = "Ошибка при завершении этапа: " . $stmt->error;
    error_log("process_materials.php: " . $error);
    echo json_encode(['success' => false, 'error' => $error]);
    exit();
}

$response = ['success' => true, 'message' => 'Материалы успешно списаны и этап завершен!'];
error_log("process_materials.php: JSON Response: " . json_encode($response));
echo json_encode($response); // Возвращаем JSON-ответ
exit(); // Завершаем выполнение скрипта
?>
