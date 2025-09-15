<?php

session_start();

$host = "localhost"; // Хост базы данных
$db_user = "root"; // Имя пользователя базы данных
$db_password = "TheBorsom1901"; // Пароль базы данных
$db_name = "cybercraft"; // Имя базы данных


$conn = new mysqli($host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}

$registration_error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = isset($_POST['username']) ? $_POST['username'] : ""; // Используем isset()
    $password = isset($_POST['password']) ? $_POST['password'] : "";
    $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : "";
    $role = isset($_POST['role']) ? $_POST['role'] : "default_role"; // Устанавливаем значение по умолчанию


    $username = trim($username);
    $username = $_POST['username'];
    $password = $_POST['password'];
    $name = $_POST['Name'];
    $surname = $_POST['Surname'];
    $middleName = $_POST['MiddleName'];
    $phoneNumber = $_POST['PhoneNumber'];
    $email = $_POST['EMail'];
    $confirmPassword = $_POST['confirm_password']; // Получаем подтверждение пароля
    $role = $_POST['role'];
    $username = trim($username);

    // Валидация
    if ($password !== $confirmPassword) {
        $registration_error = "Пароли не совпадают.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);


        $stmt = $conn->prepare("INSERT INTO user (username, password, role, Name, Surname, MiddleName, PhoneNumber, EMail) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $username, $hashed_password, $role, $name, $surname, $middleName, $phoneNumber, $email);

        if ($stmt->execute()) {
            // Регистрация успешна, можно перенаправить пользователя на другую страницу
            header("Location: index.php"); // Например, на страницу входа
            exit();
        } else {
            // Обработка ошибок MySQL (дублирование имени пользователя и т.д.)
            if ($conn->errno === 1062) { // Код ошибки 1062 - Duplicate entry
                $registration_error = "Пользователь с таким именем уже существует.";
            } else {
                $registration_error = "Ошибка при регистрации: " . $stmt->error;
            }
        }
    }
        $stmt->close();

}

$conn->close();


$roles = ["Управляющий", "Отливка", "Покраска", "Сборка", "Кладовщик"]; // Доступные роли

?>

<!DOCTYPE html>
<html>
<head>
    <title>Регистрация</title>
    <link rel="stylesheet" href="styles/general.css"> <!— ИЗМЕНЕНО -->
    <link rel="stylesheet" href="styles/auth.css"> <!— ДОБАВЛЕНО -->
<body>

<div class="auth-container">
    <div class="login-box">
        <h1>Регистрация</h1>

        <?php if ($registration_error): ?>
            <p style="color: red;"><?php echo $registration_error; ?></p>
        <?php endif; ?>

        <form method="post">
            <label for="username">Логин:</label>
            <input type="text" name="username" id="username" placeholder="Логин" required><br><br>

            <label for="Surname">Фамилия:</label>
            <input type="text" name="Surname" id="Surname" placeholder="Фамилия" required><br><br>

            <label for="Name">Имя:</label>
            <input type="text" name="Name" id="Name" placeholder="Имя" required><br><br>

            <label for="MiddleName">Отчество:</label>
            <input type="text" name="MiddleName" id="MiddleName" placeholder="Отчество"><br><br>

            <label for="PhoneNumber">Номер телефона:</label>
            <input type="tel" name="PhoneNumber" id="PhoneNumber" placeholder="+7 (___) ___-__-__" required><br><br>

            <label for="EMail">Электронная почта:</label>
            <input type="email" name="EMail" id="EMail" placeholder="Email" required><br><br>

            <label for="password">Пароль:</label>
            <input type="password" name="password" id="password" placeholder="Пароль" required><br><br>

            <label for="confirm_password">Повторите пароль:</label>
            <input type="password" name="confirm_password" id="confirm_password" placeholder="Подтвердите пароль" required><br><br>

            <label for="role">Роль:</label>
            <select name="role" id="role" required>
                <?php foreach ($roles as $role): ?>
                    <option value="<?php echo $role; ?>"><?php echo $role; ?></option>
                <?php endforeach; ?>
            </select><br><br>

            <input type="submit" value="Зарегистрироваться">
        </form>
    </div>
</div>

</body>
</html>
