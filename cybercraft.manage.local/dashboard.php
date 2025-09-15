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

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT Name, Surname, MiddleName, PhoneNumber, EMail, role FROM user WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();

// Запрос для получения данных о продуктах в производстве
$sql_in_progress = "SELECT 
                        product.ProductName,
                        SUM(order.Quantity) AS TotalQuantity,
                        SUM(CASE WHEN last_stage.StageID = 2 THEN order.Quantity ELSE 0 END) AS melting_stage,
                        SUM(CASE WHEN last_stage.StageID > 2 AND last_stage.StageID <= 4 THEN order.Quantity ELSE 0 END) AS painting_stage,
                        SUM(CASE WHEN last_stage.StageID > 4 AND last_stage.StageID <= 6 THEN order.Quantity ELSE 0 END) AS assembly_stage
                    FROM product
                    INNER JOIN `order` ON product.ProductID = order.ProductID  --  Изменено на INNER JOIN
                    LEFT JOIN (
                        SELECT ProductID, ClientID, MAX(StageID) AS StageID
                        FROM order_history
                        GROUP BY ProductID, ClientID
                    ) AS last_stage ON order.ProductID = last_stage.ProductID AND order.ClientID = last_stage.ClientID
                    WHERE (order.OrderStatus = 'Не завершено' OR order.OrderStatus IS NULL) 
                    GROUP BY product.ProductName";

$result_in_progress = $conn->query($sql_in_progress);
if (!$result_in_progress) {
    die("Ошибка запроса in_progress: " . $conn->error); // Добавлен вывод ошибки
}

// Запрос для получения данных о завершенных продуктах
$sql_completed = "SELECT 
                        product.ProductName,
                        SUM(order.Quantity) AS CompletedQuantity
                    FROM product
                    INNER JOIN `order` ON product.ProductID = order.ProductID  --  Изменено на INNER JOIN
                    WHERE order.OrderStatus = 'Завершено' OR order.OrderStatus IS NULL
                    GROUP BY product.ProductName";

$result_completed = $conn->query($sql_completed);
if (!$result_completed) {
    die("Ошибка запроса completed: " . $conn->error); // Добавлен вывод ошибки
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link rel="stylesheet" href="styles/general.css">
    <link rel="stylesheet" href="styles/dashboard.css">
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
            <button id="editProfileButton">Редактировать профиль</button><br>
            <button id="changePasswordButton">Изменить пароль</button><br>
            <button id="deleteProfile">Удалить профиль</button>
        </div>
    </div>
</div>

<div id="editProfileModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Редактировать профиль</h2>
            <span class="close-modal" id="closeEditProfileModal">×</span>
        </div>
        <div class="modal-body">
            <form id="editProfileForm">
                <div class="form-group">
                    <label for="editName">Имя:</label>
                    <input type="text" autocomplete="off" id="editName" name="name" required>
                </div>
                <div class="form-group">
                    <label for="editSurname">Фамилия:</label>
                    <input type="text" autocomplete="off" id="editSurname" name="surname" required>
                </div>
                <div class="form-group">
                    <label for="editMiddleName">Отчество:</label>
                    <input type="text" autocomplete="off" id="editMiddleName" name="middleName">
                </div>
                <div class="form-group">
                    <label for="editPhoneNumber">Номер телефона:</label>
                    <input type="tel" autocomplete="off" id="editPhoneNumber" name="phoneNumber" required>
                </div>
                <div class="form-group">
                    <label for="editEmail">Электронная почта:</label>
                    <input type="email" autocomplete="off" id="editEmail" name="email" required>
                </div>
                <button type="submit">Сохранить</button>
            </form>
        </div>
    </div>
</div>

<div id="changePasswordModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Изменить пароль</h2>
            <span class="close-modal" id="closeChangePasswordModal">×</span>
        </div>

        <form id="modalChangePasswordForm" method="post">

            <div class="form-group">
                <label for="modalNewPassword">Новый пароль:</label><br>
                <input type="password" id="modalNewPassword" name="newPassword" required><br><br>
            </div>

            <div class="form-group">
                <label for="modalConfirmPassword">Повторите пароль:</label><br>
                <input type="password" id="modalConfirmPassword" name="confirmPassword" required><br><br>
            </div>

            <button type="submit">Изменить пароль</button>
        </form>
    </div>
</div>

<div class="dashboard-container">
    <div class="calendar-container"></div>

    <div class="production-info">
        <div class="in-progress">
            <div class="table-header">
                <h2>Сейчас в производстве</h2>
            </div>

            <div class="table-content">
                <?php if ($result_in_progress && $result_in_progress->num_rows > 0): ?>
                    <table>
                        <thead>
                        <tr>
                            <th>Название</th>
                            <th>Всего в производстве</th>
                            <th>На стадии отливки</th>
                            <th>На стадии покраски</th>
                            <th>На стадии сборки</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php while ($row = $result_in_progress->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['ProductName']; ?></td>
                                <td><?php echo $row['TotalQuantity']; ?></td>
                                <td><?php echo $row['melting_stage']; ?></td>
                                <td><?php echo $row['painting_stage']; ?></td>
                                <td><?php echo $row['assembly_stage']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>Нет активного производства</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="completed">
            <div class="table-header">
                <h2>Завершено</h2>
            </div>
            <div class="table-content">
                <?php if ($result_completed && $result_completed->num_rows > 0): ?>
                    <table>
                        <thead>
                        <tr>
                            <th>Название</th>
                            <th>Количество</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php while ($row = $result_completed->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['ProductName']; ?></td>
                                <td><?php echo $row['CompletedQuantity']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>Нет завершенных продуктов</p>
                <?php endif; ?>
            </div>
        </div>
    </div> <!-- /.production-info -->
</div> <!-- /.dashboard-container -->

<link rel="stylesheet" href="styles/calendar.css"> </head>

<div class="calendar-container"></div><script src="JavaScript/calendar.js"></script>

<div class=footer></div>

<script>
    let userData = <?php echo json_encode($user_data); ?>; // Передаем данные в JavaScript>
</script>
<script src="JavaScript/profile.js"></script>
<script src="edit/edit_profile.js"></script>
</body>
</html>
