<?php
session_start();

include '../config/database.php';
include '../config/handle_cors.php';
include '../config/tally.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method. Please use POST."]);
    exit;
}

$election_query = $conn->prepare("
    SELECT 
        e.election_id, 
        e.name AS election_name, 
        e.location_id, 
        e.location_type, 
        e.ward, 
        e.start_date, 
        e.end_date, 
        e.status,
        l.location_name, 
        l.district_name
    FROM elections e
    JOIN locations l ON e.location_id = l.location_id
    WHERE e.status = 'Ongoing'
");
if ($election_query === false) {
    echo json_encode(["success" => false, "message" => "Election query preparation failed: " . $conn->error]);
    exit;
}
$election_query->execute();
$election_result = $election_query->get_result();

if ($election_result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "No ongoing elections found"]);
    exit;
}

$ongoing_elections = [];
$rows = $election_result->fetch_all(MYSQLI_ASSOC);

// mayor and deputy mayor are city-wide, so their votes add up across every running election in the location
$election_votes = [];
$location_votes = [];
foreach ($rows as $row) {
    $election_votes[$row['election_id']] = election_votes($conn, $row['election_id']);
    $location_votes[$row['location_id']] = array_merge($location_votes[$row['location_id']] ?? [], $election_votes[$row['election_id']]);
}

foreach ($rows as $row) {
    $ward = (int) $row['ward'];
    $ward_tally = election_tally($conn, $row['location_id'], $ward, $election_votes[$row['election_id']]);
    $city_tally = election_tally($conn, $row['location_id'], $ward, $location_votes[$row['location_id']]);

    $results = [];
    foreach ([[$ward_tally, false], [$city_tally, true]] as [$tally, $city_wide]) {
        foreach ($tally as $c) {
            if (in_array($c['post_name'], ['Mayor', 'Deputy Mayor'], true) !== $city_wide) {
                continue;
            }
            $key = $city_wide ? $c['post_name'] : $c['post_id'];
            $results[$key] ??= ["post_name" => $c['post_name'], "candidates" => []];
            $results[$key]['candidates'][] = [
                "candidate_id" => $c['candidate_id'],
                "candidate_name" => $c['candidate_name'],
                "party_name" => $c['party_name'],
                "vote_count" => $c['vote_count'],
            ];
        }
    }

    $ongoing_elections[] = [
        "election_id" => $row['election_id'],
        "election_name" => $row['election_name'],
        "location" => $row['district_name'] . ', ' . $row['location_name'].',Ward:'.$row['ward'],
        "date" => $row['start_date']." TO ".$row['end_date'],
        "status" => $row['status'],
        "results" => $results
    ];
}

echo json_encode(["success" => true, "elections" => $ongoing_elections]);
?>
