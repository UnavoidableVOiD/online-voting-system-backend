<?php
// Counts an attempt for this email and returns false after 5 within 10 minutes.
function allow_attempt($conn, $email) {
    $update = $conn->prepare("UPDATE failed_attempts SET failed_count = IF(last_attempt > NOW() - INTERVAL 10 MINUTE, failed_count + 1, 1), last_attempt = NOW() WHERE email = ?");
    $update->bind_param("s", $email);
    $update->execute();

    $select = $conn->prepare("SELECT failed_count FROM failed_attempts WHERE email = ?");
    $select->bind_param("s", $email);
    $select->execute();
    $row = $select->get_result()->fetch_assoc();

    if (!$row) {
        $insert = $conn->prepare("INSERT INTO failed_attempts (email, failed_count, last_attempt) VALUES (?, 1, NOW())");
        $insert->bind_param("s", $email);
        $insert->execute();
        return true;
    }

    return $row['failed_count'] <= 5;
}

function clear_attempts($conn, $email) {
    $delete = $conn->prepare("DELETE FROM failed_attempts WHERE email = ?");
    $delete->bind_param("s", $email);
    $delete->execute();
}
