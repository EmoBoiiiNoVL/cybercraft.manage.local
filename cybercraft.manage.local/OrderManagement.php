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

// Получаем список названий продуктов из базы данных
$sql_products = "SELECT ProductName FROM product";
$result_products = $conn->query($sql_products);
$product_names = [];
while ($row = $result_products->fetch_assoc()) {
    $product_names[] = $row['ProductName'];
}

$roleStages = [
    'Отливка' => 1, // StageID для "Начало отливки"
    'Покраска' => 3, // StageID для "Начало покраски"
    'Сборка' => 5   // StageID для "Начало сборки"
];

$userRole = $user_data['role'];
$stageId = $roleStages[$userRole] ?? null; // Получаем StageID для роли, если он есть

// Получаем список всех материалов из базы данных
$sql_materials = "SELECT id, name FROM materials";
$result_materials = $conn->query($sql_materials);
$materials = $result_materials->fetch_all(MYSQLI_ASSOC);

// Функция для получения истории изменений заказа по ProductID и ClientID
function getOrderHistory($conn, $productID, $clientID) {
    $sql = "SELECT production_stage.StageName, order_history.ChangeDate
            FROM order_history
            JOIN production_stage ON order_history.StageID = production_stage.StageID
            WHERE order_history.ProductID = ? AND order_history.ClientID = ?
            ORDER BY order_history.ChangeDate";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $productID, $clientID); //  Два параметра: ProductID и ClientID
    $stmt->execute();
    $resultHistory = $stmt->get_result();

    if (!$resultHistory) {
        return []; // or handle the error appropriately, maybe log it or show a user-friendly message
    }

    return $resultHistory->fetch_all(MYSQLI_ASSOC);
}

function orderHasStage($conn, $productID, $clientID, $stageID) {
    $sql = "SELECT COUNT(*) FROM order_history WHERE ProductID = ? AND ClientID = ? AND StageID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $productID, $clientID, $stageID);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_row()[0];
    return $count > 0;
}

// Запрос для получения данных о заказах
$sql_orders = "SELECT 
            client.ClientSurname,
            client.ClientName,
            CONCAT(client.ClientSurname, ' ', client.ClientName) AS ClientName,
            client.PhoneNumber,
            client.EMail,
            product.ProductName,
            product.ProductType,
            `order`.OrderDate,
            `order`.TargetDate,
            `order`.OrderStatus,
            `order`.DefectNotes,
            `order`.ProductID,
            `order`.Quantity,
            `order`.OrderNumber,
            `product`.ProductName, /* Добавляем выборку ProductName */
            client.ClientID,
            (SELECT StageID FROM order_history WHERE ProductID = `order`.ProductID AND ClientID = `order`.ClientID ORDER BY ChangeDate DESC LIMIT 1) AS CurrentStageID
        FROM `order`
        JOIN client ON `order`.ClientID = client.ClientID
        JOIN product ON `order`.ProductID = product.ProductID
        ORDER BY `order`.OrderDate DESC";

$result_orders = $conn->query($sql_orders);
if (!$result_orders) {
    die("Ошибка выполнения запроса: " . $conn->error);
}
$orders = $result_orders->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    $productID = $_POST['product_id'] ?? null;
    $clientID = $_POST['client_id'] ?? null;
    $stageID = $_POST['stage_id'] ?? null;
    $currentStageId = $_POST['current_stage_id'] ?? null;
    $defectDescription = $_POST['defect_description'] ?? null;

    header('Content-Type: application/json');

    switch ($action) {
        case 'start_stage':
            include 'update/start_stage.php';
            break;
        case 'finish_stage':
            include 'update/finish_stage.php';
            break;
        case 'register_defect':
            //Здесь нужно указать путь до твоего скрипта register_defect
            include 'update/register_defect.php';
            break;
        default:
            echo json_encode(['success' => false, 'error' => 'Неизвестное действие.']);
    }
    exit();
}
?>

    <!DOCTYPE html>
    <html>
    <head>
        <title>Заказы</title>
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

    <div id="orderHistoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <!-- Убираем onclick -->
                <span class="close-modal" id="closeOrderHistoryModal">×</span>
            </div>
        </div>
    </div>

    <div id="clientDetailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <!-- Убираем onclick -->
                <span class="close-modal" id="closeClientDetailsModal">×</span>
            </div>
        </div>
    </div>

    <div id="defectModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Описание дефекта</h2>
                <span class="close-modal" id="closeDefectModal">×</span>
            </div>
            <div class="modal-body">
                <form id="defectForm">
                    <label for="defectDescription">Описание дефекта:</label><br>
                    <textarea id="defectDescription" name="defectDescription" rows="4" cols="50" required></textarea><br><br>
                    <label for="defectReasonDescription">Причина дефекта:</label><br>
                    <textarea id="defectReasonDescription" name="defectReasonDescription" rows="2" cols="50" required></textarea><br><br>
                    <input type="hidden" id="defectProductId" name="productId">
                    <input type="hidden" id="defectClientId" name="clientId">
                    <input type="hidden" id="defectCurrentStageId" name="currentStageId">
                    <button type="submit">Отправить</button>
                </form>
            </div>
        </div>
    </div>

    <div id="materialsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Укажите использованные материалы</h2>
                <span class="close-modal" id="closeMaterialsModal">×</span>
            </div>
            <div class="modal-body">
                <form id="materialsForm">
                    <div id="materialsList">
                    </div>
                    <input type="hidden" id="materialsProductId" name="productId" value="">
                    <input type="hidden" id="materialsClientId" name="clientId" value="">
                    <button type="submit">Сохранить</button>
                </form>
            </div>
        </div>
    </div>

    <div id="docModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Сформировать документ</h2>
                <span class="close-modal" id="closeDefectModal">×</span>
            </div>
            <div class="modal-body">
                <form id="defectForm">
                    <div class="form-group-horizontal">
                        <label for="clientSurname">Фамилия клиента:</label>
                        <input type="text" id="clientSurname" name="clientSurname" required>
                    </div>

                    <div class="form-group-horizontal">
                        <label for="clientName">Имя клиента:</label>
                        <input type="text" id="clientName" name="clientName" required>
                    </div>

                    <div class="form-group-horizontal">
                        <label for="PhoneNumber">Номер телефона:</label>
                        <input type="tel" id="PhoneNumber" name="PhoneNumber" required>
                    </div>

                    <div class="form-group-horizontal">
                        <label for="Email">Электронная почта:</label>
                        <input type="email" id="Email" name="Email" required>
                    </div>

                    <div class="form-group-horizontal">
                        <label for="productName">Название продукта:</label>
                        <input type="text" id="productName" name="productName" list="product-list" required><br><br>
                    </div>

                    <div class="form-group-horizontal">
                        <label for="productType">Тип продукта:</label>
                        <select id="productType" name="productType" required>
                            <option value="Шлем">Шлем</option>
                            <option value="Броня+шлем">Броня+шлем</option>
                        </select><br><br>
                    </div>
                    <button type="submit">Сформировать</button>
                </form>
            </div>
        </div>
    </div>

    <div class="dashboard-container">
        <?php if ($user_data['role'] === 'Управляющий' && $user_data['role'] !== 'Кладовщик'): ?>
            <div class="add-button-container">
                <button id="addOrderBtn">Добавить заказ</button>
            </div>
        <?php endif; ?>

        <div id="addOrderModal" class="modal">
            <div class="modal-content">
                <h2>Добавить заказ</h2>
                <span class="close-modal" id="closeOrderModal">×</span>
                <form id="addOrderForm" enctype="multipart/form-data">

                    <div class="form-group-horizontal">
                        <label for="clientSurname">Фамилия клиента:</label>
                        <input type="text" id="clientSurname" name="clientSurname" required>
                    </div>

                    <div class="form-group-horizontal">
                        <label for="clientName">Имя клиента:</label>
                        <input type="text" id="clientName" name="clientName" required>
                    </div>

                    <div class="form-group-horizontal">
                        <label for="PhoneNumber">Номер телефона:</label>
                        <input type="tel" id="PhoneNumber" name="PhoneNumber" required>
                    </div>

                    <div class="form-group-horizontal">
                        <label for="Email">Электронная почта:</label>
                        <input type="email" id="Email" name="Email" required>
                    </div>

                    <div class="form-group-horizontal">
                        <label for="productName">Название продукта:</label>
                        <input type="text" id="productName" name="productName" list="product-list" required><br><br>
                    </div>

                    <div class="form-group-horizontal">
                        <label for="productType">Тип продукта:</label>
                        <select id="productType" name="productType" required>
                            <option value="Шлем">Шлем</option>
                            <option value="Броня+шлем">Броня+шлем</option>
                        </select><br><br>
                    </div>

                    <div class="form-group-horizontal">
                        <label for="targetDate">Плановая дата выполнения:</label>
                        <input type="date" id="targetDate" name="targetDate" required><br><br>
                    </div>

                    <datalist id="product-list">
                        <?php
                        $sql_products = "SELECT ProductID, ProductName, ProductType FROM product";
                        $result_products = $conn->query($sql_products);
                        if ($result_products->num_rows > 0) {
                            while($row = $result_products->fetch_assoc()) {
                                echo "<option value='" . htmlspecialchars($row['ProductName']) . "' data-product-type='" . htmlspecialchars($row['ProductType']) . "'>";
                            }
                        } else {
                            echo "<option value='No products found'>";
                        }
                        ?>
                    </datalist>
                    <div class="form-group-horizontal">
                        <label for="quantity">Количество продукта:</label>
                        <input type="number" id="quantity" name="quantity" min="1" value="1" required>
                    </div>

                    <div class="form-group-horizontal">
                        <label for="file">Файл для продукта:</label>
                        <input type="file" id="file" name="file">
                    </div>

                    <button type="submit">Добавить заказ</button>
                </form>
            </div>
        </div>

        <div id="editOrderModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2>Редактировать заказ</h2>
                    <span class="close-modal" id="closeEditOrderModal">×</span>
                </div>
                <div class="modal-body">
                    <form id="editOrderForm">
                        <div class="form-group-horizontal">
                            <label for="editClientSurname">Фамилия клиента:</label>
                            <input type="text" id="editClientSurname" name="clientSurname" required>
                        </div>

                        <div class="form-group-horizontal">
                            <label for="editClientName">Имя клиента:</label>
                            <input type="text" id="editClientName" name="clientName" required>
                        </div>

                        <div class="form-group-horizontal">
                            <label for="editPhoneNumber">Номер телефона:</label>
                            <input type="tel" id="editPhoneNumber" name="phoneNumber" required>
                        </div>

                        <div class="form-group-horizontal">
                            <label for="editEmail">Электронная почта:</label>
                            <input type="email" id="editEmail" name="email" required>
                        </div>

                        <div class="form-group-horizontal">
                            <label for="editProductName">Название продукта:</label>
                            <input type="text" id="editProductName" name="productName" list="product-list" required>
                            <datalist id="product-list">
                                <?php
                                $sql_products = "SELECT ProductID, ProductName, ProductType FROM product";
                                $result_products = $conn->query($sql_products);
                                if ($result_products->num_rows > 0) {
                                    while($row = $result_products->fetch_assoc()) {
                                        echo "<option value='" . htmlspecialchars($row['ProductName']) . "' data-product-type='" . htmlspecialchars($row['ProductType']) . "'>";
                                    }
                                } else {
                                    echo "<option value='No products found'>";
                                }
                                ?>
                            </datalist>
                        </div>

                        <div class="form-group-horizontal">
                            <label for="editProductType">Тип продукта:</label>
                            <select id="editProductType" name="productType" required>
                                <option value="Шлем">Шлем</option>
                                <option value="Броня+шлем">Броня+шлем</option>
                            </select>
                        </div>

                        <div class="form-group-horizontal">
                            <label for="editQuantity">Количество:</label>
                            <input type="number" id="editQuantity" name="quantity" min="1" required>
                        </div>

                        <div class="form-group-horizontal">
                            <label for="editTargetDate">Плановая дата:</label>
                            <input type="date" id="editTargetDate" name="targetDate" required>
                        </div>

                        <input type="hidden" id="editProductId" name="productId">
                        <input type="hidden" id="editClientId" name="clientId">
                        <input type="hidden" id="editOrderNumber" name="orderNumber">
                        <button type="submit">Сохранить</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="production-info">
            <div class="product-info">
                <div class="table-header">
                    <h2>Заказы</h2>
                    <div>
                        <button id="sortButtonOrderNumber">Сортировать по номеру</button>
                        <?php if ($user_data['role'] === 'Управляющий'): ?>
                            <button id="sortButtonClient">Сортировать по клиенту</button>
                        <?php endif; ?>
                        <button id="sortButtonProduct">Сортировать по продукту</button>
                        <button id="sortButtonDate">Сортировать по дате</button>
                        <button id="sortButtonTargetDate">Сортировать по плановой дате</button>
                    </div>
                </div>
                <div class="table-container">
                    <table class="orders-table">
                        <thead>
                        <tr>
                            <th>Номер заказа</th>
                            <?php if ($user_data['role'] === 'Управляющий'): ?>
                                <th>Имя клиента</th>
                            <?php endif; ?>
                            <th>Название продукта</th>
                            <th>Тип продукта</th>
                            <th>Количество</th>
                            <th>Дата заказа</th>
                            <th>Плановая дата выполнения</th>
                            <th>Статус</th>
                            <th>Примечания</th>
                            <th>Действия</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($order['OrderNumber']); ?></td>
                                <?php if ($user_data['role'] === 'Управляющий'): ?>
                                    <td><a href="#" class="show-client-details" data-client-id="<?php echo htmlspecialchars($order['ClientID']); ?>"><?php echo htmlspecialchars($order['ClientName']); ?></a></td>
                                <?php endif; ?>
                                <td><?php echo htmlspecialchars($order['ProductName']); ?></td>
                                <td><?php echo htmlspecialchars($order['ProductType']); ?></td>
                                <td><?php echo htmlspecialchars($order['Quantity']); ?></td>
                                <td><?php echo htmlspecialchars(date('d.m.Y', strtotime($order['OrderDate']))); ?></td>
                                <td><?php echo htmlspecialchars(date('d.m.Y', strtotime($order['TargetDate']))); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($order['OrderStatus']); ?>
                                    <br>
                                    <a href="#" class="show-history-link" data-product-id="<?php echo htmlspecialchars($order['ProductID']); ?>" data-client-id="<?php echo htmlspecialchars($order['ClientID']); ?>">История изменений</a>
                                </td>
                                <td><?php echo htmlspecialchars($order['DefectNotes'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($user_data['role'] !== 'Управляющий'): ?>
                                        <?php
                                        $userRole = $user_data['role'];
                                        $productId = htmlspecialchars($order['ProductID']);
                                        $clientId = htmlspecialchars($order['ClientID']);
                                        $currentStageId = htmlspecialchars($order['CurrentStageID'] ?? '');

                                        $showDefectButton = false; // Default to not showing the defect button
                                        $defectStageId = null;

                                        if ($userRole === 'Отливка') {
                                            if (!isset($order['CurrentStageID'])) {
                                                // Если этап еще не начат, отображаем кнопку "Начать отливку"
                                                echo '<button class="start-stage-btn" data-product-id="' . $productId . '" data-client-id="' . $clientId . '" data-stage-id="1">Начать отливку</button>';

                                            } elseif (($order['CurrentStageID']?? null) == 1 || ($order['CurrentStageID']?? null) == 7) {
                                                //Если сейчас этап Начало отливки, или Отливка(Исправление дефекта), отображаем кнопку "Закончить отливку"
                                                echo '<button class="finish-stage-btn" data-product-id="' . $productId . '" data-client-id="' . $clientId . '" data-stage-id="2">Закончить отливку</button>';
                                                $defectStageId = 7; //Отливка (исправление дефекта)
                                                // Проверяем, есть ли уже этап исправления дефекта для этого заказа
                                                $sql_check_defect = "SELECT COUNT(*) FROM order_history WHERE ProductID = ? AND ClientID = ? AND StageID = ?";
                                                $stmt_check_defect = $conn->prepare($sql_check_defect);
                                                $stmt_check_defect->bind_param("iii", $productId, $clientId, $defectStageId);
                                                $stmt_check_defect->execute();
                                                $stmt_check_defect->bind_result($defectCount);
                                                $stmt_check_defect->fetch();
                                                $stmt_check_defect->close();

                                                if ($defectCount == 0) {
                                                    $showDefectButton = true; // Отображаем кнопку "Дефект", если дефект еще не зарегистрирован
                                                }

                                            }
                                        } elseif ($userRole === 'Покраска') {
                                            if (($order['CurrentStageID']?? null) == 3 || ($order['CurrentStageID']?? null) == 8) {
                                                echo '<button class="finish-stage-btn" data-product-id="' . $productId . '" data-client-id="' . $clientId . '" data-stage-id="4">Закончить покраску</button>';
                                                $defectStageId = 8; //Покраска (исправление дефекта)
                                                // Проверяем, есть ли уже этап исправления дефекта для этого заказа
                                                $sql_check_defect = "SELECT COUNT(*) FROM order_history WHERE ProductID = ? AND ClientID = ? AND StageID = ?";
                                                $stmt_check_defect = $conn->prepare($sql_check_defect);
                                                $stmt_check_defect->bind_param("iii", $productId, $clientId, $defectStageId);
                                                $stmt_check_defect->execute();
                                                $stmt_check_defect->bind_result($defectCount);
                                                $stmt_check_defect->fetch();
                                                $stmt_check_defect->close();

                                                if ($defectCount == 0) {
                                                    $showDefectButton = true; // Отображаем кнопку "Дефект", если дефект еще не зарегистрирован
                                                }

                                            }else if (($order['CurrentStageID']?? null) == 2) {
                                                echo '<button class="start-stage-btn" data-product-id="' . $productId . '" data-client-id="' . $clientId . '" data-stage-id="3">Начать покраску</button>';
                                            }

                                        } elseif ($userRole === 'Сборка') {
                                            if (($order['CurrentStageID']?? null) == 5 || ($order['CurrentStageID']?? null) == 9) {
                                                echo '<button class="finish-stage-btn" data-product-id="' . $productId . '" data-client-id="' . $clientId . '" data-stage-id="6">Закончить сборку</button>';

                                                $defectStageId = 9;
                                                // Проверяем, есть ли уже этап исправления дефекта для этого заказа
                                                $sql_check_defect = "SELECT COUNT(*) FROM order_history WHERE ProductID = ? AND ClientID = ? AND StageID = ?";
                                                $stmt_check_defect = $conn->prepare($sql_check_defect);
                                                $stmt_check_defect->bind_param("iii", $productId, $clientId, $defectStageId);
                                                $stmt_check_defect->execute();
                                                $stmt_check_defect->bind_result($defectCount);
                                                $stmt_check_defect->fetch();
                                                $stmt_check_defect->close();

                                                if ($defectCount == 0) {
                                                    $showDefectButton = true; // Отображаем кнопку "Дефект", если дефект еще не зарегистрирован
                                                }
                                            }else if (($order['CurrentStageID']?? null) == 4) {
                                                echo '<button class="start-stage-btn" data-product-id="' . $productId . '" data-client-id="' . $clientId . '" data-stage-id="5">Начать сборку</button>';
                                            }

                                        }

                                        if ($showDefectButton) {
                                            echo '<button class="defect-btn" data-product-id="' . $productId . '" data-client-id="' . $clientId . '" data-current-stage-id="' . $currentStageId . '">Дефект</button>';
                                        }
                                        ?>
                                    <?php endif; ?>

                                    <?php if ($user_data['role'] === 'Управляющий'): ?>
                                        <button class="edit-order-btn">Сформировать документ</button>
                                        <button class="edit-order-btn"
                                                data-product-id="<?php echo htmlspecialchars($order['ProductID']); ?>"
                                                data-client-id="<?php echo htmlspecialchars($order['ClientID']); ?>"
                                                data-order-number="<?php echo htmlspecialchars($order['OrderNumber']); ?>"
                                                data-client-surname="<?php echo htmlspecialchars($order['ClientSurname']); ?>"
                                                data-client-name="<?php echo htmlspecialchars($order['ClientName']); ?>"
                                                data-phone-number="<?php echo htmlspecialchars($order['PhoneNumber']); ?>"
                                                data-email="<?php echo htmlspecialchars($order['EMail']); ?>"
                                                data-product-name="<?php echo htmlspecialchars($order['ProductName']); ?>"
                                                data-product-type="<?php echo htmlspecialchars($order['ProductType']); ?>"
                                                data-quantity="<?php echo htmlspecialchars($order['Quantity']); ?>"
                                                data-target-date="<?php echo htmlspecialchars($order['TargetDate']); ?>"
                                                data-order-status="<?php echo htmlspecialchars($order['OrderStatus']); ?>">
                                            Редактировать заказ
                                        </button>
                                        <button class="delete-order-btn delete-button"
                                                data-product-id="<?php echo htmlspecialchars($order['ProductID']); ?>"
                                                data-client-id="<?php echo htmlspecialchars($order['ClientID']); ?>"
                                                data-order-number="<?php echo htmlspecialchars($order['OrderNumber']); ?>">
                                            Удалить заказ
                                        </button>
                                    <?php endif; ?>
                                </td>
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

        <script>
            let products = <?php echo json_encode($product_names); ?>;
        </script>

        <script src="JavaScript/profile.js"></script>
        <script src="JavaScript/order_management.js"></script>
        <script src="JavaScript/phonemask.js"></script>
        <script src="edit/edit_order.js"></script>

    </body>
    </html>
<?php $conn->close(); ?>