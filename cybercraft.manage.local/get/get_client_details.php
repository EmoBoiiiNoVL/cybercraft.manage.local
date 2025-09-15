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


// Проверка, передан ли client_id
if (isset($_GET['client_id'])) {
    $clientID = $_GET['client_id'];

    // Подготовленный запрос для защиты от SQL-инъекций
    $stmt = $conn->prepare("SELECT ClientSurname, ClientName, PhoneNumber, Email FROM client WHERE ClientID = ?");
    $stmt->bind_param("i", $clientID);
    $stmt->execute();
    $result = $stmt->get_result();
    $client = $result->fetch_assoc();

    if ($client) {
        // Успешно получили данные клиента
        header('Content-Type: application/json');
        echo json_encode($client);

    } else {
        // Клиент не найден
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Клиент не найден']);
    }

    $stmt->close();

} else {
    // client_id не передан
    header('Content-Type: application/json');
    echo json_encode(['error' => 'client_id не передан']);
}

$conn->close();

?>
