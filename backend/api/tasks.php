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
        $query = "SELECT t.*, p.name as project_name, u.name as assigned_user_name FROM tasks t 
                  LEFT JOIN projects p ON t.project_id = p.id 
                  LEFT JOIN users u ON t.assigned_to = u.id 
                  ORDER BY t.created_at DESC";
        $stmt = $db->prepare($query);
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
        AuthMiddleware::requireRole($user, ['Admin', 'Project Manager']);
        $data = json_decode(file_get_contents("php://input"));
        if (!empty($data->title) && !empty($data->project_id)) {
            $query = "INSERT INTO tasks (project_id, assigned_to, title, description, priority, status, due_date) VALUES (:project_id, :assigned_to, :title, :description, :priority, :status, :due_date)";
            $stmt = $db->prepare($query);

            $stmt->bindParam(':project_id', $data->project_id);
            $stmt->bindParam(':assigned_to', $data->assigned_to);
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

        // Any role can update status, but only Admin/PM can update other fields
        $query = "UPDATE tasks SET status = :status";
        if (in_array($user['role'], ['Admin', 'Project Manager'])) {
             $query .= ", title = :title, description = :description, priority = :priority, assigned_to = :assigned_to";
        }
        $query .= " WHERE id = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':status', $data->status);
        if (in_array($user['role'], ['Admin', 'Project Manager'])) {
            $stmt->bindParam(':title', $data->title);
            $stmt->bindParam(':description', $data->description);
            $stmt->bindParam(':priority', $data->priority);
            $stmt->bindParam(':assigned_to', $data->assigned_to);
        }
        $stmt->bindParam(':id', $id);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(array("message" => "Task updated."));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "Unable to update task."));
        }
        break;

    case 'DELETE':
        AuthMiddleware::requireRole($user, ['Admin', 'Project Manager']);
        $id = isset($_GET['id']) ? $_GET['id'] : die();

        $query = "DELETE FROM tasks WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(array("message" => "Task deleted."));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "Unable to delete task."));
        }
        break;
}
?>
