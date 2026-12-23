<?php
require_once __DIR__ . '/encryption.php';

// The choice is stored encrypted, so votes have to be decrypted here and counted in PHP.
// Returns one row per vote in the election, optionally only those cast by voters of one ward.
function election_votes($conn, $election_id, $ward = null) {
    $stmt = $conn->prepare("SELECT v.post_id, v.encrypted_candidate_id, g.gender FROM votes v
        LEFT JOIN government_voters g ON g.voter_id = v.voter_id
        WHERE v.election_id = ? AND (? IS NULL OR g.ward = ?)");
    $stmt->bind_param("iii", $election_id, $ward, $ward);
    $stmt->execute();
    $result = $stmt->get_result();

    $votes = [];
    while ($row = $result->fetch_assoc()) {
        $votes[] = [
            'post_id' => (int) $row['post_id'],
            'candidate_id' => (int) decryptData($row['encrypted_candidate_id']),
            'gender' => $row['gender'],
        ];
    }
    return $votes;
}

// Candidates standing in an election, each with their vote_count. A ward of 0 means every ward.
function election_tally($conn, $location_id, $ward, $votes) {
    $stmt = $conn->prepare("SELECT c.candidate_id, c.candidate_name, c.party_name, c.post_id, p.post_name
        FROM candidates c JOIN posts p ON p.post_id = c.post_id
        WHERE c.location_id = ? AND (? = 0 OR c.ward = 0 OR c.ward = ?)");
    $stmt->bind_param("iii", $location_id, $ward, $ward);
    $stmt->execute();
    $candidates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $counts = array_count_values(array_column($votes, 'candidate_id'));
    foreach ($candidates as &$candidate) {
        $candidate['vote_count'] = $counts[$candidate['candidate_id']] ?? 0;
    }
    unset($candidate);

    usort($candidates, fn($a, $b) => [$a['post_id'], $b['vote_count']] <=> [$b['post_id'], $a['vote_count']]);
    return $candidates;
}
