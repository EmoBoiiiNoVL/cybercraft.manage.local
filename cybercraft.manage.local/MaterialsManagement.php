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

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT Name, Surname, MiddleName, PhoneNumber, EMail, role FROM user WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();

// Получение списка материалов для отображения
$sql = "SELECT * FROM materials";
$materials_result = $conn->query($sql);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Управление материалами</title>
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
            <button id="changePasswordButton">Изменить пароль</button><br>
            <button id="deleteProfile">Удалить профиль</button>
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
    <?php if ($user_data['role'] !== 'Управляющий'  && $user_data['role'] === 'Кладовщик'): ?>
        <div class="add-button-container">
            <button id="addMaterialBtn">Добавить материал</button>
        </div>
    <?php endif; ?>

    <div id="addMaterialModal" class="modal">
        <div class="modal-content">
            <h2>Добавить материал</h2>
            <span class="close-modal" >×</span>
            <form id="addMaterialForm" enctype="multipart/form-data">

                <div class="form-group-horizontal">
                    <label for="name">Наименование:</label>
                    <input type="text" name="name" required><br><br>
                </div>

                <div class="form-group-horizontal">
                    <label for="unit">Единица измерения:</label>
                    <input type="text" name="unit" required><br><br>
                </div>

                <div class="form-group-horizontal">
                    <label for="stock_quantity">Остаток на складе:</label>
                    <input type="number" name="stock_quantity" step="0.01" required><br><br>
                </div>

                <!-- Добавляем поле для даты поступления -->
                <div class="form-group-horizontal">
                    <label for="receipt_date">Дата поступления:</label>
                    <input type="date" name="receipt_date" id="receipt_date"><br><br>
                </div>

                <button type="submit">Добавить</button>
            </form>
        </div>
    </div>

    <div class="materials-container">
        <h3>Список материалов</h3>
        <table class="materials-table">
            <thead>
            <tr>
                <th>ID</th>
                <th>Наименование</th>
                <th>Единица измерения</th>
                <th>Остаток на складе</th>
                <?php if ($user_data['role'] !== 'Управляющий'  && $user_data['role'] === 'Кладовщик'): ?>
                    <th>Действия</th>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php
            if ($materials_result->num_rows > 0) {
                while ($row = $materials_result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . $row["id"] . "</td>";
                    echo "<td>" . $row["name"] . "</td>";
                    echo "<td>" . $row["unit"] . "</td>";
                    echo "<td>" . $row["stock_quantity"] . "</td>";
                    if ($user_data['role'] !== 'Управляющий'  && $user_data['role'] === 'Кладовщик') {
                        echo "<td>
                                <button class='editMaterialBtn' data-material-id='" . $row["id"] . "'>Редактировать</button>
                                <button class='deleteMaterialBtn delete-button' data-material-id='" . $row["id"] . "'>Удалить</button>
                            </td>";
                        echo "</tr>";
                    }
                }
            } else {
                echo "<tr><td colspan='5'>Нет материалов</td></tr>";
            }
            ?>
            </tbody>
        </table>
    </div>

</div>

<!-- Модальное окно для редактирования материала -->
<div id="editMaterialModal" class="modal">
    <div class="modal-content">
        <h2>Редактировать материал</h2>
        <span class="close-modal">×</span>
        <form id="editMaterialForm" method="post" action="edit_material.php">
            <input type="hidden" id="edit_material_id" name="id">
            <div class="form-group">
                <label for="edit_name">Наименование:</label>
                <input type="text" id="edit_name" name="name" required>
            </div>
            <div class="form-group">
                <label for="edit_unit">Единица измерения:</label>
                <input type="text" id="edit_unit" name="unit" required>
            </div>
            <div class="form-group">
                <label for="edit_stock_quantity">Остаток на складе:</label>
                <input type="number" id="edit_stock_quantity" name="stock_quantity" step="0.01" required>
            </div>
            <!-- Добавляем поле для даты поступления -->
            <div class="form-group">
                <label for="edit_receipt_date">Дата поступления:</label>
                <input type="date" id="edit_receipt_date" name="receipt_date">
            </div>
            <button type="submit">Сохранить</button>
        </form>
    </div>
</div>

<script>
    let userData = <?php echo json_encode($user_data); ?>; // Передаем данные в JavaScript>
</script>
<script src="JavaScript/profile.js"></script>
<script src="JavaScript/MaterialManagement.js"></script>  <!-- Правильное название скрипта -->
</body>
</html>
