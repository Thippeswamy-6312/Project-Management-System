<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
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
        $task_id = isset($_GET['task_id']) ? $_GET['task_id'] : die();
        
        $query = "SELECT c.id, c.comment, c.created_at, u.name as author FROM task_comments c JOIN users u ON c.user_id = u.id WHERE c.task_id = :task_id ORDER BY c.created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':task_id', $task_id);
        $stmt->execute();
        
        $comments = array();
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            array_push($comments, $row);
        }
        http_response_code(200);
        echo json_encode($comments);
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"));
        
        if (!empty($data->task_id) && !empty($data->comment)) {
            $query = "INSERT INTO task_comments (task_id, user_id, comment) VALUES (:task_id, :user_id, :comment)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':task_id', $data->task_id);
            $stmt->bindParam(':user_id', $user['id']);
            $stmt->bindParam(':comment', $data->comment);

            if ($stmt->execute()) {
                http_response_code(201);
                echo json_encode(array("message" => "Comment added successfully."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Unable to add comment."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Incomplete data."));
        }
        break;
}
?>
