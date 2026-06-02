<?php
include 'db.php';

if (isset($_GET['token'], $_GET['id'])) {
    $token = $_GET['token'];
    $user_id = intval($_GET['id']);

    // Fetch user data with the token
    $stmt = $conn->prepare("SELECT new_password, password_verification_token FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && $user['password_verification_token'] === $token && !empty($user['new_password'])) {
        // Valid token, update password
        $new_password_hash = $user['new_password'];

        // Update password, clear temp fields
        $update_stmt = $conn->prepare("UPDATE users SET password = ?, new_password = NULL, password_verification_token = NULL WHERE id = ?");
        $update_stmt->bind_param("si", $new_password_hash, $user_id);
        $update_stmt->execute();

        // Redirect with success message
        header("Location: ../dashboard/profile.php?password=changed_success");
        exit();
    } else {
        // Invalid token or no pending password change
        header("Location: ../dashboard/profile.php?password=invalid_token");
        exit();
    }
} else {
    // Missing parameters
    header("Location: ../dashboard/profile.php?password=missing_params");
    exit();
}
?>
