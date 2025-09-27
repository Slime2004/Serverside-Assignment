<?php
session_start();
require_once(__DIR__ . "/../../../includes/config.php");
require_once(__DIR__ . "/../../../includes/auth.php");
require_once(__DIR__ . "/controller/HabitController.php");

requireLogin();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    global $conn;
    $controller = new HabitController($conn);
    
    $result = $controller->addHabit($_POST);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
        header("Location: HabitDash.php");
        exit();
    } else {
        $error = $result['message'];
    }
}

include(__DIR__ . "/view/header.php");
?>

<div class="habit-container">
    <div class="page-header">
        <h1><i class="fas fa-plus-circle"></i> Add New Habit</h1>
        <a href="HabitDash.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <div class="form-container">
        <form method="POST" action="" class="habit-form">
            <div class="form-section">
                <h3>Basic Information</h3>
                
                <div class="form-group">
                    <label for="habitName">
                        <i class="fas fa-tag"></i> Habit Name *
                    </label>
                    <input type="text" id="habitName" name="habitName" required 
                           placeholder="e.g., Drink 8 glasses of water" 
                           value="<?php echo isset($_POST['habitName']) ? htmlspecialchars($_POST['habitName']) : ''; ?>">
                    <small>Give your habit a clear, actionable name</small>
                </div>
                
                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-align-left"></i> Description
                    </label>
                    <textarea id="description" name="description" rows="4" 
                              placeholder="Why is this habit important to you? What do you hope to achieve?"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    <small>Add context or motivation for this habit</small>
                </div>
            </div>

            <div class="form-section">
                <h3>Tracking Settings</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="frequency">
                            <i class="fas fa-calendar-alt"></i> Frequency
                        </label>
                        <select id="frequency" name="frequency">
                            <option value="daily" <?php echo (isset($_POST['frequency']) && $_POST['frequency'] === 'daily') ? 'selected' : ''; ?>>Daily</option>
                            <option value="weekly" <?php echo (isset($_POST['frequency']) && $_POST['frequency'] === 'weekly') ? 'selected' : ''; ?>>Weekly</option>
                            <option value="monthly" <?php echo (isset($_POST['frequency']) && $_POST['frequency'] === 'monthly') ? 'selected' : ''; ?>>Monthly</option>
                        </select>
                        <small>How often do you want to track this habit?</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="targetDays">
                            <i class="fas fa-bullseye"></i> Target Days/Week
                        </label>
                        <input type="number" id="targetDays" name="targetDays" min="1" max="7" value="7">
                        <small>How many days per week is your goal?</small>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3>Appearance</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="color">
                            <i class="fas fa-palette"></i> Color Theme
                        </label>
                        <div class="color-picker">
                            <input type="color" id="color" name="color" value="#FF6863">
                            <div class="color-presets">
                                <button type="button" class="color-preset" style="background: #FF6863" onclick="setColor('#FF6863')"></button>
                                <button type="button" class="color-preset" style="background: #00b4d8" onclick="setColor('#00b4d8')"></button>
                                <button type="button" class="color-preset" style="background: #52b788" onclick="setColor('#52b788')"></button>
                                <button type="button" class="color-preset" style="background: #f77f00" onclick="setColor('#f77f00')"></button>
                                <button type="button" class="color-preset" style="background: #764ba2" onclick="setColor('#764ba2')"></button>
                                <button type="button" class="color-preset" style="background: #d62828" onclick="setColor('#d62828')"></button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="icon">
                            <i class="fas fa-icons"></i> Icon
                        </label>
                        <select id="icon" name="icon" class="icon-select">
                            <option value="fa-check" data-icon="fa-check">âœ“ Check</option>
                            <option value="fa-star" data-icon="fa-star">â˜… Star</option>
                            <option value="fa-heart" data-icon="fa-heart">â™¥ Heart</option>
                            <option value="fa-bolt" data-icon="fa-bolt">âš¡ Bolt</option>
                            <option value="fa-book" data-icon="fa-book">ðŸ“– Book</option>
                            <option value="fa-dumbbell" data-icon="fa-dumbbell">ðŸ’ª Exercise</option>
                            <option value="fa-apple-alt" data-icon="fa-apple-alt">ðŸŽ Healthy</option>
                            <option value="fa-bed" data-icon="fa-bed">ðŸ› Sleep</option>
                            <option value="fa-brain" data-icon="fa-brain">ðŸ§  Mind</option>
                            <option value="fa-code" data-icon="fa-code">ðŸ’» Code</option>
                            <option value="fa-graduation-cap" data-icon="fa-graduation-cap">ðŸŽ“ Study</option>
                            <option value="fa-tint" data-icon="fa-tint">ðŸ’§ Water</option>
                            <option value="fa-running" data-icon="fa-running">ðŸƒ Running</option>
                            <option value="fa-pen" data-icon="fa-pen">âœï¸ Write</option>
                            <option value="fa-music" data-icon="fa-music">ðŸŽµ Music</option>
                        </select>
                        <div class="icon-preview">
                            <i id="iconPreview" class="fas fa-check"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='HabitDash.php'">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Create Habit
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.form-container {
    background: white;
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
}

.habit-form {
    max-width: 800px;
    margin: 0 auto;
}

.form-section {
    margin-bottom: 2rem;
    padding-bottom: 2rem;
    border-bottom: 1px solid #e9ecef;
}

.form-section:last-of-type {
    border-bottom: none;
}

.form-section h3 {
    color: var(--habit-dark);
    margin-bottom: 1.5rem;
}

.form-group small {
    display: block;
    margin-top: 0.25rem;
    color: #6c757d;
    font-size: 0.85rem;
}

.color-picker {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.color-presets {
    display: flex;
    gap: 0.5rem;
}

.color-preset {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    border: 2px solid #fff;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    cursor: pointer;
    transition: transform 0.2s;
}

.color-preset:hover {
    transform: scale(1.2);
}

.icon-select {
    width: 100%;
}

.icon-preview {
    margin-top: 1rem;
    text-align: center;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 10px;
}

.icon-preview i {
    font-size: 2rem;
    color: var(--habit-primary);
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
    margin-top: 2rem;
}

.alert {
    padding: 1rem;
    border-radius: 10px;
    margin-bottom: 1.5rem;
}

.alert-danger {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
</style>

<script>
function setColor(color) {
    document.getElementById('color').value = color;
}

// Update icon preview when selection changes
document.getElementById('icon').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const iconClass = selectedOption.getAttribute('data-icon');
    document.getElementById('iconPreview').className = 'fas ' + iconClass;
});

// Set initial icon preview
document.addEventListener('DOMContentLoaded', function() {
    const iconSelect = document.getElementById('icon');
    const selectedOption = iconSelect.options[iconSelect.selectedIndex];
    const iconClass = selectedOption.getAttribute('data-icon');
    document.getElementById('iconPreview').className = 'fas ' + iconClass;
});
</script>

<?php include(__DIR__ . "/view/footer.php"); ?>