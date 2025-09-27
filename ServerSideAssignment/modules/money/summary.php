<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

requireLogin();

$userId = $_SESSION['userId'];
$month = $_GET['month'] ?? date('Y-m');
$error = '';

// Fetch summary
$stmt = $conn->prepare("
    SELECT 
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) AS total_income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS total_expense
    FROM moneytransactions
    WHERE userId=? AND DATE_FORMAT(date, '%Y-%m')=?
");
$stmt->bind_param("is", $userId, $month);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();
$total_income = $summary['total_income'] ?? 0;
$total_expense = $summary['total_expense'] ?? 0;
$balance = $total_income - $total_expense;

// Fetch category breakdown for pie chart
$catStmt = $conn->prepare("
    SELECT c.categoryName, SUM(t.amount) as total, c.type
    FROM moneytransactions t
    JOIN moneycategories c ON t.categoryId = c.categoryId
    WHERE t.userId=? AND DATE_FORMAT(t.date, '%Y-%m')=? AND t.type='expense'
    GROUP BY t.categoryId
    ORDER BY total DESC
");
$catStmt->bind_param("is", $userId, $month);
$catStmt->execute();
$catBreakdown = $catStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch recent transactions
$recentStmt = $conn->prepare("
    SELECT t.date, t.amount, t.type, c.categoryName, t.note
    FROM moneytransactions t
    LEFT JOIN moneycategories c ON t.categoryId = c.categoryId
    WHERE t.userId=? AND DATE_FORMAT(t.date, '%Y-%m')=?
    ORDER BY t.date DESC, t.transactionId DESC
    LIMIT 9
");
$recentStmt->bind_param("is", $userId, $month);
$recentStmt->execute();
$recentTransactions = $recentStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Count total transactions for the month to show if there are more
$countStmt = $conn->prepare("
    SELECT COUNT(*) as total_count
    FROM moneytransactions
    WHERE userId=? AND DATE_FORMAT(date, '%Y-%m')=?
");
$countStmt->bind_param("is", $userId, $month);
$countStmt->execute();
$totalTransactions = $countStmt->get_result()->fetch_assoc()['total_count'];

// Fetch ALL transactions for the modal (only if there are more than 9)
$allTransactions = [];
if ($totalTransactions > 9) {
    $allStmt = $conn->prepare("
        SELECT t.transactionId, t.date, t.amount, t.type, c.categoryName, t.note
        FROM moneytransactions t
        LEFT JOIN moneycategories c ON t.categoryId = c.categoryId
        WHERE t.userId=? AND DATE_FORMAT(t.date, '%Y-%m')=?
        ORDER BY t.date DESC, t.transactionId DESC
    ");
    $allStmt->bind_param("is", $userId, $month);
    $allStmt->execute();
    $allTransactions = $allStmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Prepare data for pie chart
$pieLabels = [];
$pieData = [];
foreach ($catBreakdown as $row) {
    $pieLabels[] = $row['categoryName'];
    $pieData[] = $row['total'];
}

// Calculate daily expenses for line chart
$dailyExpenseStmt = $conn->prepare("
    SELECT DATE_FORMAT(date, '%d') as day, SUM(amount) as total
    FROM moneytransactions
    WHERE userId=? AND DATE_FORMAT(date, '%Y-%m')=? AND type='expense'
    GROUP BY DATE_FORMAT(date, '%d')
    ORDER BY day ASC
");
$dailyExpenseStmt->bind_param("is", $userId, $month);
$dailyExpenseStmt->execute();
$dailyExpenses = $dailyExpenseStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$daysInMonth = date('t', strtotime($month.'-01'));
$dailyLabels = range(1, $daysInMonth);
$dailyData = array_fill(0, $daysInMonth, 0);

foreach ($dailyExpenses as $expense) {
    $day = intval($expense['day']) - 1; // Convert to 0-based index
    $dailyData[$day] = floatval($expense['total']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Monthly Summary - Money Tracker</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg custom-navbar">
        <div class="container">
            <!-- Left: Brand -->
            <a class="navbar-brand d-flex align-items-center" href="../../index.php">
                <img src="../../images/logo2.png" alt="Student Tracker Logo" style="height: 60px;">
                Student Tracker
            </a>

            <!-- Toggle for mobile -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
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
                    <a class="dropdown-item" href="../exercise/">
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
                    <a class="dropdown-item" href="../habit/">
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

    <!-- All Transactions Modal -->
    <?php if ($totalTransactions > 9): ?>
    <div class="modal fade" id="allTransactionsModal" tabindex="-1" aria-labelledby="allTransactionsModalLabel" aria-hidden="true" style="z-index: 9999;">
        <div class="modal-dialog modal-xl" style="margin: 1.75rem auto;">
            <div class="modal-content" style="background: white; border: none; border-radius: var(--border-radius-lg); box-shadow: var(--shadow-xl);">
                <div class="modal-header" style="background: #FFDCD1; border-bottom: 2px solid #FF6863; padding: 1.5rem;">
                    <h5 class="modal-title fw-bold" id="allTransactionsModalLabel" style="color: #1A202C;">
                        <i class="fas fa-list-ul me-2"></i>All Transactions - <?php echo date('F Y', strtotime($month.'-01')); ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="padding: 0; background: white;">
                    <div style="max-height: 500px; overflow-y: auto;">
                        <table class="table table-hover mb-0" style="background: white;">
                            <thead style="position: sticky; top: 0; background: #F7F7F9; z-index: 10;">
                                <tr>
                                    <th style="padding: 1rem; font-weight: 700; color: #1A202C; border-bottom: 2px solid #FFDCD1; background: #F7F7F9;">Date</th>
                                    <th style="padding: 1rem; font-weight: 700; color: #1A202C; border-bottom: 2px solid #FFDCD1; background: #F7F7F9;">Type</th>
                                    <th style="padding: 1rem; font-weight: 700; color: #1A202C; border-bottom: 2px solid #FFDCD1; background: #F7F7F9;">Category</th>
                                    <th style="padding: 1rem; font-weight: 700; color: #1A202C; border-bottom: 2px solid #FFDCD1; background: #F7F7F9;">Amount</th>
                                    <th style="padding: 1rem; font-weight: 700; color: #1A202C; border-bottom: 2px solid #FFDCD1; background: #F7F7F9;">Note</th>
                                    <th style="padding: 1rem; font-weight: 700; color: #1A202C; border-bottom: 2px solid #FFDCD1; background: #F7F7F9;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($allTransactions as $transaction): ?>
                                <tr style="background: white;">
                                    <td style="padding: 0.875rem 1rem; border-bottom: 1px solid #E2E8F0; background: white;">
                                        <?php echo date('d M Y', strtotime($transaction['date'])); ?>
                                    </td>
                                    <td style="padding: 0.875rem 1rem; border-bottom: 1px solid #E2E8F0; background: white;">
                                        <span class="badge <?php echo $transaction['type'] == 'income' ? 'bg-success' : 'bg-danger'; ?>" style="font-size: 0.75rem;">
                                            <i class="fas fa-arrow-<?php echo $transaction['type'] == 'income' ? 'up' : 'down'; ?> me-1"></i>
                                            <?php echo ucfirst($transaction['type']); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 0.875rem 1rem; border-bottom: 1px solid #E2E8F0; background: white;">
                                        <?php echo htmlspecialchars($transaction['categoryName']); ?>
                                    </td>
                                    <td style="padding: 0.875rem 1rem; border-bottom: 1px solid #E2E8F0; background: white;">
                                        <span class="fw-bold <?php echo $transaction['type'] == 'income' ? 'text-success' : 'text-danger'; ?>">
                                            <?php echo $transaction['type'] == 'income' ? '+' : '-'; ?> RM <?php echo number_format($transaction['amount'], 2); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 0.875rem 1rem; border-bottom: 1px solid #E2E8F0; background: white;">
                                        <?php echo htmlspecialchars($transaction['note'] ?? ''); ?>
                                    </td>
                                    <td style="padding: 0.875rem 1rem; border-bottom: 1px solid #E2E8F0; background: white;">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="edit.php?id=<?php echo $transaction['transactionId']; ?>" 
                                            class="btn btn-outline-primary btn-sm" 
                                            title="Edit Transaction">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="delete.php?id=<?php echo $transaction['transactionId']; ?>" 
                                            class="btn btn-outline-danger btn-sm" 
                                            title="Delete Transaction"
                                            onclick="return confirm('Are you sure you want to delete this transaction?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer" style="background: #F7F7F9; border-top: 1px solid #E2E8F0; padding: 1.5rem;">
                    <div class="d-flex justify-content-between align-items-center w-100">
                        <span class="text-muted">
                            <strong><?php echo count($allTransactions); ?></strong> transactions found
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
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
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="summary-card card-3d hover-lift stat-animate" style="animation-delay: 0.1s">
                    <div class="card-3d-content">
                        <div class="summary-card-icon bg-success-light text-success float-element">
                            <i class="fas fa-arrow-up"></i>
                        </div>
                        <p class="stat-label">Total Income</p>
                        <div class="stat-value text-success">RM <?php echo number_format($total_income, 2); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-card card-3d hover-lift stat-animate" style="animation-delay: 0.3s">
                    <div class="card-3d-content">
                        <div class="summary-card-icon bg-danger-light text-danger float-element">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                        <p class="stat-label">Total Expense</p>
                        <div class="stat-value text-danger">RM <?php echo number_format($total_expense, 2); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-card card-3d hover-lift stat-animate" style="animation-delay: 0.5s">
                    <div class="card-3d-content">
                        <div class="summary-card-icon bg-primary-light text-primary float-element">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <p class="stat-label">Balance</p>
                        <div class="stat-value <?php echo $balance >= 0 ? 'text-success' : 'text-danger'; ?>">
                            RM <?php echo number_format($balance, 2); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="card p-4 hover-lift stat-animate" style="animation-delay: 0.7s">
                    <div class="summary-section-title">
                        <i class="fas fa-chart-line me-2"></i>Daily Expense Trend
                    </div>
                    <div class="chart-container">
                        <canvas id="dailyExpenseChart" height="100"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card p-4 h-100 hover-lift stat-animate" style="animation-delay: 0.9s">
                    <div class="summary-section-title">
                        <i class="fas fa-chart-pie me-2"></i>Expense Breakdown by Category
                    </div>
                    <div class="pie-chart-container chart-container">
                        <canvas id="expensePieChart"></canvas>
                    </div>
                    <?php if (empty($catBreakdown)): ?>
                        <p class="text-muted text-center mt-3 mb-0">No expense data for this month.</p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card p-4 h-100 hover-lift stat-animate" style="animation-delay: 1.1s">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="summary-section-title mb-0">
                            <i class="fas fa-list-ul me-2"></i>Recent Transactions
                        </div>
                        <?php if ($totalTransactions > 9): ?>
                            <button type="button" class="btn btn-outline-secondary btn-sm" 
                                    data-bs-toggle="modal" data-bs-target="#allTransactionsModal">
                                <i class="fas fa-eye me-1"></i>View All (<?php echo $totalTransactions; ?>)
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table recent-table mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Category</th>
                                    <th>Amount</th>
                                    <th>Note</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($recentTransactions)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">No transactions this month.</td>
                                </tr>
                            <?php else: foreach ($recentTransactions as $index => $t): ?>
                                <tr class="stat-animate" style="animation-delay: <?php echo (1.3 + $index * 0.1); ?>s">
                                    <td><?php echo date('d M Y', strtotime($t['date'])); ?></td>
                                    <td><?php echo htmlspecialchars($t['categoryName']); ?></td>
                                    <td class="fw-medium <?php echo $t['type'] == 'income' ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo $t['type'] == 'income' ? '+' : '-'; ?> RM <?php echo number_format($t['amount'], 2); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($t['note']); ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($totalTransactions > 9): ?>
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                Showing latest 9 of <?php echo $totalTransactions; ?> transactions
                            </small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="month-selector glass-card mt-3">
            <form method="get" class="d-flex align-items-end gap-3">
                <div class="flex-grow-1">
                    <label class="form-label mb-1">Select Month:</label>
                    <input type="month" name="month" class="form-control" 
                        value="<?php echo htmlspecialchars($month); ?>">
                </div>
                <div>
                    <button type="submit" class="btn w-100" 
                        style="background: linear-gradient(135deg, #FF6863, #FF8886); 
                            border: none; 
                            box-shadow: 0 4px 15px rgba(255, 104, 99, 0.4); 
                            font-weight: 600;">
                        View
                    </button>
                </div>
            </form>
        </div>
    </div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Pie Chart
    var ctxPie = document.getElementById('expensePieChart').getContext('2d');
    var pieLabels = <?php echo json_encode($pieLabels); ?>;
    var pieData = <?php echo json_encode($pieData); ?>;
    
    if (pieLabels.length > 0) {
        new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: pieLabels,
                datasets: [{
                    data: pieData,
                    backgroundColor: [
                        '#FF6863', '#38d39f', '#f7b731', '#1170e4', '#e82646', '#6259ca', '#ff8886'
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            color: '#4A5568',
                            font: { size: 12, family: "'Poppins', sans-serif" },
                            padding: 15
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(255, 255, 255, 0.9)',
                        titleColor: '#1A202C',
                        bodyColor: '#4A5568',
                        borderColor: '#E2E8F0',
                        borderWidth: 1,
                        padding: 12,
                        boxPadding: 6,
                        usePointStyle: true,
                        callbacks: {
                            label: function(context) {
                                var label = context.label || '';
                                var value = context.raw || 0;
                                return label + ': RM ' + value.toFixed(2);
                            }
                        }
                    }
                },
                animation: {
                    animateScale: true,
                    animateRotate: true,
                    duration: 2000,
                    easing: 'easeOutQuart'
                }
            }
        });
    }
    
    // Line Chart for Daily Expenses
    var ctxLine = document.getElementById('dailyExpenseChart').getContext('2d');
    var dailyLabels = <?php echo json_encode($dailyLabels); ?>;
    var dailyData = <?php echo json_encode($dailyData); ?>;
    
    new Chart(ctxLine, {
        type: 'line',
        data: {
            labels: dailyLabels,
            datasets: [{
                label: 'Daily Expenses',
                data: dailyData,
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
                        },
                        title: function(context) {
                            return 'Day ' + context[0].label;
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
    
    // Animate bubbles randomly
    const bubbles = document.querySelectorAll('.bubble');
    bubbles.forEach(bubble => {
        const randomDelay = Math.random() * 5;
        const randomDuration = 15 + Math.random() * 10;
        bubble.style.animationDelay = `${randomDelay}s`;
        bubble.style.animationDuration = `${randomDuration}s`;
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>