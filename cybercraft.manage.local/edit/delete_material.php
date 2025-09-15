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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['id'];

    $stmt = $conn->prepare("DELETE FROM materials WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $response = ['success' => true, 'message' => "Материал успешно удален!"];
    } else {
        $response = ['success' => false, 'error' => "Ошибка при удалении материала: " . $stmt->error];
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    $conn->close();
    exit;
}
?>
