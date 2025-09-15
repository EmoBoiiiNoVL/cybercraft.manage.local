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

function generateReport($conn, $report_type, $start_date = null, $end_date = null) {
    switch ($report_type) {
        case 'completed_orders':
            generateCompletedOrdersReport($conn, $start_date, $end_date);
            break;
        case 'material_usage':
            generateMaterialUsageReport($conn, $start_date, $end_date);
            break;
        case 'material_ поступление':
            generateMaterialReceiptReport($conn, $start_date, $end_date);
            break;
        case 'defects':
            generateDefectsReport($conn, $start_date, $end_date);
            break;
        default:
            echo "<p>Неизвестный тип отчета.</p>";
            break;
    }
}

function generateCompletedOrdersReport($conn, $start_date = null, $end_date = null) {
    $report_title = "Отчет по завершенным заказам";
    $date_range_title = generateDateRangeTitle($start_date, $end_date);

    $sql = "SELECT
                o.ProductID,
                o.ClientID,
                o.OrderDate,
                o.CompletionDate,
                o.Quantity,
                o.OrderNumber,
                p.ProductName
            FROM
                `order` AS o
            JOIN
                product AS p
            ON
                o.ProductID = p.ProductID
            WHERE
                o.OrderStatus = 'Завершено'";

    if ($start_date && $end_date) {
        $sql .= " AND CompletionDate BETWEEN '$start_date' AND '$end_date'";
    } elseif ($start_date) {
        $sql .= " AND CompletionDate >= '$start_date'";
    } elseif ($end_date) {
        $sql .= " AND CompletionDate <= '$end_date'";
    }

    $result = $conn->query($sql);

    if ($result) {
        if ($result->num_rows > 0) {
            echo "<h3>{$report_title}</h3>";
            echo "<p>{$date_range_title}</p>";
            echo "<table border='1' id='completed_orders_table'>";
            echo "<thead><tr><th>Номер заказа</th><th>Название изделия</th><th>Дата заказа</th><th>Дата завершения</th><th>Количество</th></tr></thead>";
            echo "<tbody>";
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['OrderNumber']) . "</td>";
                echo "<td>" . htmlspecialchars($row['ProductName']) . "</td>";
                $orderDate = date('d.m.Y', strtotime($row['OrderDate']));
                echo "<td>" . htmlspecialchars($orderDate) . "</td>";
                $completionDate = date('d.m.Y', strtotime($row['CompletionDate']));
                echo "<td>" . htmlspecialchars($completionDate) . "</td>";
                echo "<td>" . htmlspecialchars($row['Quantity']) . "</td>";
                echo "</tr>";
            }
            echo "</tbody>";
            echo "</table>";
            echo "<br><button onclick=\"exportTableToExcel('completed_orders_table', 'CompletedOrders')\">Экспорт в Excel</button>";
        } else {
            echo "<p>Нет завершенных заказов, соответствующих критериям.</p>";
        }
    } else {
        echo "<p>Ошибка выполнения запроса (Completed Orders): " . $conn->error . "</p>";
    }
}

function generateMaterialUsageReport($conn, $start_date = null, $end_date = null) {
    $report_title = "Отчет по расходу материалов";
    $date_range_title = generateDateRangeTitle($start_date, $end_date);

    $sql = "SELECT 
                o.OrderNumber,
                m.name AS material_name,
                mu.quantity,
                mu.usage_date
            FROM 
                material_usage mu
            JOIN 
                materials m ON mu.material_id = m.id
            JOIN
                `order` o ON mu.product_id = o.ProductID AND mu.client_id = o.ClientID";

    if ($start_date && $end_date) {
        $sql .= " WHERE mu.usage_date BETWEEN '$start_date' AND '$end_date'";
    } elseif ($start_date) {
        $sql .= " WHERE mu.usage_date >= '$start_date'";
    } elseif ($end_date) {
        $sql .= " WHERE mu.usage_date <= '$end_date'";
    }

    $result = $conn->query($sql);

    if ($result) {
        if ($result->num_rows > 0) {
            echo "<h3>{$report_title}</h3>";
            echo "<p>{$date_range_title}</p>";
            echo "<table border='1' id='material_usage_table'>";
            echo "<thead><tr><th>Номер заказа</th><th>Название материала</th><th>Количество</th><th>Дата Использования</th></tr></thead>";
            echo "<tbody>";
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['OrderNumber']) . "</td>";
                echo "<td>" . htmlspecialchars($row['material_name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['quantity']) . "</td>";
                $usageDate = date('d.m.Y H:i:s', strtotime($row['usage_date']));
                echo "<td>" . htmlspecialchars($usageDate) . "</td>";
                echo "</tr>";
            }
            echo "</tbody>";
            echo "</table>";
            echo "<br><button onclick=\"exportTableToExcel('material_usage_table', 'MaterialUsage')\">Экспорт в Excel</button>";
        } else {
            echo "<p>Нет данных о расходе материалов, соответствующих критериям.</p>";
        }
    } else {
        echo "<p>Ошибка выполнения запроса (Material Usage): " . $conn->error . "</p>";
    }
}

function generateMaterialReceiptReport($conn, $start_date = null, $end_date = null) {
    $report_title = "Отчет по поступлению материалов";
    $date_range_title = generateDateRangeTitle($start_date, $end_date);

    $sql = "SELECT id, name, unit, stock_quantity, receipt_date FROM materials";

    if ($start_date && $end_date) {
        $sql .= " WHERE receipt_date BETWEEN '$start_date' AND '$end_date'";
    } elseif ($start_date) {
        $sql .= " WHERE receipt_date >= '$start_date'";
    } elseif ($end_date) {
        $sql .= " WHERE receipt_date <= '$end_date'";
    }

    $result = $conn->query($sql);

    if ($result) {
        if ($result->num_rows > 0) {
            echo "<h3>{$report_title}</h3>";
            echo "<p>{$date_range_title}</p>";
            echo "<table border='1' id='material_receipt_table'>";
            echo "<thead><tr><th>ID</th><th>Название материала</th><th>Единица измерения</th><th>Количество на складе</th><th>Дата поступления</th></tr></thead>";
            echo "<tbody>";
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['unit']) . "</td>";
                echo "<td>" . htmlspecialchars($row['stock_quantity']) . "</td>";
                $receiptDate = date('d.m.Y', strtotime($row['receipt_date']));
                echo "<td>" . htmlspecialchars($receiptDate) . "</td>";
                echo "</tr>";
            }
            echo "</tbody>";
            echo "</table>";
            echo "<br><button onclick=\"exportTableToExcel('material_receipt_table', 'MaterialReceipt')\">Экспорт в Excel</button>";
        } else {
            echo "<p>Нет данных о поступлении материалов, соответствующих критериям.</p>";
        }
    } else {
        echo "<p>Ошибка выполнения запроса (Material Receipt): " . $conn->error . "</p>";
    }
}

function generateDefectsReport($conn, $start_date = null, $end_date = null) {
    $report_title = "Отчет по дефектам";
    $date_range_title = generateDateRangeTitle($start_date, $end_date);

    $sql = "SELECT
                o.OrderNumber,
                oh.ChangeDate,
                oh.DefectNote,
                oh.DefectReason
            FROM
                order_history oh
            JOIN
                `order` o ON oh.ProductID = o.ProductID AND oh.ClientID = o.ClientID
            WHERE
                oh.StageID IN (7, 8, 9)";

    if ($start_date && $end_date) {
        $sql .= " AND oh.ChangeDate BETWEEN '$start_date' AND '$end_date'";
    } elseif ($start_date) {
        $sql .= " AND oh.ChangeDate >= '$start_date'";
    } elseif ($end_date) {
        $sql .= " AND oh.ChangeDate <= '$end_date'";
    }

    $result = $conn->query($sql);

    if ($result) {
        if ($result->num_rows > 0) {
            echo "<h3>{$report_title}</h3>";
            echo "<p>{$date_range_title}</p>";
            echo "<table border='1' id='defects_table'>";
            echo "<thead><tr><th>Номер заказа</th><th>Дата обнаружения</th><th>Описание дефекта</th><th>Причина дефекта</th></tr></thead>";
            echo "<tbody>";
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['OrderNumber']) . "</td>";
                $dateTime = date('d.m.Y', strtotime($row['ChangeDate']));
                echo "<td>" . htmlspecialchars($dateTime) . "</td>";
                echo "<td>" . htmlspecialchars($row['DefectNote'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($row['DefectReason'] ?? '') . "</td>";
                echo "</tr>";
            }
            echo "</tbody>";
            echo "</table>";
            echo "<br><button onclick=\"exportTableToExcel('defects_table', 'Defects')\">Экспорт в Excel</button>";
        } else {
            echo "<p>Нет данных о дефектах, соответствующих критериям.</p>";
        }
    } else {
        echo "<p>Ошибка выполнения запроса (Defects): " . $conn->error . "</p>";
    }
}

function generateDateRangeTitle($start_date = null, $end_date = null) {
    if ($start_date && $end_date) {
        return "Период: " . date('d.m.Y', strtotime($start_date)) . " - " . date('d.m.Y', strtotime($end_date));
    } elseif ($start_date) {
        return "Начиная с: " . date('d.m.Y', strtotime($start_date));
    } elseif ($end_date) {
        return "До: " . date('d.m.Y', strtotime($end_date));
    } else {
        return "За все время";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Отчеты</title>
    <link rel="stylesheet" href="styles/general.css">
    <link rel="stylesheet" href="styles/dashboard.css">
    <link rel="stylesheet" href="styles/profile.css">
    <link rel="stylesheet" href="styles/modal.css">

    <script>
        function exportTableToExcel(tableId, filename = '', reportTitle, dateRangeTitle) {
            var downloadLink;
            var dataType = 'application/vnd.ms-excel';
            var tableSelect = document.getElementById(tableId);

            // Клонируем таблицу, чтобы добавить заголовки
            var tableClone = tableSelect.cloneNode(true);

            // Создаем элементы заголовков
            var titleElement = document.createElement('h3');
            titleElement.textContent = reportTitle;
            var dateRangeElement = document.createElement('p');
            dateRangeElement.textContent = dateRangeTitle;

            // Создаем контейнер для заголовков и таблицы
            var container = document.createElement('div');
            container.appendChild(titleElement);
            container.appendChild(dateRangeElement);
            container.appendChild(tableClone);

            // Удаляем кнопки из клонированной таблицы
            var buttons = container.getElementsByTagName('button');
            while (buttons.length > 0) {
                buttons[0].parentNode.removeChild(buttons[0]);
            }

            var tableHTML = container.outerHTML.replace(/ /g, '%20');

            filename = filename ? filename + '.xls' : 'excel_data.xls';

            downloadLink = document.createElement("a");

            document.body.appendChild(downloadLink);

            if (navigator.msSaveOrOpenBlob) {
                var blob = new Blob(['\ufeff', tableHTML], {
                    type: dataType
                });
                navigator.msSaveOrOpenBlob(blob, filename);
            } else {
                downloadLink.href = 'data:' + dataType + ', ' + tableHTML;
                downloadLink.download = filename;
                downloadLink.click();
            }
        }
    </script>
    <style>
        .dashboard-container {
            display: flex;
            flex-direction: column;
            width: 100%;
            box-sizing: border-box;
            max-width: 2000px;
            margin: 20px auto;
            justify-content: center;
            align-items: center;
            gap: 20px;
        }

        .report-form {
            width: 80%;
            padding: 20px;
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .report-form h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }

        .report-form label {
            display: block;
            margin-bottom: 5px;
            color: #555;
        }

        .report-form select,
        .report-form input[type="date"] {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .report-form button {
            background-color: #00d8fa;
            color: #1f1a20;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .report-form button:hover {
            background-color: #2698a8;
        }

        #report_output {
            width: 80%;
        }

        #report_output table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        #report_output th,
        #report_output td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        #report_output th {
            background-color: #f2f2f2;
        }

        #report_output h3 {
            text-align: center;
            color: #333;
        }
    </style>
</head>
<body>

<div id="overlay"></div>

<div class="header">
    <img src="Logo/logo2.png" alt="Logo" class="logo">

    <div class="header-links-left">
        <a href="dashboard.php" class="<?php if (basename($_SERVER['PHP_SELF']) == 'dashboard.php') echo 'active-link'; ?>">Главная</a>
        <a href="OrderManagement.php" class="<?php if (basename($_SERVER['PHP_SELF']) == 'OrderManagement.php') echo 'active-link'; ?>">Заказы</a>
        <a href="ProductManagement.php" class="<?php if (basename($_SERVER['PHP_SELF']) == 'ProductManagement.php') echo 'active-link'; ?>">Шлемы и броня</a>
        <a href="MaterialsManagement.php" class="<?php if (basename($_SERVER['PHP_SELF']) == 'MaterialsManagement.php') echo 'active-link'; ?>">Материалы</a>
        <a href="Reports.php" class="<?php if (basename($_SERVER['PHP_SELF']) == 'Reports.php') echo 'active-link'; ?>">Отчеты</a>
        <a href="employees.php" class="<?php if (basename($_SERVER['PHP_SELF']) == 'employees.php') echo 'active-link'; ?>">Сотрудники</a>
    </div>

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
    <div class="report-form">
        <h2>Генерация отчетов</h2>

        <form method="post" action="">
            <label for="report_type">Выберите тип отчета:</label>
            <select name="report_type" id="report_type">
                <option value="completed_orders">Завершенные заказы</option>
                <option value="material_usage">Расход материалов</option>
                <option value="material_ поступление">Поступление материалов</option>
                <option value="defects">Дефекты</option>
            </select>
            <br><br>

            <label for="start_date">Начальная дата:</label>
            <input type="date" name="start_date" id="start_date">

            <label for="end_date">Конечная дата:</label>
            <input type="date" name="end_date" id="end_date">
            <br><br>

            <button type="submit" name="generate_report">Сформировать отчет</button>
        </form>
    </div>

    <div id="report_output">
        <?php
        if (isset($_POST['generate_report'])) {
            $report_type = $_POST['report_type'];
            $start_date = $_POST['start_date'] ?? null;
            $end_date = $_POST['end_date'] ?? null;

            generateReport($conn, $report_type, $start_date, $end_date);
        }
        ?>
    </div>
</div>

<script>
    let userData = <?php echo json_encode($user_data); ?>;
</script>
<script src="JavaScript/profile.js"></script>
</body>
</html>
