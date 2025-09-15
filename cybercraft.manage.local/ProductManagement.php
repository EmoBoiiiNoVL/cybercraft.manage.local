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

// Запрос для получения данных о продуктах (шлемы и броня)
$sql_products = "SELECT * FROM product"; //  Получаем все продукты
$result_products = $conn->query($sql_products);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Шлемы и броня</title>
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
            <button id="editProfileButton">Изменить информацию</button><br>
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

<div id="clientDetailsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <span class="close-modal" onclick="closeModal('clientDetailsModal')">×</span>
        </div>
    </div>
</div>

<div class="dashboard-container">

    <?php if ($user_data['role'] === 'Управляющий' && $user_data['role'] !== 'Кладовщик'): ?>
        <div class="add-button-container">
            <button id="addProductBtn">Добавить продукт</button>
        </div>
    <?php endif; ?>

    <div id="addProductModal" class="modal">
        <div class="modal-content">
            <h2>Добавить продукт</h2>
            <span class="close-modal" onclick="closeModalAddProduct()">×</span>
            <form id="addProductForm" enctype="multipart/form-data" method="post" action="process_product.php">

                <div class="form-group">
                    <label for="ProductName">Название продукта:</label>
                    <input type="text" id="ProductName" name="ProductName" required>
                </div>

                <div class="form-group">
                    <label for="ProductType">Тип продукта:</label>
                    <input type="text" id="ProductType" name="ProductType" required>
                </div>

                <div class="form-group">
                    <label for="franchise">Франшиза:</label>
                    <input type="text" id="franchise" name="franchise" required>
                </div>

                <div class="form-group">
                    <label for="Description">Описание:</label>
                    <textarea id="Description" name="Description" rows="4" required></textarea>
                </div>

                <!-- Таблица для материалов -->
                <div class="form-group">
                    <label>Затраты материалов:</label>
                    <table id="materialsTable">
                        <thead>
                        <tr>
                            <th>Материал</th>
                            <th>Норма затрат</th>
                            <th>Действия</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td>
                                <select name="material_id[]">
                                    <?php
                                    $all_materials_sql = "SELECT id, name FROM materials";
                                    $all_materials_result = $conn->query($all_materials_sql);
                                    if ($all_materials_result->num_rows > 0) {
                                        while ($material = $all_materials_result->fetch_assoc()) {
                                            echo "<option value='" . $material['id'] . "'>" . $material['name'] . "</option>";
                                        }
                                    }
                                    ?>
                                </select>
                            </td>
                            <td><input type="number" name="consumption_rate[]" step="0.0001" value="0"></td>
                            <td><button type="button" onclick="removeMaterialRow(this)">Удалить</button></td>
                        </tr>
                        </tbody>
                    </table>
                    <button type="button" onclick="addMaterialRow()">Добавить материал</button>
                </div>

                <button type="submit">Добавить продукт</button>
            </form>
        </div>
    </div>

    <div id="editProductModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Редактировать продукт</h2>
                <span class="close-modal" id="closeEditProductModal">×</span>
            </div>
            <div class="modal-body">
                <form id="editProductForm">
                    <div class="form-group">
                        <label for="editProductName">Название продукта:</label>
                        <input type="text" id="editProductName" name="productName" required>
                    </div>
                    <div class="form-group">
                        <label for="editProductType">Тип продукта:</label>
                        <input type="text" id="editProductType" name="productType" required>
                    </div>
                    <div class="form-group">
                        <label for="editFranchise">Франшиза:</label>
                        <input type="text" id="editFranchise" name="franchise" required>
                    </div>
                    <div class="form-group">
                        <label for="editDescription">Описание:</label>
                        <textarea id="editDescription" name="description" rows="4" required></textarea>
                    </div>

                    <!-- Таблица для материалов -->
                    <div class="form-group">
                        <label>Затраты материалов:</label>
                        <table id="editMaterialsTable">
                            <thead>
                            <tr>
                                <th>Материал</th>
                                <th>Норма затрат</th>
                                <th>Действия</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td>
                                    <select name="material_id[]">
                                        <?php
                                        $all_materials_sql = "SELECT id, name FROM materials";
                                        $all_materials_result = $conn->query($all_materials_sql);
                                        if ($all_materials_result->num_rows > 0) {
                                            while ($material = $all_materials_result->fetch_assoc()) {
                                                echo "<option value='" . $material['id'] . "'>" . $material['name'] . "</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td><input type="number" name="consumption_rate[]" step="0.0001" value="0"></td>
                                <td><button type="button" onclick="removeMaterialRow(this)">Удалить</button></td>
                            </tr>
                            </tbody>
                        </table>
                        <button type="button" onclick="addMaterialRow()">Добавить материал</button>
                    </div>

                    <!-- Скрытое поле для ProductID -->
                    <input type="hidden" id="editProductId" name="productId">

                    <button type="submit">Сохранить</button>
                </form>
            </div>
        </div>
    </div>

    <div class="production-info">
        <div class="product-info">
            <div class="table-header">
                <h2>Шлемы и броня</h2>
            </div>
            <div class="table-container">
                <table class="orders-table">
                    <thead>
                    <tr>
                        <th>Название продукта</th>
                        <th>Тип продукта</th>
                        <th>Франшиза</th>
                        <th>Описание</th>
                        <?php if ($user_data['role'] === 'Управляющий'):?>
                            <th>Действия</th>
                        <?php endif; ?>
                    </tr>
                    </thead>
                    <?php foreach ($result_products as $product): ?>
                        <tr>
                            <td><?= $product['ProductName'] ?></td>
                            <td><?= $product['ProductType'] ?></td>
                            <td><?= $product['franchise'] ?></td>
                            <td><?= $product['Description'] ?></td>
                            <?php  if ($user_data['role'] === 'Управляющий'): ?>
                                <td>
                                    <button class="edit-product-btn"
                                            data-product-id="<?= htmlspecialchars($product['ProductID']) ?>"
                                            data-product-name="<?= htmlspecialchars($product['ProductName']) ?>"
                                            data-product-type="<?= htmlspecialchars($product['ProductType']) ?>"
                                            data-franchise="<?= htmlspecialchars($product['franchise']) ?>"
                                            data-description="<?= htmlspecialchars($product['Description']) ?>">
                                        Редактировать
                                    </button>
                                    <button class="delete-product-btn delete-button"
                                            data-product-id="<?= htmlspecialchars($product['ProductID']) ?>">
                                        Удалить
                                    </button>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        let userData = <?php echo json_encode($user_data); ?>; // Передаем данные в JavaScript>
    </script>

    <script src="JavaScript/profile.js"></script>
    <script src="edit/edit_profile.js"></script>
    <script src="JavaScript/product_management.js"></script>
    <script src="JavaScript/product_material_modal.js"></script>
    <script src="edit/edit_product.js"></script>
    <script src="edit/delete_product.js"></script>

</body>
</html>
