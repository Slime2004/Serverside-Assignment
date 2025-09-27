<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

requireLogin();

$userId = $_SESSION['userId'];
$error = '';
$success = '';
$month = $_GET['month'] ?? date('Y-m-01'); // Use first day of month for date

// Fetch categories for this user
$categories = [];
$stmt = $conn->prepare("SELECT categoryId, categoryName FROM moneycategories WHERE userId=? ORDER BY categoryName");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $categories[] = $row;
}

// Handle budget submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $month = $_POST['month'];
    foreach ($_POST['budget'] as $categoryId => $limitAmount) {
        $limitAmount = floatval($limitAmount);
        if ($limitAmount < 0) $limitAmount = 0;
        // Upsert (insert or update) the budget
        $stmt = $conn->prepare("INSERT INTO moneybudgets (userId, categoryId, month, limitAmount) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE limitAmount=?");
        $stmt->bind_param("iisdd", $userId, $categoryId, $month, $limitAmount, $limitAmount);
        $stmt->execute();
    }
    $success = "Budgets saved successfully!";
}

// Fetch budgets for this month
$budgets = [];
$stmt = $conn->prepare("SELECT categoryId, limitAmount FROM moneybudgets WHERE userId=? AND month=?");
$stmt->bind_param("is", $userId, $month);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $budgets[$row['categoryId']] = $row['limitAmount'];
}

// Fetch spent per category for this month
$spent = [];
$stmt = $conn->prepare("SELECT categoryId, SUM(amount) as spent FROM moneytransactions WHERE userId=? AND type='expense' AND DATE_FORMAT(date, '%Y-%m')=DATE_FORMAT(?, '%Y-%m') GROUP BY categoryId");
$stmt->bind_param("is", $userId, $month);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $spent[$row['categoryId']] = $row['spent'];
}

// Calculate total budget and spent
$totalBudget = 0;
$totalSpent = 0;
foreach ($categories as $cat) {
    $catId = $cat['categoryId'];
    $catBudget = $budgets[$catId] ?? 0;
    $catSpent = $spent[$catId] ?? 0;
    $totalBudget += $catBudget;
    $totalSpent += $catSpent;
}
$totalRemaining = $totalBudget - $totalSpent;
$totalPercentage = $totalBudget > 0 ? ($totalSpent / $totalBudget) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Budget - Money Tracker</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Money Tracker</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="add.php">Add Transaction</a>
                <a class="nav-link" href="summary.php">Summary</a>
                <a class="nav-link" href="categories.php">Categories</a>
                <a class="nav-link" href="budget.php">Budget</a>
                <a class="nav-link" href="recurring.php">Recurring</a>
                <a class="nav-link" href="export.php">Export</a>
                <a class="nav-link" href="../../logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container money-tracker-container animated-bg">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="page-title">Monthly Budgets</h1>
            <a href="dashboard.php" class="btn btn-outline-secondary hover-lift">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php elseif ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <div class="month-selector glass-card mb-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-calendar-alt me-2 text-primary"></i>
                        <label class="form-label mb-0 me-3">Select Month:</label>
                        <input type="month" name="month" class="form-control" value="<?php echo htmlspecialchars(date('Y-m', strtotime($month))); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary-gradient">
                        <i class="fas fa-save me-2"></i>Save All Budgets
                    </button>
                </div>
            </div>

            <div class="total-budget-card stat-animate">
                <div class="total-budget-title">Total Budget Overview</div>
                <div class="total-budget-amount">RM <?php echo number_format($totalBudget, 2); ?></div>
                <div class="total-budget-progress">
                    <div class="total-budget-progress-bar" style="width: <?php echo min(100, $totalPercentage); ?>%"></div>
                </div>
                <div class="total-budget-stats">
                    <div class="total-budget-stat">
                        <div class="total-budget-stat-value">RM <?php echo number_format($totalSpent, 2); ?></div>
                        <div class="total-budget-stat-label">Spent</div>
                    </div>
                    <div class="total-budget-stat">
                        <div class="total-budget-stat-value">RM <?php echo number_format($totalRemaining, 2); ?></div>
                        <div class="total-budget-stat-label">Remaining</div>
                    </div>
                    <div class="total-budget-stat">
                        <div class="total-budget-stat-value"><?php echo number_format($totalPercentage, 1); ?>%</div>
                        <div class="total-budget-stat-label">Used</div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($categories as $index => $cat): 
                    $catId = $cat['categoryId'];
                    $catBudget = $budgets[$catId] ?? 0;
                    $catSpent = $spent[$catId] ?? 0;
                    $remaining = $catBudget - $catSpent;
                    $percentage = $catBudget > 0 ? ($catSpent / $catBudget) * 100 : 0;
                    $progressClass = $percentage >= 100 ? 'bg-danger' : ($percentage >= 80 ? 'bg-warning' : 'bg-success');
                ?>
                <div class="col-md-6 col-lg-4 stat-animate" style="animation-delay: <?php echo 0.1 + ($index * 0.1); ?>s">
                    <div class="budget-card">
                        <div class="budget-card-header">
                            <h5 class="budget-card-title"><?php echo htmlspecialchars($cat['categoryName']); ?></h5>
                            <div class="badge <?php echo $percentage >= 100 ? 'bg-danger' : ($percentage >= 80 ? 'bg-warning' : 'bg-success'); ?>">
                                <?php echo number_format($percentage, 1); ?>%
                            </div>
                        </div>
                        <div class="budget-card-body">
                            <div class="budget-input-group mb-3">
                                <input type="number" step="0.01" min="0" name="budget[<?php echo $catId; ?>]" value="<?php echo htmlspecialchars($catBudget); ?>" class="form-control" placeholder="Set budget">
                                <span class="input-group-text">RM</span>
                            </div>
                            
                            <div class="budget-progress">
                                <div class="budget-progress-bar <?php echo $progressClass; ?>" style="width: <?php echo min(100, $percentage); ?>%"></div>
                            </div>
                            
                            <div class="budget-stats">
                                <div>
                                    <i class="fas fa-arrow-down text-danger me-1"></i>
                                    <span class="fw-medium">RM <?php echo number_format($catSpent, 2); ?></span>
                                    <small class="text-muted">spent</small>
                                </div>
                                <div>
                                    <i class="fas fa-wallet <?php echo $remaining >= 0 ? 'text-success' : 'text-danger'; ?> me-1"></i>
                                    <span class="fw-medium <?php echo $remaining >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        RM <?php echo number_format($remaining, 2); ?>
                                    </span>
                                    <small class="text-muted">left</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </form>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Animate progress bars on load
    setTimeout(function() {
        document.querySelectorAll('.budget-progress-bar').forEach(function(bar) {
            bar.style.width = bar.getAttribute('style').replace('width: 0%', '');
        });
        document.querySelector('.total-budget-progress-bar').style.width = 
            document.querySelector('.total-budget-progress-bar').getAttribute('style').replace('width: 0%', '');
    }, 300);
});
</script>
</body>
</html>