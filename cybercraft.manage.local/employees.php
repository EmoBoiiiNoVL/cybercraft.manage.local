<?php
session_start();

$host = "localhost";
$db_user = "root";
$db_password = "TheBorsom1901";
$db_name = "cybercraft";

$conn = new mysqli($host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}

// Получение информации о пользователе (для профиля)
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT Name, Surname, MiddleName, PhoneNumber, EMail, role FROM user WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();

// Получаем список всех пользователей
$sql_users = "SELECT id, Name, Surname, MiddleName, role FROM user";
$result_users = $conn->query($sql_users);
$users = $result_users->fetch_all(MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Сотрудники</title>
    <link rel="stylesheet" href="styles/general.css">
    <link rel="stylesheet" href="styles/OrderManagement.css">
    <link rel="stylesheet" href="styles/profile.css">
    <link rel="stylesheet" href="styles/modal.css">
</head>
<body>

<div id="overlay"></div>

<div class="header">
    <img src="Logo/logo2.png" alt="Logo" class="logo">

    <!-- Группа ссылок слева -->
    <div class="header-links-left">
        <a href="dashboard.php" class="<?php if (basename($_SERVER['PHP_SELF']) == 'dashboard.php') echo 'active-link'; ?>">Главная</a>
        <a href="OrderManagement.php" class="<?php if (basename($_SERVER['PHP_SELF']) == 'OrderManagement.php') echo 'active-link'; ?>">Заказы</a>
        <a href="ProductManagement.php" class="<?php if (basename($_SERVER['PHP_SELF']) == 'ProductManagement.php') echo 'active-link'; ?>">Шлемы и броня</a>
        <a href="MaterialsManagement.php" class="<?php if (basename($_SERVER['PHP_SELF']) == 'MaterialsManagement.php') echo 'active-link'; ?>">Материалы</a>
        <a href="Reports.php" class="<?php if (basename($_SERVER['PHP_SELF']) == 'Reports.php') echo 'active-link'; ?>">Отчеты</a>
        <a href="employees.php" class="<?php if (basename($_SERVER['PHP_SELF']) == 'employees.php') echo 'active-link'; ?>">Сотрудники</a>
    </div>

    <!-- Группа ссылок справа -->
    <div class="user-info">
        <p>Здравствуйте, <?php echo $_SESSION['user_name']; ?>!
            <a href="#" id="profileButton">Профиль</a> |
            <a href="index.php">Выйти</a></p>
    </div>
</div>

<div id="profilePanel" class="profile-panel">
    <div class="profile-content">
        <h2>Профиль</h2>
        <span id="closeButton" class="close-button">×</span>

        <div id="profileInfo"></div>

        <div id="profileForm">
            <button id="changePasswordButton">Изменить пароль</button><br>
            <button id="deleteProfile">Удалить профиль</button>
        </div>
    </div>
</div>

<div id="employeeDetailsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Информация о сотруднике</h2>
            <span class="close-modal" id="closeEmployeeDetailsModal">×</span>
        </div>
        <div class="modal-body">
            <div id="employeeDetails">
                <!-- Здесь будет отображаться информация о сотруднике -->
            </div>
        </div>
    </div>
</div>

<div class="dashboard-container">
    <div class="production-info">
        <div class="product-info">
            <div class="table-header">
                <h2>Сотрудники</h2>
            </div>
            <div class="table-container">
                <table class="orders-table">
                    <thead>
                    <tr>
                        <th>ФИО</th>
                        <th>Роль</th>
                        <?php if ($user_data['role'] === 'Управляющий'): ?>
                            <th>Действия</th>
                        <?php endif; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <a href="#" class="show-employee-details" data-user-id="<?php echo htmlspecialchars($user['id']); ?>">
                                    <?php echo htmlspecialchars($user['Surname'] . ' ' . $user['Name'] . ' ' . $user['MiddleName']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($user['role']); ?></td>
                            <?php if ($user_data['role'] === 'Управляющий'): ?>
                                <td>
                                    <select class="edit-user-role" data-user-id="<?php echo htmlspecialchars($user['id']); ?>">
                                        <option value="Управляющий" <?php if ($user['role'] === 'Управляющий') echo 'selected'; ?>>Управляющий</option>
                                        <option value="Отливка" <?php if ($user['role'] === 'Отливка') echo 'selected'; ?>>Отливка</option>
                                        <option value="Покраска" <?php if ($user['role'] === 'Покраска') echo 'selected'; ?>>Покраска</option>
                                        <option value="Сборка" <?php if ($user['role'] === 'Сборка') echo 'selected'; ?>>Сборка</option>
                                        <option value="Кладовщик" <?php if ($user['role'] === 'Кладовщик') echo 'selected'; ?>>Кладовщик</option>
                                    </select>
                                    <button class="confirm-role-change" data-user-id="<?php echo htmlspecialchars($user['id']); ?>">Подтвердить</button>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    let userData = <?php echo json_encode($user_data); ?>; // Передаем данные в JavaScript>
</script>

<script src="JavaScript/profile.js"></script>
<script src="JavaScript/employees.js"></script>

</body>
</html>

<?php $conn->close(); ?>
