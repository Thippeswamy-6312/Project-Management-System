<?php
$data = array(
    'name' => 'Test User',
    'email' => 'test_random@test.com',
    'password' => 'password123',
    'role' => 'Team Member'
);

$options = array(
    'http' => array(
        'header'  => "Content-type: application/json\r\n",
        'method'  => 'POST',
        'content' => json_encode($data),
        'ignore_errors' => true
    )
);

$context  = stream_context_create($options);
$result = file_get_contents('http://localhost/project_management_portal/backend/api/register.php', false, $context);
echo "Result:\n" . $result . "\n";
echo "Headers:\n";
print_r($http_response_header);
?>
