<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php'; // Assumes config.php is in the same directory

// Function to check if user is logged in
function isLoggedIn() {
    if (isset($_SESSION['userId'])) {
        return true;
    }

    // ✅ Auto-login from cookie if session is gone
    if (isset($_COOKIE['userId']) && isset($_COOKIE['username'])) {
        $_SESSION['userId'] = $_COOKIE['userId'];
        $_SESSION['username'] = $_COOKIE['username'];
        return true;
    }

    return false;
}

function getUserIdByEmail($email) {
    global $conn;
    $stmt = $conn->prepare("SELECT userId FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($userId);
    $stmt->fetch();
    $stmt->close();
    return $userId;
}

function getUsernameByEmail($email) {
    global $conn;
    $stmt = $conn->prepare("SELECT username FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($username);
    $stmt->fetch();
    $stmt->close();
    return $username;
}

// Function to redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        // Store intended URL to redirect after login
        $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'];
        $_SESSION['error'] = "Please log in to access this page";
        header("Location: login.php");
        exit();
    }
}

// Function to validate login credentials
function validateLogin($email, $password) {
    global $conn;

    $stmt = $conn->prepare("SELECT userId, username, email, password FROM users WHERE email = ?");
    if (!$stmt) {
        error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error);
        return false; // Indicate failure
    }
    $stmt->bind_param("s", $email);
    if (!$stmt->execute()) {
        error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        return false; // Indicate failure
    }
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            $_SESSION['userId'] = $user['userId'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            return true;
        }
    }
    return false;
}

// Function to register a new user
function registerUser($username, $email, $password) {
    global $conn;

    // Check if email already exists
    $stmt = $conn->prepare("SELECT userId FROM users WHERE email = ?");
    if (!$stmt) {
        error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error);
        return false;
    }
    $stmt->bind_param("s", $email);
    if (!$stmt->execute()) {
        error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        return false;
    }
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        return false; // Email already exists
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, createdAt, updatedAt) VALUES (?, ?, ?, NOW(), NOW())");
    if (!$stmt) {
        error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error);
        return false;
    }
    $stmt->bind_param("sss", $username, $email, $hashed_password);

    if ($stmt->execute()) {
        return true;
    } else {
        error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        return false;
    }
}

// Function to generate password reset token
function generateResetToken($email) {
    global $conn;

    $stmt = $conn->prepare("SELECT userId FROM users WHERE email = ?");
    if (!$stmt) { error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error); return false; }
    $stmt->bind_param("s", $email);
    if (!$stmt->execute()) { error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error); return false; }
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        return false; // Email doesn't exist
    }

    $token = bin2hex(random_bytes(32));

    // Delete any existing tokens for this email
    $stmt = $conn->prepare("DELETE FROM resetpassword WHERE email = ?");
    if (!$stmt) { error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error); return false; }
    $stmt->bind_param("s", $email);
    if (!$stmt->execute()) { error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error); return false; }

    // Store token in resetpassword table
    $stmt = $conn->prepare("INSERT INTO resetpassword (email, token, createdAt) VALUES (?, ?, NOW())");
    if (!$stmt) { error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error); return false; }
    $stmt->bind_param("ss", $email, $token);

    if ($stmt->execute()) {
        return $token;
    } else {
        error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        return false;
    }
}

// Function to verify reset token
function verifyResetToken($token) {
    global $conn;

    // You should add expiration logic here, e.g., check if NOW() - createdAt is within a certain time frame.
    // For this example, we'll just check if the token exists.
    $stmt = $conn->prepare("SELECT email FROM resetpassword WHERE token = ?");
    if (!$stmt) { error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error); return false; }
    $stmt->bind_param("s", $token);
    if (!$stmt->execute()) { error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error); return false; }
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $email = $row['email'];

        // Get userId by email
        $stmt2 = $conn->prepare("SELECT userId FROM users WHERE email = ?");
        if (!$stmt2) { error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error); return false; }
        $stmt2->bind_param("s", $email);
        if (!$stmt2->execute()) { error_log("Execute failed: (" . $stmt2->errno . ") " . $stmt2->error); return false; }
        $result2 = $stmt2->get_result();

        if ($result2->num_rows === 1) {
            $user = $result2->fetch_assoc();
            return $user['userId'];
        }
    }
    return false;
}

// Function to reset password
function resetPassword($user_id, $new_password) {
    global $conn;

    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET password = ?, updatedAt = NOW() WHERE userId = ?");
    if (!$stmt) { error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error); return false; }
    $stmt->bind_param("si", $hashed_password, $user_id);

    if ($stmt->execute()) {
        // Delete used token from resetpassword table
        $stmt = $conn->prepare("DELETE FROM resetpassword WHERE email = (SELECT email FROM users WHERE userId = ?)");
        if (!$stmt) { error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error); return false; }
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return true;
    } else {
        error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        return false;
    }
}

// Function to get user data (useful for profiles, not strictly required for basic auth flow)
function getUserData($user_id) {
    global $conn;

    $stmt = $conn->prepare("SELECT userId, username, email, createdAt, updatedAt FROM users WHERE userId = ?");
    if (!$stmt) { error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error); return false; }
    $stmt->bind_param("i", $user_id);
    if (!$stmt->execute()) { error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error); return false; }
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        return $result->fetch_assoc();
    }
    return false;
}

function resetPasswordByEmail($email, $new_password) {
    global $conn;

    // First, check if the email exists
    $stmt = $conn->prepare("SELECT userId FROM users WHERE email = ?");
    if (!$stmt) {
        error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error);
        return false;
    }
    $stmt->bind_param("s", $email);
    if (!$stmt->execute()) {
        error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        return false;
    }
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        return false; // Email not found
    }

    // Hash the new password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    // Update the password
    $stmt = $conn->prepare("UPDATE users SET password = ?, updatedAt = NOW() WHERE email = ?");
    if (!$stmt) {
        error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error);
        return false;
    }
    $stmt->bind_param("ss", $hashed_password, $email);

    if ($stmt->execute()) {
        return true;
    } else {
        error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        return false;
    }
}
?>