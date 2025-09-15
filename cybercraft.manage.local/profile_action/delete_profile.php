<?php
session_start();

// Данные для подключения к базе данных
$host = "localhost";
$db_user = "root";  // Замени на свои данные
$db_password = "TheBorsom1901"; // Замени на свои данные
$db_name = "cybercraft"; // Замени на свои данные

// Соединение с базой данных
$conn = new mysqli($host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}

if (isset($_POST['action']) && $_POST['action'] === 'delete_profile') {
    $user_id = $_SESSION['users_id'];


    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
        // Успешное удаление
        session_destroy(); // Уничтожаем сессию
        http_response_code(200); // OK
        echo json_encode(['success' => 'Профиль успешно удален.']);
    } else {
        // Ошибка при удалении
        http_response_code(500); // Internal Server Error
        echo json_encode(['error' => 'Ошибка при удалении профиля из базы данных: ' . $conn->error]);
    }

    $stmt->close();
}

$conn->close();
?>
