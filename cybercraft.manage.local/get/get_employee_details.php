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

// Получаем ID пользователя из GET-запроса
$userId = $_GET['user_id'] ?? null;

// Проверяем, что ID пользователя передан
if (!$userId) {
    die(json_encode(['success' => false, 'error' => "Не передан ID пользователя."]));
}

// Получаем данные о сотруднике из базы данных
$sql_user = "SELECT Name, Surname, MiddleName, PhoneNumber, EMail FROM user WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $userId);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user = $result_user->fetch_assoc();

echo json_encode($user);

$conn->close();
?>
