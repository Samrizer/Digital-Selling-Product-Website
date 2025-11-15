<?php
require_once 'config.php';

$error = '';
$success = '';
$show_form = false;
$token_valid = false;
$token = '';
$email_to_reset = '';

if (isset($_GET['token'])) {
    // Sanitize and get the token
    $token = clean_input($_GET['token']); 

    $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
    $stmt->execute([$token]);
    $reset = $stmt->fetch();

    if ($reset) {
        $token_valid = true;
        $show_form = true;
        $email_to_reset = $reset['email'];
    } else {
        $error = "The password reset link is **invalid or has expired**. Please request a new one.";
    }
} else {
    $error = "Access denied: No password reset token was provided.";
}

// --- HANDLE FORM SUBMISSION (Only if a valid token was found) ---
if ($token_valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? ''; // New field

    // 1. Password Validation Checks
    if (empty($password) || empty($confirm_password)) {
        $error = "Both password fields are required.";
        // $show_form remains true
    } elseif ($password !== $confirm_password) {
        $error = "New password and confirmation password do not match.";
        // $show_form remains true
    } elseif (strlen($password) < 8) { 
        $error = "Password must be at least 8 characters long.";
        // $show_form remains true
    } else {
        // 2. Successful Update Logic
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Update the user's password
        $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")
            ->execute([$hashed_password, $email_to_reset]);

        // Delete the used token
        $pdo->prepare("DELETE FROM password_resets WHERE email = ?")
            ->execute([$email_to_reset]);

        $success = "Password updated successfully! You can now <a href='login.php'>login</a>.";
        $show_form = false; // Hide the form after success
    }
}

// Ensure the token is passed back to the form's action for POST submissions
$form_action = "reset_password.php?token=" . urlencode($token);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>
    </head>
<body>
    <div style="width: 350px; margin: 50px auto; padding: 20px; border: 1px solid #ccc; text-align: center;">
        <h2>Reset Your Password</h2>

        <?php if ($error): ?>
            <p style="color: red; font-weight: bold;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <?php if ($success): ?>
            <p style="color: green; font-weight: bold;"><?php echo $success; ?></p>
        <?php endif; ?>

        <?php if ($show_form): ?>
            <form action="<?php echo htmlspecialchars($form_action); ?>" method="POST">
                <label for="password" style="display: block; text-align: left; margin-top: 10px;">New Password:</label>
                <input type="password" id="password" name="password" required style="width: 95%; padding: 8px; margin: 5px 0 15px;">
                
                <label for="confirm_password" style="display: block; text-align: left; margin-top: 5px;">Confirm New Password:</label>
                <input type="password" id="confirm_password" name="confirm_password" required style="width: 95%; padding: 8px; margin: 5px 0 20px;">
                
                <button type="submit" style="width: 100%; padding: 10px; background-color: #007bff; color: white; border: none; cursor: pointer;">Reset Password</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>