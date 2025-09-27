<?php
session_start();
require_once 'includes/config.php'; // Corrected path
require_once 'includes/auth.php';   // Corrected path

// Redirect if already logged in
if (isLoggedIn()) {
    header("Location: index.php"); // Redirect to index if already logged in
    exit();
}

// Direct redirect to reset password page
header("Location: resetPassword.php");
exit();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Student Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css"> <!-- Link to external CSS -->
</head>
<body class="auth-page"> <!-- Added class for specific styling -->
    <main class="form-card w-100">
        <div class="card">
            <div class="card-body">
                <div class="logo">
                    <img src="images/logo.png" alt="Student Tracker" class="logo-image">
                </div>
                <h1 class="h3 mb-4 fw-normal text-center">Forgot Password</h1>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php if (isset($_SESSION['reset_link_demo'])): ?>
                        <div class="alert alert-info">
                            <p>For demonstration purposes, your reset link is:</p>
                            <a href="<?php echo htmlspecialchars($_SESSION['reset_link_demo']); ?>" target="_blank"><?php echo htmlspecialchars($_SESSION['reset_link_demo']); ?></a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted mb-4 text-center">Enter your email address and we'll send you a link to reset your password.</p>

                    <form method="post" action="forgotPassword.php">
                        <div class="form-floating">
                            <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required>
                            <label for="email">Email address</label>
                        </div>

                        <button class="w-100 btn btn-lg btn-primary-gradient mt-3" type="submit">Send Reset Link</button>
                    </form>
                <?php endif; ?>

                <div class="text-center mt-4">
                    <p>Remember your password? <a href="login.php">Login here</a></p>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>