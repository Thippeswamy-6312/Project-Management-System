<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/Database.php';
require_once '../utils/JWT.php';

use Config\Database;
use Utils\JWT;

$database = new Database();
$db = $database->getConnection();

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->email) && !empty($data->password)) {
    $query = "SELECT id, name, email, password, role FROM users WHERE email = :email LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $data->email);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $id = $row['id'];
        $name = $row['name'];
        $password_hash = $row['password'];
        $role = $row['role'];

        if (password_verify($data->password, $password_hash)) {
            if ($role !== 'Team Member') {
                http_response_code(403);
                echo json_encode(array("message" => "Login denied. Only regular users may sign in."));
                exit();
            }

            $payload = array(
                "iss" => "localhost",
                "aud" => "localhost",
                "iat" => time(),
                "nbf" => time(),
                "exp" => time() + (60 * 60 * 24), // 24 hours
                "data" => array(
                    "id" => $id,
                    "name" => $name,
                    "email" => $data->email,
                    "role" => $role
                )
            );

            $jwt = JWT::encode($payload);

            http_response_code(200);
            echo json_encode(array(
                "message" => "Successful login.",
                "jwt" => $jwt,
                "user" => $payload['data']
            ));
        } else {
            http_response_code(401);
            echo json_encode(array("message" => "Login failed. Incorrect password."));
        }
    } else {
        http_response_code(401);
        echo json_encode(array("message" => "Login failed. User not found."));
    }
} else {
    http_response_code(400);
    echo json_encode(array("message" => "Unable to login. Data is incomplete."));
}
?>
