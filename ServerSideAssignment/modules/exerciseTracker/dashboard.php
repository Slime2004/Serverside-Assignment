<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once 'models/Exercise.php';
require_once 'controllers/ExerciseController.php';

$controller = new ExerciseController($conn);
$controller->dashboard();
?>