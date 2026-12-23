<?php
session_start();

include '../config/database.php';
include '../config/handle_cors.php';
include '../config/rate_limit.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(["success" => false, "message" => "Invalid JSON input"]);
    exit;
}

$email = $data['email'] ?? null;
$token = $data['token'] ?? null;

if (empty($email) || empty($token)) {
    echo json_encode(["success" => false, "message" => "Email and OTP are required"]);
    exit;
}

if (!allow_attempt($conn, $email)) {
    echo json_encode(["success" => false, "message" => "Too many failed attempts. Try again in 10 minutes."]);
    exit;
}

if (!isset($_SESSION['token'][$email])) {
    echo json_encode(["success" => false, "message" => "No OTP found for this email. Please log in again."]);
    exit;
}

if (!is_string($token) || !hash_equals($_SESSION['token'][$email]['token'], $token)
    || ($_SESSION['login_data']['email'] ?? null) !== $email) {
    echo json_encode(["success" => false, "message" => "Invalid OTP"]);
    exit;
}

if ($_SESSION['token'][$email]['expiry'] < time()) {
    unset($_SESSION['token'][$email]);
    echo json_encode(["success" => false, "message" => "OTP has expired. Please log in again."]);
    exit;
}

if (!isset($_SESSION['login_data'])) {
    echo json_encode(["success" => false, "message" => "Session expired. Please log in again."]);
    exit;
}

$user_id = $_SESSION['login_data']['user_id'];
$email = $_SESSION['login_data']['email'];
$voter_id = $_SESSION['login_data']['voter_id'];
$role = $_SESSION['login_data']['role'];

session_regenerate_id(true);

$_SESSION['user_id'] = $user_id;
$_SESSION['email'] = $email;
$_SESSION['voter_id'] = $voter_id;
$_SESSION['role'] = $role;

unset($_SESSION['token'][$email]);
unset($_SESSION['login_data']);

clear_attempts($conn, $email);

echo json_encode([
    "success" => true,
    "message" => "Login successful",
    "user" => [
        "user_id" => $user_id,
        "email" => $email,
        "voter_id" => $voter_id,
        "role" => $role,
    ]
]);
?>