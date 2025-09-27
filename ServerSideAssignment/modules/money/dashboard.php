<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

requireLogin();

$userId = $_SESSION['userId'];
$currentMonth = date('Y-m');

// Handle success message from add/edit/delete
$success = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'add':
            $success = "Transaction ADDED successfully!";
            break;
        case 'edit':
            $success = "Transaction UPDATED successfully!";
            break;
        case 'delete':
            $success = "Transaction DELETED successfully!";
            break;
        default:
            $success = "Operation successful!";
    }
}

// Calculate balance and monthly data in one query
$summaryStmt = $conn->prepare("
    SELECT 
        SUM(CASE WHEN type='income' THEN amount ELSE -amount END) AS balance,
        SUM(CASE WHEN type='income' AND DATE_FORMAT(date, '%Y-%m')=? THEN amount ELSE 0 END) AS monthly_income,
        SUM(CASE WHEN type='expense' AND DATE_FORMAT(date, '%Y-%m')=? THEN amount ELSE 0 END) AS monthly_expense,
        COUNT(*) as transaction_count
    FROM moneytransactions 
    WHERE userId=?
");
$summaryStmt->bind_param("ssi", $currentMonth, $currentMonth, $userId);
$summaryStmt->execute();
$summary = $summaryStmt->get_result()->fetch_assoc();

$balance = $summary['balance'] ?? 0;
$monthlyIncome = $summary['monthly_income'] ?? 0;
$monthlyExpense = $summary['monthly_expense'] ?? 0;
$transactionCount = $summary['transaction_count'] ?? 0;

// Get recent transactions (last 5)
$recentStmt = $conn->prepare("
    SELECT t.*, c.categoryName 
    FROM moneytransactions t 
    LEFT JOIN moneycategories c ON t.categoryId = c.categoryId 
    WHERE t.userId=? 
    ORDER BY t.date DESC, t.transactionId DESC 
    LIMIT 9
");
$recentStmt->bind_param("i", $userId);
$recentStmt->execute();
$recentTransactions = $recentStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get weekly data for line chart (last 7 days)
$weeklyData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $weeklyStmt = $conn->prepare("
        SELECT 
            SUM(CASE WHEN type='income' THEN amount ELSE 0 END) AS income,
            SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS expense
        FROM moneytransactions 
        WHERE userId=? AND date=?
    ");
    $weeklyStmt->bind_param("is", $userId, $date);
    $weeklyStmt->execute();
    $dayData = $weeklyStmt->get_result()->fetch_assoc();
    $weeklyData[] = [
        'date' => date('M j', strtotime($date)),
        'income' => $dayData['income'] ?? 0,
        'expense' => $dayData['expense'] ?? 0
    ];
}

// Calculate percentages for circle progress
$totalAmount = $monthlyIncome + $monthlyExpense;
$incomePercentage = $totalAmount > 0 ? ($monthlyIncome / $totalAmount) * 180 : 0;
$expensePercentage = $totalAmount > 0 ? ($monthlyExpense / $totalAmount) * 180 : 0;

// Get detailed spending breakdown
$spendingBreakdownStmt = $conn->prepare("
    SELECT c.categoryName, SUM(t.amount) as total, COUNT(t.transactionId) as count,
           (SUM(t.amount) / NULLIF((SELECT SUM(amount) FROM moneytransactions WHERE userId=? AND type='expense' AND DATE_FORMAT(date, '%Y-%m')=?), 0) * 100) as percentage
    FROM moneytransactions t 
    LEFT JOIN moneycategories c ON t.categoryId = c.categoryId 
    WHERE t.userId=? AND DATE_FORMAT(t.date, '%Y-%m')=? AND t.type='expense'
    GROUP BY t.categoryId
    ORDER BY total DESC
    LIMIT 10
");
$spendingBreakdownStmt->bind_param("isis", $userId, $currentMonth, $userId, $currentMonth);
$spendingBreakdownStmt->execute();
$spendingBreakdown = $spendingBreakdownStmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Money Tracker Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Main Navbar -->
    <nav class="navbar navbar-expand-lg custom-navbar">
        <div class="container">
            <!-- Left: Brand -->
            <a class="navbar-brand d-flex align-items-center" href="../../index.php">
                <img src="../../images/logo2.png" alt="Student Tracker Logo" style="height: 60px;">
                Student Tracker
            </a>

            <!-- Toggle for mobile -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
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
                    <a class="dropdown-item" href="../exerciseTracker/dashboard.php">
                        <i class="fas fa-dumbbell me-2"></i>Exercise Tracker
                    </a>
                    </li>
                    <li>
                    <a class="dropdown-item" href="../diary/diary.php">
                        <i class="fas fa-book-open me-2"></i>Diary Journal
                    </a>
                    </li>
                    <li>
                    <a class="dropdown-item active" href="../money/dashboard.php">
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

    <!-- Subnav Tabs -->
    <div class="subnav">
        <div class="container d-flex justify-content-center gap-3">
            <a href="dashboard.php" class="subnav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            Dashboard
            </a>
            <a href="add.php" class="subnav-link <?php echo basename($_SERVER['PHP_SELF']) == 'add.php' ? 'active' : ''; ?>">
            Add Transaction
            </a>
            <a href="summary.php" class="subnav-link <?php echo basename($_SERVER['PHP_SELF']) == 'summary.php' ? 'active' : ''; ?>">
            Summary
            </a>
            <a href="categories.php" class="subnav-link <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>">
            Categories
            </a>
        </div>
    </div>

    <div class="container money-tracker-container animated-bg">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="summary-card card-3d hover-lift stat-animate" style="animation-delay: 0.1s">
                    <div class="card-3d-content">
                        <div class="summary-card-icon <?php echo $balance >= 0 ? 'bg-success-light text-success' : 'bg-danger-light text-danger'; ?> float-element">
                            <i class="fas fa-scale-balanced"></i>
                        </div>
                        <p class="stat-label">Current Balance</p>
                        <div class="stat-value <?php echo $balance >= 0 ? 'text-success' : 'text-danger'; ?>">
                            RM <?php echo number_format(abs($balance), 2); ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-card card-3d hover-lift stat-animate" style="animation-delay: 0.3s">
                    <div class="card-3d-content">
                        <div class="summary-card-icon bg-success-light text-success float-element">
                            <i class="fas fa-piggy-bank"></i>
                        </div>
                        <p class="stat-label">Monthly Income</p>
                        <div class="stat-value text-success">RM <?php echo number_format($monthlyIncome, 2); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-card card-3d hover-lift stat-animate" style="animation-delay: 0.5s">
                    <div class="card-3d-content">
                        <div class="summary-card-icon bg-danger-light text-danger float-element">
                            <i class="fas fa-money-bill-transfer"></i>
                        </div>
                        <p class="stat-label">Monthly Expenses</p>
                        <div class="stat-value text-danger">RM <?php echo number_format($monthlyExpense, 2); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="card p-4 hover-lift stat-animate" style="animation-delay: 0.7s">
                    <div class="summary-section-title">
                        <i class="fas fa-chart-line me-2"></i>Weekly Expense Trend (Last 7 Days)
                    </div>
                    <div class="chart-container">
                        <canvas id="weeklyExpenseChart" height="100"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card p-4 h-100 hover-lift stat-animate" style="animation-delay: 0.9s">
                    <div class="summary-section-title">
                        <i class="fas fa-tags me-2"></i>Top Spending Categories
                    </div>
                    <?php if (empty($spendingBreakdown)): ?>
                        <p class="text-muted text-center">No spending data available for this month.</p>
                    <?php else: ?>
                        <?php foreach ($spendingBreakdown as $index => $category): ?>
                            <div class="spending-category stat-animate" style="animation-delay: <?php echo (1.1 + $index * 0.1); ?>s">
                                <div>
                                    <div class="fw-medium"><?php echo htmlspecialchars($category['categoryName'] ?? 'Other'); ?></div>
                                    <small class="text-muted"><?php echo $category['count']; ?> transactions</small>
                                </div>
                                <div class="flex-grow-1 mx-3">
                                    <div class="category-bar">
                                        <div class="category-fill" style="width: <?php echo min(100, $category['percentage']); ?>%;"></div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-danger">RM <?php echo number_format($category['total'], 2); ?></div>
                                    <small class="text-muted"><?php echo number_format($category['percentage'], 1); ?>%</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card p-4 h-100 hover-lift stat-animate" style="animation-delay: 1.1s">
                    <div class="summary-section-title">
                        <i class="fas fa-history me-2"></i>Recent Transactions
                    </div>
                    <div class="table-responsive">
                        <table class="table recent-table mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Category</th>
                                    <th>Amount</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($recentTransactions)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No transactions yet.</td>
                                </tr>
                            <?php else: foreach ($recentTransactions as $index => $t): ?>
                                <tr class="stat-animate" style="animation-delay: <?php echo (1.3 + $index * 0.1); ?>s">
                                    <td><?php echo date('d M Y', strtotime($t['date'])); ?></td>
                                    <td><?php echo htmlspecialchars($t['note'] ?: 'No description'); ?></td>
                                    <td><?php echo htmlspecialchars($t['categoryName'] ?? 'Other'); ?></td>
                                    <td class="fw-medium <?php echo $t['type'] == 'income' ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo $t['type'] == 'income' ? '+' : '-'; ?> RM <?php echo number_format($t['amount'], 2); ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="edit.php?id=<?php echo $t['transactionId']; ?>" 
                                            class="btn btn-outline-primary btn-sm" 
                                            title="Edit Transaction">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="delete.php?id=<?php echo $t['transactionId']; ?>" 
                                            class="btn btn-outline-danger btn-sm" 
                                            title="Delete Transaction"
                                            onclick="return confirm('Are you sure you want to delete this transaction?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (count($recentTransactions) >= 9): ?>
                        <div class="text-center mt-3">
                            <a href="summary.php" class="btn btn-outline-secondary btn-sm">
                                View All Transactions
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Weekly Expense Chart
            var ctxWeekly = document.getElementById('weeklyExpenseChart').getContext('2d');
            var weeklyData = <?php echo json_encode($weeklyData); ?>;
            
            var weeklyLabels = weeklyData.map(d => d.date);
            var weeklyExpenses = weeklyData.map(d => parseFloat(d.expense));
            
            new Chart(ctxWeekly, {
                type: 'line',
                data: {
                    labels: weeklyLabels,
                    datasets: [{
                        label: 'Daily Expenses',
                        data: weeklyExpenses,
                        backgroundColor: 'rgba(255, 104, 99, 0.2)',
                        borderColor: '#FF6863',
                        borderWidth: 2,
                        pointBackgroundColor: '#FF6863',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(226, 232, 240, 0.5)'
                            },
                            ticks: {
                                callback: function(value) {
                                    return 'RM ' + value;
                                },
                                font: {
                                    family: "'Poppins', sans-serif"
                                }
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                font: {
                                    family: "'Poppins', sans-serif"
                                }
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(255, 255, 255, 0.9)',
                            titleColor: '#1A202C',
                            bodyColor: '#4A5568',
                            borderColor: '#E2E8F0',
                            borderWidth: 1,
                            padding: 12,
                            callbacks: {
                                label: function(context) {
                                    var value = context.raw || 0;
                                    return 'RM ' + value.toFixed(2);
                                }
                            }
                        }
                    },
                    animation: {
                        duration: 2000,
                        easing: 'easeOutQuart'
                    }
                }
            });

            // Animate category bars
            setTimeout(() => {
                document.querySelectorAll('.category-fill').forEach((fill, index) => {
                    const width = fill.style.width;
                    fill.style.width = '0%';
                    setTimeout(() => {
                        fill.style.width = width;
                    }, index * 200);
                });
            }, 1000);
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>