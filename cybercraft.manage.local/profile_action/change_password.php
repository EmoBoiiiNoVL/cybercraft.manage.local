<?php
session_start();

// Данные для подключения к базе данных
$host = "localhost";
$db_user = "root"; // Замени на свое имя пользователя
$db_password = "TheBorsom1901"; // Замени на свой пароль
$db_name = "cybercraft"; // Замени на имя своей базы данных


// Устанавливаем соединение с базой данных
$conn = new mysqli($host, $db_user, $db_password, $db_name);

// Проверяем соединение
if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}


if (isset($_POST['newPassword'])) {
    $newPassword = $_POST['newPassword'];
    $userId = $_SESSION['users_id'];

    // Валидация пароля (можно добавить дополнительные проверки, например, на минимальную длину)

    // Хэшируем пароль
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

    // Подготавливаем и выполняем SQL запрос
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $hashedPassword, $userId);


    if ($stmt->execute()) {
        // Пароль успешно изменен
        http_response_code(200); // Отправляем код 200 OK
        echo json_encode(['success' => 'Пароль успешно изменен.']); // Отправляем сообщение об успехе

    } else {
        // Ошибка при изменении пароля
        http_response_code(500); // Отправляем код 500 Internal Server Error
        echo json_encode(['error' => 'Ошибка при изменении пароля в базе данных.']);  // Отправляем сообщение об ошибке
    }

    $stmt->close();
}


// Закрываем соединение с базой данных
$conn->close();
?>