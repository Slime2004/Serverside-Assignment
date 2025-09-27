<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

requireLogin();

$userId = $_SESSION['userId'];
$transactionId = intval($_GET['id'] ?? 0);

if ($transactionId) {
    $stmt = $conn->prepare("DELETE FROM moneytransactions WHERE transactionId=? AND userId=?");
    $stmt->bind_param("ii", $transactionId, $userId);
    $stmt->execute();
}
header("Location: dashboard.php?success=delete");
exit();