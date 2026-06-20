<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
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
AuthMiddleware::requireRole($user, ['Admin', 'Project Manager']);

$database = new Database();
$db = $database->getConnection();

$type = isset($_GET['type']) ? $_GET['type'] : 'projects';

if ($type === 'projects') {
    // Project Report Data
    $query = "SELECT status, COUNT(*) as count FROM projects GROUP BY status";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $project_stats = array();
    while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
        $project_stats[$row['status']] = $row['count'];
    }
    
    http_response_code(200);
    echo json_encode(array(
        "report_type" => "Projects",
        "data" => $project_stats
    ));
} else if ($type === 'tasks') {
    // Task Report Data
    $query = "SELECT status, COUNT(*) as count FROM tasks GROUP BY status";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $task_stats = array();
    while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
        $task_stats[$row['status']] = $row['count'];
    }
    
    http_response_code(200);
    echo json_encode(array(
        "report_type" => "Tasks",
        "data" => $task_stats
    ));
} else {
    http_response_code(400);
    echo json_encode(array("message" => "Invalid report type specified."));
}
?>
