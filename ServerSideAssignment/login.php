<?php
session_start();
require_once 'includes/config.php'; // Corrected path
require_once 'includes/auth.php';   // Corrected path

// Redirect if already logged in
if (isLoggedIn()) {
    // If a user was trying to access a protected page before logging in, redirect them there.
    if (isset($_SESSION['intended_url'])) {
        header("Location: " . $_SESSION['intended_url']);
        unset($_SESSION['intended_url']);
    } else {
        header("Location: index.php"); // Fallback to index if no intended URL
    }
    exit();
}

$error = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
            $error = "Please enter both email and password";
        } else {
            if (validateLogin($email, $password)) {
        $_SESSION['userId'] = getUserIdByEmail($email);
        $_SESSION['username'] = getUsernameByEmail($email);

        // ✅ If "Remember me" is checked, set cookies
        if (isset($_POST['remember'])) {
            setcookie('userId', $_SESSION['userId'], time() + 3600, "/");
            setcookie('username', $_SESSION['username'], time() + 3600, "/");
        }

        // Redirect
        if (isset($_SESSION['intended_url'])) {
            header("Location: " . $_SESSION['intended_url']);
            unset($_SESSION['intended_url']);
        } else {
            header("Location: index.php");
        }
        exit();
    } else {
            $error = "Invalid email or password";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Student Tracker</title>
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
                <h1 class="h3 mb-4 fw-normal text-center">Login</h1>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <form method="post" action="login.php">
                    <div class="form-floating">
                        <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required>
                        <label for="email">Email address</label>
                    </div>
                    
                    <div class="form-floating password-field">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                        <label for="password">Password</label>
                        <button type="button" class="password-toggle" onclick="togglePassword('password')" aria-label="Show password">
                            <i class="fas fa-eye-slash" id="password-icon"></i>
                        </button>
                    </div>

                    <div class="d-flex justify-content-between mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                            <label class="form-check-label" for="remember">
                                Remember me
                            </label>
                        </div>
                        <a href="forgotPassword.php">Forgot password?</a>
                    </div>

                    <button class="w-100 btn btn-lg btn-primary-gradient" type="submit">Sign in</button>

                    <div class="text-center mt-4">
                        <p>Don't have an account? <a href="register.php">Register here</a></p>
                    </div>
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