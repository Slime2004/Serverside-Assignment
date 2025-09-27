<?php
// File: HabitTracker/view/HabitDash.php
// Updated version using MVC architecture

session_start();
require_once '../../../includes/config.php';
require_once '../../../includes/auth.php';
require_once '../controller/HabitController.php';

// Check if user is logged in
requireLogin();

// Initialize controller
$userId = $_SESSION['userId'];
$username = $_SESSION['username'] ?? 'User';
$controller = new HabitController($conn, $userId);

// Get action from request
$action = $_GET['action'] ?? 'dashboard';

// Handle AJAX requests
if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $controller->handleAjaxRequest('toggle', $data);
    exit;
}

// Handle different actions
switch($action) {
    case 'delete':
        $id = $_GET['id'] ?? 0;
        $result = $controller->deleteHabit($id);
        if ($result['success']) {
            $_SESSION['success'] = $result['message'];
        } else {
            $_SESSION['error'] = $result['message'];
        }
        header('Location: HabitDash.php');
        exit;
        
    case 'add':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $controller->addHabit($_POST);
            
            if ($result['success']) {
                $_SESSION['success'] = $result['message'];
                header('Location: HabitDash.php');
                exit;
            } else {
                $error = $result['message'];
            }
        }
        
        $categories = $controller->getCategories();
        $habit = null;
        $isEdit = false;
        include 'habit_form.php';
        exit;
        
    case 'edit':
        $id = $_GET['id'] ?? 0;
        $habit = $controller->getHabitDetails($id);
        
        if (!$habit) {
            $_SESSION['error'] = 'Habit not found';
            header('Location: HabitDash.php');
            exit;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $controller->editHabit($id, $_POST);
            
            if ($result['success']) {
                $_SESSION['success'] = $result['message'];
                header('Location: HabitDash.php');
                exit;
            } else {
                $error = $result['message'];
            }
        }
        
        $categories = $controller->getCategories();
        $isEdit = true;
        include 'habit_form.php';
        exit;
        
    default:
        // Dashboard view
        $date = $_GET['date'] ?? date('Y-m-d');
        $filter = $_GET['filter'] ?? 'all';
        
        // Get dashboard data from controller
        $dashboardData = $controller->dashboard($date, $filter);
        
        $habits = $dashboardData['habits'];
        $dailyHabits = $dashboardData['dailyHabits'];
        $weeklyHabits = $dashboardData['weeklyHabits'];
        $stats = $dashboardData['stats'];
        break;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Habit Tracker - Student Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/style.css">
    <style>
        body { 
            background: linear-gradient(135deg, #F5F7FA 0%, #98a5bbff 100%);
            min-height: 100vh;
            padding-top: 100px;
        }
        /* Main layout container with margins */
        .main-wrapper {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 40px;
        }
        .main-container {
            display: flex;
            gap: 25px;
            margin-top: 20px;
        }
        /* Left sidebar for stats cards */
        .stats-sidebar {
            flex: 0 0 250px;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .stats-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 5px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease;
        }
        .stats-card:hover { 
            transform: translateY(-3px); 
        }
        .stats-number {
            font-size: 2rem;
            font-weight: bold;
            color: #FF6863;
        }
        .stats-label {
            color: #666;
            font-size: 0.85rem;
            margin-bottom: 3px;
        }
        .stats-icon {
            font-size: 1.5rem;
            opacity: 0.25;
        }
        /* Completion rate chart */
        .completion-chart {
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px solid #eee;
        }
        .chart-bars {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            height: 60px;
            margin-bottom: 8px;
            gap: 4px;
        }
        .chart-bar-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100%;
            justify-content: flex-end;
        }
        .chart-bar {
            width: 100%;
            background: linear-gradient(to top, #FFD6D1, #FF6863);
            border-radius: 3px 3px 0 0;
            transition: all 0.3s ease;
            position: relative;
            min-height: 3px;
        }
        .chart-bar.today {
            background: linear-gradient(to top, #FF6863, #FF4444);
            box-shadow: 0 0 8px rgba(255, 104, 99, 0.4);
        }
        .chart-bar:hover {
            transform: scaleY(1.1);
        }
        .chart-value {
            position: absolute;
            top: -18px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.65rem;
            font-weight: 600;
            color: #FF6863;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .chart-bar-wrapper:hover .chart-value {
            opacity: 1;
        }
        .chart-labels {
            display: flex;
            justify-content: space-between;
            gap: 4px;
        }
        .chart-label {
            flex: 1;
            text-align: center;
            font-size: 0.65rem;
            color: #999;
            font-weight: 500;
        }
        .chart-label.today {
            color: #FF6863;
            font-weight: 700;
        }
        .rate-comparison {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 8px;
            font-size: 0.75rem;
            color: #666;
        }
        .rate-change {
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 3px;
        }
        .rate-change.up {
            color: #4CAF50;
        }
        .rate-change.down {
            color: #F44336;
        }
        .rate-change.same {
            color: #999;
        }
        /* Right content area */
        .content-area {
            flex: 1;
            min-width: 0;
            max-width: 900px;
        }
        /* Date and filter controls */
        .controls-bar {
            background: white;
            border-radius: 10px;
            padding: 12px 18px;
            margin-bottom: 18px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.06);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        .date-display {
            font-weight: 600;
            color: #333;
            font-size: 1.1rem;
        }
        .controls-group {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        /* Filter buttons */
        .filter-btn-group {
            display: flex;
            gap: 10px;
        }
        .filter-btn {
            padding: 8px 16px;
            border: 2px solid #E2E8F0;
            background: white;
            border-radius: 20px;
            color: #666;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .filter-btn:hover {
            border-color: #FF6863;
            color: #FF6863;
        }
        .filter-btn.active {
            background: #FF6863;
            color: white;
            border-color: #FF6863;
        }
        /* Habit sections */
        .habit-section {
            background: white;
            border-radius: 12px;
            margin-bottom: 15px;
            overflow: hidden;
            box-shadow: 0 3px 5px rgba(0, 0, 0, 0.08);
        }
        .section-header {
            padding: 12px 18px;
            color: white;
            font-weight: 600;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .section-header.daily {
            background: linear-gradient(135deg, #FF6863, #FF8886);
        }
        .section-header.weekly {
            background: linear-gradient(135deg, #00BCD4, #0097A7);
        }
        .section-content {
            padding: 15px;
        }
        /* Habit cards - more compact */
        .habit-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 12px 15px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        .habit-card:hover {
            transform: translateX(3px);
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.12);
            border-left-color: #FF6863;
        }
        .habit-card:last-child {
            margin-bottom: 0;
        }
        .habit-checkbox {
            width: 25px;
            height: 25px;
            border: 2.5px solid #FF6863;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .habit-checkbox.completed {
            background: #FF6863;
        }
        .habit-checkbox.completed::after {
            content: '\2713';
            color: white;
            font-weight: bold;
            font-size: 0.8rem;
        }
        .habit-card h5 {
            font-size: 1rem;
            margin-bottom: 0.25rem;
        }
        .habit-card p {
            font-size: 0.85rem;
            margin-bottom: 0.25rem;
        }
        .habit-card small {
            font-size: 0.75rem;
        }
        /* Add habit button */
        .add-habit-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FF6863, #FF8886);
            color: white;
            border: none;
            box-shadow: 0 4px 12px rgba(255, 104, 99, 0.4);
            transition: all 0.3s ease;
            font-size: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            z-index: 1000;
        }
        .add-habit-btn:hover {
            transform: scale(1.1);
            color: white;
        }
        /* Empty states */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }
        .empty-state i {
            font-size: 3rem;
            color: #FFD6D1;
            margin-bottom: 15px;
        }
        .btn-primary-gradient {
            background: linear-gradient(135deg, #FF6863, #FF8886);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            text-decoration: none;
        }
        .btn-primary-gradient:hover {
            color: white;
            transform: translateY(-2px);
        }
        /* Responsive design */
        @media (max-width: 1200px) {
            .main-wrapper {
                padding: 0 25px;
            }
        }
        @media (max-width: 992px) {
            .main-wrapper {
                padding: 0 20px;
            }
            .main-container {
                flex-direction: column;
            }
            .stats-sidebar {
                flex: 1;
                flex-direction: row;
                overflow-x: auto;
                gap: 12px;
                padding-bottom: 8px;
            }
            .stats-card {
                min-width: 180px;
            }
            .content-area {
                max-width: 100%;
            }
        }
        @media (max-width: 576px) {
            .main-wrapper {
                padding: 0 15px;
            }
            .controls-bar {
                flex-direction: column;
                align-items: stretch;
            }
            .controls-group {
                flex-direction: column;
                width: 100%;
            }
            .filter-btn-group {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top">
        <div class="container">
            <!-- Brand -->
            <a class="navbar-brand d-flex align-items-center" href="../../index.php">
                <img src="../../../images/logo2.png" alt="Student Tracker Logo" style="height: 40px;">
                Student Tracker
            </a>

            <!-- Toggle for mobile -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Links -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <!-- Home -->
                    <li class="nav-item">
                        <a class="nav-link" href="../../../index.php">Home</a>
                    </li>

                    <!-- Modules Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            Modules
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../../exerciseTracker/dashboard.php"><i class="fas fa-dumbbell me-2"></i>Exercise Tracker</a></li>
                            <li><a class="dropdown-item" href="../../diary/diary.php"><i class="fas fa-book-open me-2"></i>Diary Journal</a></li>
                            <li><a class="dropdown-item" href="../../money/dashboard.php"><i class="fas fa-wallet me-2"></i>Money Tracker</a></li>
                            <li><a class="dropdown-item active" href="..../habitTracker/view/HabitDash.php"><i class="fas fa-bullseye me-2"></i>Habit Tracker</a></li>
                        </ul>
                    </li>

                    <!-- Logout -->
                    <li class="nav-item">
                        <a class="nav-link" href="../../../logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="main-wrapper">
        <!-- Header -->
        <div class="row mb-3">
            <div class="col-12">
                <h1 class="fw-bold">
                    <i class="fas fa-bullseye text-primary me-2"></i>Habit Tracker
                </h1>
                <p class="text-muted mb-0">Build positive routines and track your daily progress</p>
            </div>
        </div>

        <!-- Date Controls and Filters -->
        <div class="controls-bar">
            <div class="date-display">
                Habits for <?= date('M d, Y', strtotime($date)) ?>
            </div>
            <div class="controls-group">
                <input type="date" class="form-control" style="width: auto;" 
                       value="<?= htmlspecialchars($date) ?>" 
                       onchange="updateFilters(this.value, '<?= $filter ?>')">
                <div class="filter-btn-group">
                    <a href="?date=<?= $date ?>&filter=all" 
                       class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">
                        <i class="fas fa-th"></i> All
                    </a>
                    <a href="?date=<?= $date ?>&filter=daily" 
                       class="filter-btn <?= $filter === 'daily' ? 'active' : '' ?>">
                        <i class="fas fa-calendar-day"></i> Daily
                    </a>
                    <a href="?date=<?= $date ?>&filter=weekly" 
                       class="filter-btn <?= $filter === 'weekly' ? 'active' : '' ?>">
                        <i class="fas fa-calendar-week"></i> Weekly
                    </a>
                </div>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($_SESSION['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($_SESSION['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- Main Content Area -->
        <div class="main-container">
            <!-- Left Sidebar - Stats Cards -->
            <div class="stats-sidebar">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="stats-label">Total Habits</p>
                            <div class="stats-number"><?= $stats['total'] ?></div>
                        </div>
                        <i class="fas fa-list-check stats-icon text-primary"></i>
                    </div>
                </div>
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="stats-label">Completed Today</p>
                            <div class="stats-number"><?= $stats['completed'] ?></div>
                        </div>
                        <i class="fas fa-check-circle stats-icon text-success"></i>
                    </div>
                </div>
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="stats-label">Completion Rate</p>
                            <div class="stats-number"><?= $stats['rate'] ?>%</div>
                        </div>
                        <i class="fas fa-chart-line stats-icon text-info"></i>
                    </div>
                    
                    <!-- Weekly completion chart (Sunday to Saturday) -->
                    <div class="completion-chart">
                        <div class="chart-bars">
                            <?php foreach ($stats['weekData'] as $day): ?>
                                <div class="chart-bar-wrapper">
                                    <div class="chart-bar <?= $day['isToday'] ? 'today' : '' ?>" 
                                         style="height: <?= max(3, $day['rate']) ?>%;"
                                         title="<?= $day['day'] ?>: <?= $day['rate'] ?>%">
                                        <span class="chart-value"><?= $day['rate'] ?>%</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="chart-labels">
                            <?php foreach ($stats['weekData'] as $day): ?>
                                <div class="chart-label <?= $day['isToday'] ? 'today' : '' ?>">
                                    <?= $day['day'] ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php 
                        // Calculate yesterday's rate for comparison
                        $yesterdayRate = 0;
                        $todayIndex = -1;
                        foreach ($stats['weekData'] as $index => $day) {
                            if ($day['isToday']) {
                                $todayIndex = $index;
                                if ($index > 0) {
                                    $yesterdayRate = $stats['weekData'][$index - 1]['rate'];
                                }
                                break;
                            }
                        }
                        $rateChange = $stats['rate'] - $yesterdayRate;
                        ?>
                        
                        <?php if ($todayIndex > 0): ?>
                            <div class="rate-comparison">
                                <span>vs yesterday:</span>
                                <?php if ($rateChange > 0): ?>
                                    <span class="rate-change up">
                                        <i class="fas fa-arrow-up"></i>
                                        +<?= $rateChange ?>%
                                    </span>
                                <?php elseif ($rateChange < 0): ?>
                                    <span class="rate-change down">
                                        <i class="fas fa-arrow-down"></i>
                                        <?= $rateChange ?>%
                                    </span>
                                <?php else: ?>
                                    <span class="rate-change same">
                                        <i class="fas fa-minus"></i>
                                        Same
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Content - Habits -->
            <div class="content-area">
                <?php if (empty($habits)): ?>
                    <div class="habit-section">
                        <div class="empty-state">
                            <i class="fas fa-seedling"></i>
                            <h3>No habits yet</h3>
                            <p>Start building positive routines by adding your first habit!</p>
                            <a href="?action=add" class="btn btn-primary-gradient">
                                <i class="fas fa-plus me-2"></i>Add Your First Habit
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Daily Habits Section -->
                    <?php if ($filter === 'all' || $filter === 'daily'): ?>
                        <div class="habit-section">
                            <div class="section-header daily">
                                <i class="fas fa-calendar-day"></i>
                                Daily Habits (<?= count($dailyHabits) ?>)
                            </div>
                            <div class="section-content">
                                <?php if (empty($dailyHabits)): ?>
                                    <div class="empty-state">
                                        <i class="fas fa-calendar-day"></i>
                                        <p>No daily habits yet</p>
                                        <a href="?action=add" class="btn btn-sm btn-primary-gradient">
                                            <i class="fas fa-plus"></i> Add Daily Habit
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($dailyHabits as $habit): ?>
                                        <div class="habit-card">
                                            <div class="d-flex align-items-center">
                                                <div class="habit-checkbox <?= ($habit['completed'] ?? false) ? 'completed' : '' ?>" 
                                                     onclick="toggleHabit(<?= $habit['habit_id'] ?>, '<?= htmlspecialchars($date) ?>')">
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h5 class="mb-1">
                                                        <?= htmlspecialchars($habit['habit_name']) ?>
                                                        <?php if (($habit['streak'] ?? 0) > 0): ?>
                                                            <span class="badge bg-warning ms-1" style="font-size: 0.7rem;">
                                                                <i class="fas fa-fire"></i> <?= $habit['streak'] ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </h5>
                                                    <p class="text-muted mb-0"><?= htmlspecialchars($habit['description'] ?? '') ?></p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-tag me-1"></i><?= htmlspecialchars($habit['category'] ?? 'Other') ?>
                                                        â€¢ <?= $habit['total_completions'] ?? 0 ?> times
                                                    </small>
                                                </div>
                                                <div class="dropdown">
                                                    <button class="btn btn-sm" data-bs-toggle="dropdown">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li><a class="dropdown-item" href="?action=edit&id=<?= $habit['habit_id'] ?>">
                                                            <i class="fas fa-edit me-2"></i>Edit
                                                        </a></li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li><a class="dropdown-item text-danger" href="#" 
                                                               onclick="deleteHabit(<?= $habit['habit_id'] ?>); return false;">
                                                            <i class="fas fa-trash me-2"></i>Delete
                                                        </a></li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Weekly Habits Section -->
                    <?php if ($filter === 'all' || $filter === 'weekly'): ?>
                        <div class="habit-section">
                            <div class="section-header weekly">
                                <i class="fas fa-calendar-week"></i>
                                Weekly Habits (<?= count($weeklyHabits) ?>)
                            </div>
                            <div class="section-content">
                                <?php if (empty($weeklyHabits)): ?>
                                    <div class="empty-state">
                                        <i class="fas fa-calendar-week"></i>
                                        <p>No weekly habits yet</p>
                                        <a href="?action=add" class="btn btn-sm btn-primary-gradient">
                                            <i class="fas fa-plus"></i> Add Weekly Habit
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($weeklyHabits as $habit): ?>
                                        <div class="habit-card">
                                            <div class="d-flex align-items-center">
                                                <div class="habit-checkbox <?= ($habit['completed'] ?? false) ? 'completed' : '' ?>" 
                                                     onclick="toggleHabit(<?= $habit['habit_id'] ?>, '<?= htmlspecialchars($date) ?>')">
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h5 class="mb-1">
                                                        <?= htmlspecialchars($habit['habit_name']) ?>
                                                        <?php if (($habit['streak'] ?? 0) > 0): ?>
                                                            <span class="badge bg-warning ms-1" style="font-size: 0.7rem;">
                                                                <i class="fas fa-fire"></i> <?= $habit['streak'] ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </h5>
                                                    <p class="text-muted mb-0"><?= htmlspecialchars($habit['description'] ?? '') ?></p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-tag me-1"></i><?= htmlspecialchars($habit['category'] ?? 'Other') ?>
                                                        â€¢ Target: <?= $habit['target_days'] ?? 7 ?>/week
                                                        â€¢ <?= $habit['total_completions'] ?? 0 ?> times
                                                    </small>
                                                </div>
                                                <div class="dropdown">
                                                    <button class="btn btn-sm" data-bs-toggle="dropdown">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li><a class="dropdown-item" href="?action=edit&id=<?= $habit['habit_id'] ?>">
                                                            <i class="fas fa-edit me-2"></i>Edit
                                                        </a></li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li><a class="dropdown-item text-danger" href="#" 
                                                               onclick="deleteHabit(<?= $habit['habit_id'] ?>); return false;">
                                                            <i class="fas fa-trash me-2"></i>Delete
                                                        </a></li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Habit Button -->
    <a href="?action=add" class="add-habit-btn">
        <i class="fas fa-plus"></i>
    </a>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleHabit(habitId, date) {
            fetch('HabitDash.php?action=toggle', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({habit_id: habitId, date: date})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) location.reload();
            })
            .catch(error => console.error('Error:', error));
        }

        function deleteHabit(id) {
            if (confirm('Are you sure you want to delete this habit?')) {
                window.location.href = '?action=delete&id=' + id;
            }
        }

        function updateFilters(date, filter) {
            window.location.href = '?date=' + date + '&filter=' + filter;
        }
    </script>
</body>
</html>