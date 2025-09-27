<?php
// File: HabitTracker/view/habit_form.php
// Form for adding/editing habits

// Ensure variables are set
$isEdit = $isEdit ?? false;
$habit = $habit ?? [];
$categories = $categories ?? ['Other'];
$username = $username ?? $_SESSION['username'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit' : 'Add' ?> Habit - Student Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/style.css">
    <style>
        body { 
            background: linear-gradient(135deg, #FFDCD1 0%, #ffffff 100%);
            min-height: 100vh;
            padding-top: 80px;
        }
        .form-container {
            max-width: 600px;
            margin: 2rem auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .form-header i {
            font-size: 3rem;
            color: #FF6863;
            margin-bottom: 15px;
        }
        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid #E2E8F0;
            padding: 12px 15px;
        }
        .form-control:focus, .form-select:focus {
            border-color: #FF6863;
            box-shadow: 0 0 0 0.2rem rgba(255, 104, 99, 0.25);
        }
        .category-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        .category-pill {
            padding: 8px 16px;
            border: 2px solid #E2E8F0;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .category-pill:hover {
            border-color: #FF6863;
        }
        .category-pill.selected {
            background: #FF6863;
            color: white;
            border-color: #FF6863;
        }
        .btn-save, .btn-cancel {
            flex: 1;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            border: none;
        }
        .btn-save {
            background: linear-gradient(135deg, #FF6863, #FF8886);
            color: white;
        }
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 104, 99, 0.3);
        }
        .btn-cancel {
            background: white;
            color: #666;
            border: 2px solid #E2E8F0;
        }
        .btn-cancel:hover {
            border-color: #999;
            color: #333;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../../index.php">
                <img src="../../../images/logo2.png" alt="Logo" style="height: 40px;">
                Student Tracker
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="HabitDash.php">Back to Dashboard</a>
                <span class="nav-link">
                    <i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($username) ?>
                </span>
                <a class="nav-link" href="../../../logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="form-container">
            <div class="form-header">
                <i class="fas fa-seedling"></i>
                <h2><?= $isEdit ? 'Edit Habit' : 'Create New Habit' ?></h2>
                <p class="text-muted">Build a positive routine, one habit at a time</p>
            </div>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">
                        <i class="fas fa-bullseye me-2"></i>Habit Name *
                    </label>
                    <input type="text" class="form-control" name="habit_name" required maxlength="100"
                           placeholder="e.g., Drink 8 glasses of water"
                           value="<?= htmlspecialchars($habit['habit_name'] ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        <i class="fas fa-align-left me-2"></i>Description
                    </label>
                    <textarea class="form-control" name="description" rows="3"
                              placeholder="Why is this habit important to you?"><?= htmlspecialchars($habit['description'] ?? '') ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        <i class="fas fa-tag me-2"></i>Category
                    </label>
                    <input type="hidden" id="category" name="category" 
                           value="<?= htmlspecialchars($habit['category'] ?? 'Other') ?>">
                    <div class="category-pills">
                        <?php foreach ($categories as $cat): ?>
                            <div class="category-pill" onclick="selectCategory('<?= htmlspecialchars($cat) ?>')">
                                <?= htmlspecialchars($cat) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        <i class="fas fa-calendar-check me-2"></i>Frequency
                    </label>
                    <select class="form-select" name="frequency">
                        <option value="daily" <?= ($habit['frequency'] ?? 'daily') == 'daily' ? 'selected' : '' ?>>Daily</option>
                        <option value="weekly" <?= ($habit['frequency'] ?? '') == 'weekly' ? 'selected' : '' ?>>Weekly</option>
                        <option value="custom" <?= ($habit['frequency'] ?? '') == 'custom' ? 'selected' : '' ?>>Custom</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        <i class="fas fa-bullseye me-2"></i>Target Days per Week
                    </label>
                    <input type="number" class="form-control" name="target_days" min="1" max="7" 
                           value="<?= htmlspecialchars($habit['target_days'] ?? 7) ?>">
                </div>

                <div class="d-flex gap-3 mt-4">
                    <a href="HabitDash.php" class="btn-cancel">
                        <i class="fas fa-times me-2"></i>Cancel
                    </a>
                    <button type="submit" class="btn-save">
                        <i class="fas fa-check me-2"></i><?= $isEdit ? 'Update' : 'Create' ?> Habit
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectCategory(category) {
            document.getElementById('category').value = category;
            document.querySelectorAll('.category-pill').forEach(pill => {
                pill.classList.remove('selected');
                if (pill.textContent.trim() === category) {
                    pill.classList.add('selected');
                }
            });
        }
        
        // Initialize selected category on load
        window.onload = function() {
            const currentCategory = document.getElementById('category').value;
            selectCategory(currentCategory);
        };
    </script>
</body>
</html>