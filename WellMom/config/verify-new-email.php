<?php
include 'db.php';

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    // Find user by token
    $stmt = $conn->prepare("SELECT id, pending_email FROM users WHERE verification_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $user_id = $user['id'];
        $pending_email = $user['pending_email'];

        if (!$pending_email) {
            // No pending email to verify
            header("Location: ../dashboard/profile.php?verify=fail_no_pending");
            exit();
        }

        // Update email to pending_email, clear pending_email & token, set is_verified to 1
        $update = $conn->prepare("UPDATE users SET email = ?, pending_email = NULL, verification_token = NULL, is_verified = 1 WHERE id = ?");
        $update->bind_param("si", $pending_email, $user_id);

        if ($update->execute()) {
            header("Location: ../dashboard/profile.php?verify=success");
            exit();
        } else {
            header("Location: ../dashboard/profile.php?verify=fail_update");
            exit();
        }
    } else {
        // Invalid token
        header("Location: ../dashboard/profile.php?verify=fail_invalid_token");
        exit();
    }
} else {
    // No token provided
    header("Location: ../dashboard/profile.php?verify=fail_no_token");
    exit();
}
?>
