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
        $query = "SELECT * FROM projects ORDER BY created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $num = $stmt->rowCount();

        if ($num > 0) {
            $projects_arr = array();
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                array_push($projects_arr, $row);
            }
            http_response_code(200);
            echo json_encode($projects_arr);
        } else {
            http_response_code(200);
            echo json_encode(array());
        }
        break;

    case 'POST':
        AuthMiddleware::requireRole($user, ['Admin', 'Project Manager']);
        $data = json_decode(file_get_contents("php://input"));
        if (!empty($data->name)) {
            $query = "INSERT INTO projects (name, description, start_date, end_date, status, priority, manager_id) VALUES (:name, :description, :start_date, :end_date, :status, :priority, :manager_id)";
            $stmt = $db->prepare($query);

            $stmt->bindParam(':name', $data->name);
            $stmt->bindParam(':description', $data->description);
            $stmt->bindParam(':start_date', $data->start_date);
            $stmt->bindParam(':end_date', $data->end_date);
            $stmt->bindParam(':status', $data->status);
            $stmt->bindParam(':priority', $data->priority);
            $stmt->bindParam(':manager_id', $user['id']);

            if ($stmt->execute()) {
                http_response_code(201);
                echo json_encode(array("message" => "Project created successfully."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Unable to create project."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Incomplete data."));
        }
        break;

    case 'PUT':
        AuthMiddleware::requireRole($user, ['Admin', 'Project Manager']);
        $data = json_decode(file_get_contents("php://input"));
        
        $id = isset($_GET['id']) ? $_GET['id'] : (isset($data->id) ? $data->id : die());

        $query = "UPDATE projects SET name = :name, description = :description, status = :status, priority = :priority WHERE id = :id";
        $stmt = $db->prepare($query);

        $stmt->bindParam(':name', $data->name);
        $stmt->bindParam(':description', $data->description);
        $stmt->bindParam(':status', $data->status);
        $stmt->bindParam(':priority', $data->priority);
        $stmt->bindParam(':id', $id);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(array("message" => "Project updated."));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "Unable to update project."));
        }
        break;

    case 'DELETE':
        AuthMiddleware::requireRole($user, ['Admin']);
        $id = isset($_GET['id']) ? $_GET['id'] : die();

        $query = "DELETE FROM projects WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(array("message" => "Project deleted."));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "Unable to delete project."));
        }
        break;
}
?>
