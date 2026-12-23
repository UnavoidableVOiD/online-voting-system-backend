<?php
include '../config/database.php';
include '../config/mail_config.php';
include '../config/handle_cors.php';
include '../config/tally.php';

header('Content-Type: application/json');

if (!isset($_GET['election_id']) || empty($_GET['election_id'])) {
    echo json_encode(["success" => false, "message" => "Missing election ID"]);
    exit;
}

$election_id = intval($_GET['election_id']);

$election_check = $conn->prepare("
    SELECT status, location_id, ward FROM elections WHERE election_id = ?
");
$election_check->bind_param("i", $election_id);
$election_check->execute();
$election_result = $election_check->get_result();

if ($election_result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Election not found"]);
    exit;
}

$election = $election_result->fetch_assoc();
if ($election['status'] !== 'Completed') {
    echo json_encode(["success" => false, "message" => "Results are only available for completed elections"]);
    exit;
}

$candidates = election_tally($conn, $election['location_id'], (int) $election['ward'], election_votes($conn, $election_id));

$final_results = [];
foreach ($candidates as $row) {
    $post_id = $row['post_id'];
    if (!isset($final_results[$post_id])) {
        $final_results[$post_id] = [
            "post_name" => $row['post_name'],
            "candidates" => []
        ];
    }
    $final_results[$post_id]['candidates'][] = [
        "candidate_id" => $row['candidate_id'],
        "candidate_name" => $row['candidate_name'],
        "party_name" => $row['party_name'],
        "vote_count" => $row['vote_count']
    ];
}

echo json_encode(["success" => true, "final_results" => array_values($final_results)]);
?>