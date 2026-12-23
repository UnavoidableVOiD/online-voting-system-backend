<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 1) {
    http_response_code(403);
    exit('Admins only');
}
include '../config/database.php';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="vote_logs.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Log ID', 'Voter ID', 'Election ID', 'Post ID', 'Status', 'Message', 'Timestamp']);

$result = $conn->query("SELECT log_id, voter_id, election_id, post_id, status, message, created_at FROM vote_logs ORDER BY created_at DESC");
while ($row = $result->fetch_assoc()) {
    fputcsv($output, $row);
}

fclose($output);
?>