<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Exercise</title>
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
                <a class="nav-link" href="view_exercise.php">My Exercises</a>
                <a class="nav-link" href="../../logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex align-items-center mb-4">
                    <a href="view_exercise.php" class="btn btn-outline-secondary me-3">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div>
                        <h1><i class="fas fa-edit me-2"></i>Edit Exercise</h1>
                        <p class="text-muted mb-0">Update your workout record</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-dumbbell me-2"></i>Exercise Details</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="exercise_name" class="form-label">Exercise Name *</label>
                                        <input type="text" class="form-control" id="exercise_name" name="exercise_name" 
                                               value="<?php echo htmlspecialchars($exercise['exercise_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="exercise_type" class="form-label">Exercise Type *</label>
                                        <select class="form-control" id="exercise_type" name="exercise_type" required>
                                            <option value="">Choose exercise type...</option>
                                            <?php foreach ($exercise_types as $type): ?>
                                                <option value="<?php echo $type; ?>" <?php echo ($exercise['exercise_type'] == $type) ? 'selected' : ''; ?>>
                                                    <?php echo $type; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="duration" class="form-label">Duration (minutes) *</label>
                                        <input type="number" class="form-control" id="duration" name="duration" 
                                               min="1" max="1440" value="<?php echo $exercise['duration']; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="calories" class="form-label">Calories Burned *</label>
                                        <input type="number" class="form-control" id="calories" name="calories" 
                                               min="0" value="<?php echo $exercise['calories']; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="date" class="form-label">Exercise Date *</label>
                                        <input type="date" class="form-control" id="date" name="date" 
                                               max="<?php echo date('Y-m-d'); ?>" 
                                               value="<?php echo $exercise['date']; ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-2 justify-content-end">
                                <a href="view_exercise.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                                <button type="submit" name="update_exercise" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Update Exercise
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Exercise Information -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h6><i class="fas fa-info-circle me-2"></i>Exercise Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <small class="text-muted">Created:</small><br>
                                <strong><?php echo date('M j, Y \a\t g:i A', strtotime($exercise['created_at'])); ?></strong>
                            </div>
                            <div class="col-md-6">
                                <small class="text-muted">Exercise ID:</small><br>
                                <code><?php echo $exercise['id']; ?></code>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>