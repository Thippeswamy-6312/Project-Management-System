<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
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
        // Get members of a specific project
        $project_id = isset($_GET['project_id']) ? $_GET['project_id'] : die();
        
        $query = "SELECT pm.id as assignment_id, u.id, u.name, u.email, u.role FROM project_members pm JOIN users u ON pm.user_id = u.id WHERE pm.project_id = :project_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':project_id', $project_id);
        $stmt->execute();
        
        $members = array();
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            array_push($members, $row);
        }
        http_response_code(200);
        echo json_encode($members);
        break;

    case 'POST':
        AuthMiddleware::requireRole($user, ['Admin', 'Project Manager']);
        $data = json_decode(file_get_contents("php://input"));
        
        if (!empty($data->project_id) && !empty($data->user_id)) {
            $query = "INSERT IGNORE INTO project_members (project_id, user_id) VALUES (:project_id, :user_id)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':project_id', $data->project_id);
            $stmt->bindParam(':user_id', $data->user_id);

            if ($stmt->execute()) {
                http_response_code(201);
                echo json_encode(array("message" => "Team member assigned successfully."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Unable to assign team member."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Incomplete data."));
        }
        break;

    case 'DELETE':
        AuthMiddleware::requireRole($user, ['Admin', 'Project Manager']);
        // Delete by project_members assignment ID
        $id = isset($_GET['id']) ? $_GET['id'] : die();

        $query = "DELETE FROM project_members WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(array("message" => "Team member removed from project."));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "Unable to remove team member."));
        }
        break;
}
?>
