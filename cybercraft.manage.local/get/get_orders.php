<?php
$host = "localhost";
$db_user = "root";
$db_password = "TheBorsom1901";
$db_name = "cybercraft";

$conn = new mysqli($host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die(json_encode(['error' => "Ошибка подключения: " . $conn->connect_error]));
}

$sql_orders = "SELECT
            client.ClientSurname,
            client.ClientName,
            CONCAT(client.ClientSurname, ' ', client.ClientName) AS ClientName,
            product.ProductName,
            product.ProductType,
            `order`.OrderDate,
            `order`.OrderStatus,
            `order`.DefectNotes,
            `order`.ProductID,
            `order`.Quantity,
            client.ClientID,
            (SELECT StageID FROM order_history WHERE ProductID = `order`.ProductID AND ClientID = `order`.ClientID ORDER BY ChangeDate DESC LIMIT 1) AS CurrentStageID
        FROM `order`
        JOIN client ON `order`.ClientID = client.ClientID
        JOIN product ON `order`.ProductID = product.ProductID
        ORDER BY `order`.OrderDate DESC";

$result_orders = $conn->query($sql_orders);
if (!$result_orders) {
    die(json_encode(['error' => "Ошибка выполнения запроса: " . $conn->error]));
}
$orders = $result_orders->fetch_all(MYSQLI_ASSOC);

header('Content-Type: application/json');
echo json_encode($orders);

$conn->close();
?>
