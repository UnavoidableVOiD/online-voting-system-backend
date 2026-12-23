<?php
session_start();

include '../config/database.php';
include '../config/handle_cors.php';
include '../config/mail_config.php';
include '../config/rate_limit.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method. Please use POST."]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(["success" => false, "message" => "Data not received"]);
    exit;
}

$email = $data['email'] ?? null;
$password = $data['password'] ?? null;

if (empty($email) || empty($password)) {
    echo json_encode(["success" => false, "message" => "Email and password are required"]);
    exit;
}

// a new login attempt ends whatever this session was signed in as
unset($_SESSION['user_id'], $_SESSION['email'], $_SESSION['voter_id'], $_SESSION['role'], $_SESSION['login_data']);

if (!allow_attempt($conn, $email)) {
    echo json_encode(["success" => false, "message" => "Too many login attempts. Try again in 10 minutes."]);
    exit;
}

$user_check = $conn->prepare("SELECT user_id, email, password, role, voter_id, is_email_verified FROM users WHERE email = ?");
if ($user_check === false) {
    echo json_encode(["success" => false, "message" => "Query preparation failed: " . $conn->error]);
    exit;
}

$user_check->bind_param("s", $email);
$user_check->execute();
$user_result = $user_check->get_result();

if ($user_result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Email not found"]);
    exit;
}

$user = $user_result->fetch_assoc();

if (!is_string($password) || !password_verify($password, $user['password'])) {
    echo json_encode(["success" => false, "message" => "Incorrect password"]);
    exit;
}

if (!$user['is_email_verified']) {
    echo json_encode(["success" => false, "message" => "Email not verified. Please verify your email before logging in."]);
    exit;
}

function generateOTP($length = 8) {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $otp = '';
    for ($i = 0; $i < $length; $i++) {
        $otp .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $otp;
}

$token = generateOTP();

$_SESSION['token'][$email] = [
    'token' => $token,
    'expiry' => time() + (5 * 60) 
];

$_SESSION['login_data'] = [
    'user_id' => $user['user_id'],
    'email' => $email,
    'voter_id' => $user['voter_id'],
    'role' => $user['role']
];


$subject = "Your Login OTP for Election System";
$message = "Your OTP for login is: $token. It will expire in 5 minutes.";

if (sendEmail($email, $subject, $message)) {
    echo json_encode([
        "success" => true,
        "message" => "OTP sent to $email. Please verify to complete login."
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Failed to send OTP email."
    ]);
}
?>