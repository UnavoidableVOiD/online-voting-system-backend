<?php
session_start();

include '../config/database.php';
include '../config/handle_cors.php';
include '../config/tally.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Unauthorized access. Please log in."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method. Please use POST."]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    echo json_encode(["success" => false, "message" => "Invalid JSON data"]);
    exit;
}

$location_name = $data['location_name'] ?? null;
$ward_number = $data['ward_number'] ?? null;

if (empty($location_name) || empty($ward_number)) {
    echo json_encode(["success" => false, "message" => "Missing required fields: location_name and ward_number"]);
    exit;
}

$location_stmt = $conn->prepare("SELECT location_id FROM locations WHERE location_name = ?");
$location_stmt->bind_param("s", $location_name);
$location_stmt->execute();
$location_result = $location_stmt->get_result();

if ($location_result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Location not found"]);
    exit;
}

$location_data = $location_result->fetch_assoc();
$location_id = $location_data['location_id'];

$ward_stmt = $conn->prepare("SELECT ward FROM wards WHERE ward = ?");
$ward_stmt->bind_param("i", $ward_number);
$ward_stmt->execute();
$ward_result = $ward_stmt->get_result();

if ($ward_result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Ward not found"]);
    exit;
}

// the latest finished election covering this ward: its own, or one for all wards
$election_check = $conn->prepare("SELECT election_id, ward FROM elections
    WHERE location_id = ? AND (ward = 0 OR ward = ?) AND status = 'Completed'
    ORDER BY end_date DESC, election_id DESC LIMIT 1");
$election_check->bind_param("ii", $location_id, $ward_number);
$election_check->execute();
$election = $election_check->get_result()->fetch_assoc();

if (!$election) {
    echo json_encode(["success" => false, "message" => "No completed election found for this location"]);
    exit;
}

$votes = election_votes($conn, $election['election_id'], (int) $ward_number);
$candidates = election_tally($conn, $location_id, (int) $ward_number, $votes);

$posts = [];
$parties = [];
$per_candidate = [];
foreach ($candidates as $c) {
    $posts[$c['post_id']] ??= ['post_id' => $c['post_id'], 'post_name' => $c['post_name'], 'vote_count' => 0];
    $posts[$c['post_id']]['vote_count'] += $c['vote_count'];
    $parties[$c['party_name']] ??= ['party_name' => $c['party_name'], 'vote_count' => 0];
    $parties[$c['party_name']]['vote_count'] += $c['vote_count'];
    $per_candidate[] = [
        'candidate_id' => $c['candidate_id'],
        'candidate_name' => $c['candidate_name'],
        'party_name' => $c['party_name'],
        'post_name' => $c['post_name'],
        'vote_count' => $c['vote_count'],
    ];
}

$genders = [];
foreach ($votes as $v) {
    $gender = $v['gender'] ?? 'Unknown';
    $genders[$gender] ??= ['gender' => $gender, 'vote_count' => 0];
    $genders[$gender]['vote_count']++;
}

$by_count = fn($a, $b) => $b['vote_count'] <=> $a['vote_count'];
usort($posts, $by_count);
usort($parties, $by_count);

$data = [
    'total_votes' => count($votes),
    'votes_per_post' => $posts,
    'votes_per_candidate' => $per_candidate,
    'votes_per_party' => $parties,
    'votes_by_gender' => array_values($genders),
];

echo json_encode(["success" => true, "data" => $data]);
?>