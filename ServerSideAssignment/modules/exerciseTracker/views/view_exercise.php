<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Exercises</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="../../index.php">
                <img src="../../images/logo2.png" alt="Logo" style="height: 40px;">
                Student Tracker
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="add_exercise.php">Add Exercise</a>
                <a class="nav-link" href="../../logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1><i class="fas fa-list me-2"></i>My Exercises</h1>
                        <p class="text-muted mb-0">All your workout records</p>
                    </div>
                    <div>
                        <a href="add_exercise.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Add Exercise
                        </a>
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-info alert-dismissible fade show">
                <i class="fas fa-info-circle me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Summary Stats -->
        <?php if ($total_exercises > 0): ?>
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Total Exercises</h5>
                        <h3 class="text-primary"><?php echo $total_exercises; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Total Duration</h5>
                        <h3 class="text-success"><?php echo $total_duration; ?> min</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Total Calories</h5>
                        <h3 class="text-warning"><?php echo $total_calories; ?> cal</h3>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Exercise List -->
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-dumbbell me-2"></i>Exercise Records</h5>
            </div>
            <div class="card-body">
                <?php if (empty($exercises)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-dumbbell fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No exercises recorded yet</h4>
                        <p class="text-muted mb-4">Start your fitness journey by adding your first exercise!</p>
                        <a href="add_exercise.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-plus me-2"></i>Add Your First Exercise
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Exercise Name</th>
                                    <th>Type</th>
                                    <th>Duration</th>
                                    <th>Calories</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($exercises as $exercise): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($exercise['exercise_name']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark">
                                                <?php echo htmlspecialchars($exercise['exercise_type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <i class="fas fa-clock text-muted me-1"></i>
                                            <?php echo $exercise['duration']; ?> min
                                        </td>
                                        <td>
                                            <i class="fas fa-fire text-warning me-1"></i>
                                            <?php echo $exercise['calories']; ?> cal
                                        </td>
                                        <td>
                                            <i class="fas fa-calendar text-muted me-1"></i>
                                            <?php echo date('M j, Y', strtotime($exercise['date'])); ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="edit_exercise.php?id=<?php echo $exercise['id']; ?>" 
                                                   class="btn btn-outline-primary" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="POST" style="display: inline;" 
                                                      onsubmit="return confirm('Are you sure you want to delete this exercise?')">
                                                    <input type="hidden" name="exercise_id" value="<?php echo $exercise['id']; ?>">
                                                    <button type="submit" name="delete_exercise" 
                                                            class="btn btn-outline-danger" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Exercise Summary by Type -->
                    <?php if (!empty($exercise_types)): ?>
                    <div class="mt-4">
                        <h6><i class="fas fa-chart-pie me-2"></i>Exercise Types Summary</h6>
                        <div class="row">
                            <?php foreach ($exercise_types as $type_name => $data): ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="card border-left-primary h-100">
                                        <div class="card-body">
                                            <h6 class="card-title"><?php echo htmlspecialchars($type_name); ?></h6>
                                            <div class="small text-muted">
                                                <div><i class="fas fa-check-circle me-1"></i><?php echo $data['count']; ?> sessions</div>
                                                <div><i class="fas fa-clock me-1"></i><?php echo $data['duration']; ?> minutes</div>
                                                <div><i class="fas fa-fire me-1"></i><?php echo $data['calories']; ?> calories</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>