<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Exercise</title>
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
                    <a href="dashboard.php" class="btn btn-outline-secondary me-3">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div>
                        <h1><i class="fas fa-plus-circle me-2"></i>Add New Exercise</h1>
                        <p class="text-muted mb-0">Record your workout activity</p>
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
                                               placeholder="e.g., Morning Run" value="<?php echo htmlspecialchars($form_data['name'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="exercise_type" class="form-label">Exercise Type *</label>
                                        <select class="form-control" id="exercise_type" name="exercise_type" required>
                                            <option value="">Choose exercise type...</option>
                                            <?php foreach ($exercise_types as $type): ?>
                                                <option value="<?php echo $type; ?>" <?php echo (isset($form_data['type']) && $form_data['type'] == $type) ? 'selected' : ''; ?>>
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
                                               min="1" max="1440" placeholder="30" value="<?php echo $form_data['duration'] ?? ''; ?>" required>
                                        <div class="form-text">How long did you exercise?</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="calories" class="form-label">Calories Burned *</label>
                                        <input type="number" class="form-control" id="calories" name="calories" 
                                               min="0" placeholder="250" value="<?php echo $form_data['calories'] ?? ''; ?>" required>
                                        <div class="form-text">Approximate calories burned</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="date" class="form-label">Exercise Date *</label>
                                        <input type="date" class="form-control" id="date" name="date" 
                                               max="<?php echo date('Y-m-d'); ?>" 
                                               value="<?php echo $form_data['date'] ?? date('Y-m-d'); ?>" required>
                                        <div class="form-text">When did you exercise?</div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-2 justify-content-end">
                                <a href="dashboard.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                                <button type="submit" name="add_exercise" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add Exercise
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Quick Tips -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h6><i class="fas fa-lightbulb me-2"></i>Quick Tips</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-primary">Popular Exercises</h6>
                                <ul class="list-unstyled small">
                                    <li>• Running: 300-400 cal/hour</li>
                                    <li>• Cycling: 250-350 cal/hour</li>
                                    <li>• Swimming: 350-450 cal/hour</li>
                                    <li>• Weight Training: 200-300 cal/hour</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-success">Recording Tips</h6>
                                <ul class="list-unstyled small">
                                    <li>• Be honest with your time</li>
                                    <li>• Use fitness apps for accuracy</li>
                                    <li>• Record exercises immediately</li>
                                    <li>• Include warm-up time</li>
                                </ul>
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