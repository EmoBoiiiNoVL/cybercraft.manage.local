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
$name = $_POST['name'] ?? null;
$surname = $_POST['surname'] ?? null;
$middleName = $_POST['middleName'] ?? null;
$phoneNumber = $_POST['phoneNumber'] ?? null;
$email = $_POST['email'] ?? null;

// Проверяем, что все необходимые данные были переданы
if (!$name || !$surname || !$phoneNumber || !$email) {
    die(json_encode(['success' => false, 'error' => "Не переданы все необходимые параметры."]));
}

// Получаем ID пользователя из сессии
$userId = $_SESSION['user_id'];

// Обновляем данные пользователя в базе данных
$sql_update_user = "UPDATE user SET Name = ?, Surname = ?, MiddleName = ?, PhoneNumber = ?, EMail = ? WHERE id = ?";
$stmt_update_user = $conn->prepare($sql_update_user);
$stmt_update_user->bind_param("sssssi", $name, $surname, $middleName, $phoneNumber, $email, $userId);

if ($stmt_update_user->execute()) {
    echo json_encode(['success' => true, 'message' => "Профиль успешно обновлен."]);
} else {
    echo json_encode(['success' => false, 'error' => "Ошибка при обновлении профиля: " . $stmt_update_user->error]);
}

$conn->close();
?>
