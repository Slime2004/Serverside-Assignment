<?php
session_start();
require_once(__DIR__ . "/../../includes/config.php");
require_once(__DIR__ . "/../../includes/auth.php");
require_once(__DIR__ . "/../controller/HabitController.php");
require_once(__DIR__ . "/../model/HabitTracker.php");

requireLogin();

global $conn;
$controller = new HabitController($conn);
$habitModel = new Habit($conn);

// Get habit ID from URL
$habitId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$userId = $_SESSION['userId'];

// Fetch habit details
$habit = $habitModel->getHabitById($habitId, $userId);

if (!$habit) {
    $_SESSION['error_message'] = "Habit not found or you don't have permission to edit it.";
    header("Location: HabitDash.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $controller->editHabit($habitId, $_POST);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
        header("Location: HabitDash.php");
        exit();
    } else {
        $error = $result['message'];
    }
}

include(__DIR__ . "/../view/header.php");
?>

<div class="habit-container">
    <div class="page-header">
        <h1><i class="fas fa-edit"></i> Edit Habit</h1>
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
                           value="<?php echo htmlspecialchars($habit['habitName']); ?>">
                    <small>Give your habit a clear, actionable name</small>
                </div>
                
                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-align-left"></i> Description
                    </label>
                    <textarea id="description" name="description" rows="4" 
                              placeholder="Why is this habit important to you? What do you hope to achieve?"><?php echo htmlspecialchars($habit['description']); ?></textarea>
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
                            <option value="daily" <?php echo $habit['frequency'] === 'daily' ? 'selected' : ''; ?>>Daily</option>
                            <option value="weekly" <?php echo $habit['frequency'] === 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                            <option value="monthly" <?php echo $habit['frequency'] === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                        </select>
                        <small>How often do you want to track this habit?</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="targetDays">
                            <i class="fas fa-bullseye"></i> Target Days/Week
                        </label>
                        <input type="number" id="targetDays" name="targetDays" min="1" max="7" 
                               value="<?php echo htmlspecialchars($habit['targetDays']); ?>">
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
                            <input type="color" id="color" name="color" 
                                   value="<?php echo htmlspecialchars($habit['color']); ?>">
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
                            <?php
                            $icons = [
                                'fa-check' => 'âœ“ Check',
                                'fa-star' => 'â˜… Star',
                                'fa-heart' => 'â™¥ Heart',
                                'fa-bolt' => 'âš¡ Bolt',
                                'fa-book' => 'ðŸ“– Book',
                                'fa-dumbbell' => 'ðŸ’ª Exercise',
                                'fa-apple-alt' => 'ðŸŽ Healthy',
                                'fa-bed' => 'ðŸ› Sleep',
                                'fa-brain' => 'ðŸ§  Mind',
                                'fa-code' => 'ðŸ’» Code',
                                'fa-graduation-cap' => 'ðŸŽ“ Study',
                                'fa-tint' => 'ðŸ’§ Water',
                                'fa-running' => 'ðŸƒ Running',
                                'fa-pen' => 'âœï¸ Write',
                                'fa-music' => 'ðŸŽµ Music'
                            ];
                            foreach ($icons as $value => $label):
                            ?>
                            <option value="<?php echo $value; ?>" data-icon="<?php echo $value; ?>" 
                                    <?php echo $habit['icon'] === $value ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="icon-preview">
                            <i id="iconPreview" class="fas <?php echo htmlspecialchars($habit['icon']); ?>"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="habit-info">
                <h3>Habit Statistics</h3>
                <div class="stats-summary">
                    <?php
                    $stats = $habitModel->getHabitStats($habitId);
                    ?>
                    <div class="stat-box">
                        <i class="fas fa-calendar-check"></i>
                        <span>Created: <?php echo date('M d, Y', strtotime($habit['createdAt'])); ?></span>
                    </div>
                    <div class="stat-box">
                        <i class="fas fa-check-double"></i>
                        <span>Total Completions: <?php echo $stats['totalCompletions']; ?></span>
                    </div>
                    <div class="stat-box">
                        <i class="fas fa-fire"></i>
                        <span>Current Streak: <?php echo $stats['currentStreak']; ?> days</span>
                    </div>
                    <div class="stat-box">
                        <i class="fas fa-percentage"></i>
                        <span>30-Day Rate: <?php echo $stats['completionRate']; ?>%</span>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-danger" onclick="confirmDelete()">
                    <i class="fas fa-trash"></i> Delete Habit
                </button>
                <div>
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='HabitDash.php'">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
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

.habit-info {
    background: #f8f9fa;
    border-radius: 15px;
    padding: 1.5rem;
    margin: 2rem 0;
}

.habit-info h3 {
    color: var(--habit-dark);
    margin-bottom: 1.5rem;
}

.stats-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.stat-box {
    background: white;
    padding: 1rem;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.stat-box i {
    color: var(--habit-primary);
    font-size: 1.2rem;
}

.form-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 2rem;
}

.form-actions > div {
    display: flex;
    gap: 1rem;
}

.btn-danger {
    background: var(--habit-danger);
    color: white;
}

.btn-danger:hover {
    background: #b91c1c;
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

function confirmDelete() {
    if (confirm('Are you sure you want to delete this habit? This action cannot be undone.')) {
        // Create a form and submit delete request
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '../controller/HabitController.php';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';
        
        const habitIdInput = document.createElement('input');
        habitIdInput.type = 'hidden';
        habitIdInput.name = 'habitId';
        habitIdInput.value = '<?php echo $habitId; ?>';
        
        form.appendChild(actionInput);
        form.appendChild(habitIdInput);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php include(__DIR__ . "/../view/footer.php"); ?>