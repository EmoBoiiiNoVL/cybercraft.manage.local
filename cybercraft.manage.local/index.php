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

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username']; // Объявляем $username здесь
    $password = $_POST['password'];

    $username = trim($username);

    $stmt = $conn->prepare("SELECT id, password, role, Name FROM user WHERE username = ?");
    $stmt->bind_param("s", $username);

    //var_dump($username);  // Выводим $username здесь

    $stmt->execute();

    //echo $conn->error; // Выводим ошибки MySQL, если есть

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        $hashed_password = $row['password'];

        if (password_verify($password, $hashed_password)) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_role'] = $row['role'];
            $_SESSION['user_name'] = $row['Name'];
            $_SESSION['username'] = $username;
            header("Location: dashboard.php");
            exit();
        } else {
            $error_message = "Неверный пароль.";
        }
    } else {
        $error_message = "Пользователь с таким именем не найден.";
    }


    $stmt->close(); // Закрываем $stmt *ПОСЛЕ* получения результата
}


$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Авторизация</title>
    <link rel="stylesheet" href="styles/general.css">
    <link rel="stylesheet" href="styles/auth.css"></head> <body>
<div class="header">
    <img src="Logo/logo2.png" alt="Logo" class="logo">
</div>
<div class="auth-container">
    <div class="login-box">
    <h1>Авторизация</h1>
    <?php if ($error_message): ?>
        <p class="error"><?php echo $error_message; ?></p>
    <?php endif; ?>
    <form method="post">
        <label for="username">Логин:</label>
        <input type="text" name="username" id="username" required><br><br>

        <label for="password">Пароль:</label>
        <input type="password" name="password" id="password" required><br><br>

        <input type="submit" value="Войти">
    </form>
        <p>Еще не зарегистрированы? <a href="registration.php">Зарегистрироваться</a></p>
    </div>
</div>

<div class="footer">
</div>
</body>
</html>