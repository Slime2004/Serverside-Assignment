<?php
session_start();
require_once 'includes/config.php'; // Corrected path
require_once 'includes/auth.php';   // Corrected path

// Redirect if already logged in
if (isLoggedIn()) {
    header("Location: index.php"); // Redirect to index if already logged in
    exit();
}

$error = '';
$success = '';

// Process reset password form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate inputs
    if (empty($email)) {
        $error = "Please enter your email address";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } elseif (empty($password) || empty($confirm_password)) {
        $error = "Please fill in both password fields";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        // Check if email exists and reset password
        if (resetPasswordByEmail($email, $password)) {
            $_SESSION['success'] = "Your password has been reset successfully. You can now log in with your new password.";
            header("Location: login.php");
            exit();
        } else {
            $error = "Email address not found or an error occurred. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Student Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css"> <!-- Link to external CSS -->
    <!-- Font Awesome for eye icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-page"> <!-- Added class for specific styling -->
    <main class="form-card w-100">
        <div class="card">
            <div class="card-body">
                <div class="logo">
                    <img src="images/logo.png" alt="Student Tracker" class="logo-image">
                </div>
                <h1 class="h3 mb-4 fw-normal text-center">Reset Password</h1>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="post" action="resetPassword.php">
                    <div class="form-floating">
                        <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required>
                        <label for="email">Email address</label>
                    </div>

                    <div class="form-floating password-field">
                        <input type="password" class="form-control" id="password" name="password" placeholder="New Password" required>
                        <label for="password">New Password</label>
                        <button type="button" class="password-toggle" onclick="togglePassword('password')" aria-label="Show password">
                            <i class="fas fa-eye-slash" id="password-icon"></i>
                        </button>
                    </div>
                    
                    <div class="form-floating password-field">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm New Password" required>
                        <label for="confirm_password">Confirm New Password</label>
                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')" aria-label="Show password">
                            <i class="fas fa-eye-slash" id="confirm_password-icon"></i>
                        </button>
                    </div>

                    <button class="w-100 btn btn-lg btn-primary-gradient mt-3" type="submit">Reset Password</button>
                </form>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword(fieldId) {
            const passwordField = document.getElementById(fieldId);
            const passwordIcon = document.getElementById(fieldId + '-icon');
            const toggleButton = passwordIcon.closest('.password-toggle');
            
            if (passwordField.type === 'password') {
                // Show password - open the eye
                passwordField.type = 'text';
                passwordIcon.classList.remove('fa-eye-slash');
                passwordIcon.classList.add('fa-eye');
                toggleButton.setAttribute('aria-label', 'Hide password');
            } else {
                // Hide password - close the eye
                passwordField.type = 'password';
                passwordIcon.classList.remove('fa-eye');
                passwordIcon.classList.add('fa-eye-slash');
                toggleButton.setAttribute('aria-label', 'Show password');
            }
        }
    </script>
</body>
</html>