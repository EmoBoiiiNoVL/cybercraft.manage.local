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
$userId = $_POST['user_id'] ?? null;
$newRole = $_POST['new_role'] ?? null;

// Проверяем, что все необходимые данные были переданы
if (!$userId || !$newRole) {
    die(json_encode(['success' => false, 'error' => "Не переданы все необходимые параметры."]));
}

// Обновляем роль пользователя в базе данных
$sql_update_user = "UPDATE user SET role = ? WHERE id = ?";
$stmt_update_user = $conn->prepare($sql_update_user);
$stmt_update_user->bind_param("si", $newRole, $userId);

if ($stmt_update_user->execute()) {
    echo json_encode(['success' => true, 'message' => "Роль пользователя успешно обновлена."]);
} else {
    echo json_encode(['success' => false, 'error' => "Ошибка при обновлении роли пользователя: " . $stmt_update_user->error]);
}

$conn->close();
?>
