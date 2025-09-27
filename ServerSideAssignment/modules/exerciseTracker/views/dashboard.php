<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exercise Tracker Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <!-- Left: Brand -->
            <a class="navbar-brand d-flex align-items-center" href="../../index.php">
                <img src="../../images/logo2.png" alt="Student Tracker Logo" style="height: 40px;">
                Student Tracker
            </a>

            <!-- Toggle for mobile -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Right: Home + Modules + Logout -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <!-- Home -->
                    <li class="nav-item">
                        <a class="nav-link" href="../../index.php">Home</a>
                    </li>

                    <!-- Modules Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            Modules
                        </a>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item active" href="../exerciseTracker/dashboard.php">
                                    <i class="fas fa-dumbbell me-2"></i>Exercise Tracker
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="../diary/diary.php">
                                    <i class="fas fa-book-open me-2"></i>Diary Journal
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="../money/dashboard.php">
                                    <i class="fas fa-wallet me-2"></i>Money Tracker
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="../habitTracker/view/HabitDash.php">
                                    <i class="fas fa-bullseye me-2"></i>Habit Tracker
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- Logout -->
                    <li class="nav-item">
                        <a class="nav-link" href="../../logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h1><i class="fas fa-dumbbell me-2"></i>Exercise Tracker Dashboard</h1>
                <p class="text-muted">Welcome back, <?php echo htmlspecialchars($username); ?>!</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex gap-2 flex-wrap">
                    <a href="add_exercise.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add Exercise
                    </a>
                    <a href="view_exercise.php" class="btn btn-outline-primary">
                        <i class="fas fa-list me-2"></i>View All Exercises
                    </a>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <i class="fas fa-calendar-check fa-2x text-primary mb-2"></i>
                        <h5 class="card-title">Total Exercises</h5>
                        <h2 class="text-primary"><?php echo $stats['total_exercises'] ?: 0; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <i class="fas fa-clock fa-2x text-success mb-2"></i>
                        <h5 class="card-title">Total Minutes</h5>
                        <h2 class="text-success"><?php echo $stats['total_duration'] ?: 0; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <i class="fas fa-fire fa-2x text-warning mb-2"></i>
                        <h5 class="card-title">Total Calories</h5>
                        <h2 class="text-warning"><?php echo $stats['total_calories'] ?: 0; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <i class="fas fa-chart-line fa-2x text-info mb-2"></i>
                        <h5 class="card-title">Avg Duration</h5>
                        <h2 class="text-info"><?php echo round($stats['avg_duration'] ?: 0); ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Exercises -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-history me-2"></i>Recent Exercises</h5>
                        <?php if (count($recent_exercises) > 0): ?>
                            <a href="view_exercise.php" class="btn btn-sm btn-outline-primary">View All</a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_exercises)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-dumbbell fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No exercises yet</h5>
                                <p class="text-muted">Start your fitness journey today!</p>
                                <a href="add_exercise.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add Your First Exercise
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Exercise</th>
                                            <th>Type</th>
                                            <th>Duration</th>
                                            <th>Calories</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_exercises as $exercise): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($exercise['exercise_name']); ?></strong></td>
                                                <td><span class="badge bg-light text-dark"><?php echo htmlspecialchars($exercise['exercise_type']); ?></span></td>
                                                <td><?php echo $exercise['duration']; ?> min</td>
                                                <td><?php echo $exercise['calories']; ?> cal</td>
                                                <td><?php echo date('M j, Y', strtotime($exercise['date'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>