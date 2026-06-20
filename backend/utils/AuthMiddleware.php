<?php
namespace Utils;

require_once 'JWT.php';

class AuthMiddleware {
    public static function authenticate() {
        $headers = getallheaders();
        $jwt = isset($headers['Authorization']) ? $headers['Authorization'] : '';
        
        if (preg_match('/Bearer\s(\S+)/', $jwt, $matches)) {
            $jwt = $matches[1];
        }

        if ($jwt) {
            $decoded = JWT::decode($jwt);
            if ($decoded) {
                return $decoded->data ?? $decoded['data'];
            }
        }
        
        http_response_code(401);
        echo json_encode(array("message" => "Access denied. Invalid or missing token."));
        exit();
    }

    public static function requireRole($user, $allowed_roles) {
        if (!in_array($user['role'] ?? $user->role, $allowed_roles)) {
            http_response_code(403);
            echo json_encode(array("message" => "Access forbidden. Insufficient permissions."));
            exit();
        }
    }
}
?>
