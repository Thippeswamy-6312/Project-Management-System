<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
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
        $query = "SELECT t.*, p.name as project_name FROM tasks t 
                  LEFT JOIN projects p ON t.project_id = p.id 
                  WHERE t.assigned_to = :user_id 
                  ORDER BY t.created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user['id']);
        $stmt->execute();
        $num = $stmt->rowCount();

        if ($num > 0) {
            $tasks_arr = array();
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                array_push($tasks_arr, $row);
            }
            http_response_code(200);
            echo json_encode($tasks_arr);
        } else {
            http_response_code(200);
            echo json_encode(array());
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"));
        if (!empty($data->title) && !empty($data->project_id)) {
            $query = "INSERT INTO tasks (project_id, assigned_to, title, description, priority, status, due_date) VALUES (:project_id, :assigned_to, :title, :description, :priority, :status, :due_date)";
            $stmt = $db->prepare($query);

            $stmt->bindParam(':project_id', $data->project_id);
            $stmt->bindParam(':assigned_to', $user['id']);
            $stmt->bindParam(':title', $data->title);
            $stmt->bindParam(':description', $data->description);
            $stmt->bindParam(':priority', $data->priority);
            $stmt->bindParam(':status', $data->status);
            $stmt->bindParam(':due_date', $data->due_date);

            if ($stmt->execute()) {
                http_response_code(201);
                echo json_encode(array("message" => "Task created successfully."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Unable to create task."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Incomplete data."));
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents("php://input"));
        $id = isset($_GET['id']) ? $_GET['id'] : (isset($data->id) ? $data->id : die());

        $query = "UPDATE tasks SET title = :title, description = :description, priority = :priority, status = :status, due_date = :due_date WHERE id = :id AND assigned_to = :user_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':title', $data->title);
        $stmt->bindParam(':description', $data->description);
        $stmt->bindParam(':priority', $data->priority);
        $stmt->bindParam(':status', $data->status);
        $stmt->bindParam(':due_date', $data->due_date);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':user_id', $user['id']);

        if ($stmt->execute()) {
            if ($stmt->rowCount() > 0) {
                http_response_code(200);
                echo json_encode(array("message" => "Task updated."));
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Task not found or not owned by user."));
            }
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "Unable to update task."));
        }
        break;

    case 'DELETE':
        $id = isset($_GET['id']) ? $_GET['id'] : die();

        $query = "DELETE FROM tasks WHERE id = :id AND assigned_to = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':user_id', $user['id']);

        if ($stmt->execute()) {
            if ($stmt->rowCount() > 0) {
                http_response_code(200);
                echo json_encode(array("message" => "Task deleted."));
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Task not found or not owned by user."));
            }
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "Unable to delete task."));
        }
        break;
}
?>
