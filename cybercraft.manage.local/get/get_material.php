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

if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['id'])) {
    $id = $_GET['id'];

    $stmt = $conn->prepare("SELECT id, name, unit, stock_quantity, receipt_date FROM materials WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $material = $result->fetch_assoc();
        $response = ['success' => true, 'material' => $material];
    } else {
        $response = ['success' => false, 'error' => "Материал не найден"];
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    $conn->close();
    exit;
} else {
    $response = ['success' => false, 'error' => "Неверный запрос"];
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>
