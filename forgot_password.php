<?php
require_once 'config.php';

// Include PHPMailer files
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Use absolute paths to avoid errors
require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

// Existing PHPMailer includes and setup...

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // --- START FIX: Delete existing pending tokens for this email ---
        $pdo->prepare("DELETE FROM password_resets WHERE email = ?")
            ->execute([$email]);
        // --- END FIX ---

        $token = bin2hex(random_bytes(50));
        //$expires = date("Y-m-d H:i:s", strtotime('+1 hour'));
        $expires = date("Y-m-d H:i:s", strtotime('+6 hour'));

        // Insert the NEW token (This is now guaranteed to be the only active one)
        $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)")
            ->execute([$email, $token, $expires]);

        $reset_link = SITE_URL . "reset_password.php?token=$token";

        // Initialize PHPMailer and send email (using your fixed SMTP settings)

        
        $mail = new PHPMailer(true);
        $mail->SMTPDebug = 2;

        try {
            // (Ensure you use the correct SMTP settings and App Password here)
            $mail->isSMTP();
             $mail->Host = 'smtp.gmail.com';
             $mail->SMTPAuth = true;
             $mail->Username = 'bijoybaishnab42@gmail.com';
             $mail->Password = 'lkpd oijp rmca ekbc';
             $mail->SMTPSecure = 'ssl';
             $mail->Port = 465;
             $mail->setFrom('bijoybaishnab42@gmail.com', 'Your Website');
             $mail->addAddress($email);
             $mail->isHTML(true);
             $mail->Subject = 'Password Reset Request';
             $mail->Body = "Click this link to reset your password: <a href='$reset_link'>$reset_link</a>";

             
             $mail->send();

            $message = "Password reset link sent to your email.";
        } catch (Exception $e) {
            $error = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
        }
    } else {
        // Security best practice: generic message to avoid exposing valid emails
        $message = "If an account with that email exists, a password reset link has been sent.";
    }
        
}
    


// ... after $reset_link is defined ...

// Initialize PHPMailer and send email
/*
$mail = new PHPMailer(true);

// **CRITICAL FIX: Enable debugging and force output**
$mail->SMTPDebug = 4; // Set to the highest debug level (4)
$mail->Debugoutput = 'html'; // Ensure output is formatted for the browser

try {
    // --- Your working SMTP Configuration ---
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com'; 
    $mail->SMTPAuth   = true;
    $mail->Username   = 'bijoybaishnab42@gmail.com'; // Your actual Gmail address
    $mail->Password   = 'lkpd oijp rmca ekbc';    // Your generated Google App Password
    $mail->SMTPSecure = 'ssl'; 
    $mail->Port       = 465;   

    $mail->setFrom('bijoybaishnab42@gmail.com', 'Your Website');
    $mail->addAddress($email);

    $mail->isHTML(true);
    $mail->Subject = 'Password Reset Request';
    $mail->Body    = "Click this link to reset your password: <a href='$reset_link'>$reset_link</a>";

    $mail->send();
    $message = "Password reset link sent to your email. (Success status: Mailer believes email was sent.)";
} catch (Exception $e) {
    // This block runs only if PHPMailer throws a hard exception (e.g., login failure)
    $error = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
}
} else {
        // Security best practice: generic message to avoid exposing valid emails
        $message = "If an account with that email exists, a password reset link has been sent.";
    }
}
    */
        

// ... rest of the PHP and HTML code ...





// ... rest of the HTML/form code ...
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header text-center">
                    <h3>Forgot Password</h3>
                </div>
                <div class="card-body">
                    <?php if(isset($message)) echo "<div class='alert alert-success'>$message</div>"; ?>
                    <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label>Email:</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Send Reset Link</button>
                    </form>

                    <div class="text-center mt-3">
                        <p><a href="login.php">Back to Login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
