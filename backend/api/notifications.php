<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, PUT, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/Database.php';
require_once '../utils/AuthMiddleware.php';

use Config\Database;
use Utils\AuthMiddleware;

$user = AuthMiddleware::authenticate();

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $query = "SELECT id, title, message, is_read, created_at FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 50";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user['id']);
        $stmt->execute();
        
        $notifications = array();
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $row['is_read'] = (bool)$row['is_read'];
            array_push($notifications, $row);
        }
        http_response_code(200);
        echo json_encode($notifications);
        break;

    case 'PUT':
        // Mark notification as read
        $data = json_decode(file_get_contents("php://input"));
        $id = isset($_GET['id']) ? $_GET['id'] : (isset($data->id) ? $data->id : die());
        
        $query = "UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':user_id', $user['id']);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(array("message" => "Notification marked as read."));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "Unable to update notification."));
        }
        break;
}
?>
