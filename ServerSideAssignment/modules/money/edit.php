<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

requireLogin();

$userId = $_SESSION['userId'];
$error = '';
$transactionId = intval($_GET['id'] ?? 0);

// Fetch transaction
$stmt = $conn->prepare("SELECT * FROM moneytransactions WHERE transactionId=? AND userId=?");
$stmt->bind_param("ii", $transactionId, $userId);
$stmt->execute();
$transaction = $stmt->get_result()->fetch_assoc();

if (!$transaction) {
    header("Location: dashboard.php");
    exit();
}

// Fetch categories for this user
$incomeCategories = [];
$expenseCategories = [];
$stmt = $conn->prepare("SELECT categoryId, categoryName, type FROM moneycategories WHERE userId=? ORDER BY categoryName");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    if ($row['type'] == 'income') {
        $incomeCategories[] = $row;
    } else {
        $expenseCategories[] = $row;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount']);
    $categoryId = intval($_POST['category']);
    $date = $_POST['date'];
    $note = trim($_POST['note']);

    // Get category type from database
    $stmt = $conn->prepare("SELECT type FROM moneycategories WHERE categoryId=? AND userId=?");
    $stmt->bind_param("ii", $categoryId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        $error = "Invalid category selected.";
    } else {
        $type = $result->fetch_assoc()['type'];
        
        if ($amount <= 0 || !$date) {
            $error = "Please fill in all required fields.";
        } else {
            $stmt = $conn->prepare("UPDATE moneytransactions SET amount=?, type=?, categoryId=?, date=?, note=? WHERE transactionId=? AND userId=?");
            $stmt->bind_param("dsissii", $amount, $type, $categoryId, $date, $note, $transactionId, $userId);
            if ($stmt->execute()) {
                header("Location: dashboard.php?success=edit");
                exit();
            } else {
                $error = "Failed to update transaction.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Transaction - Money Tracker</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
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
        </div>
    </nav>

    <!-- Subnav Tabs -->
    <div class="subnav">
        <div class="container d-flex justify-content-center gap-3">
            <a href="dashboard.php" class="subnav-link">
            Dashboard
            </a>
            <a href="add.php" class="subnav-link">
            Add Transaction
            </a>
            <a href="summary.php" class="subnav-link">
            Summary
            </a>
            <a href="categories.php" class="subnav-link">
            Categories
            </a>
        </div>
    </div>

    <div class="container money-tracker-container">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-8 mx-auto">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-1">Edit Transaction</h5>
                            <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <!-- Transaction Type Pills -->
                            <ul class="nav nav-pills mb-4 justify-content-center" id="transactionTab" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link px-4 py-3 <?php echo $transaction['type'] == 'expense' ? 'active' : ''; ?>" 
                                            id="expense-tab" data-bs-toggle="pill" data-bs-target="#expense" type="button" role="tab" 
                                            style="border-radius: 15px; margin-right: 10px; font-weight: 600; border: 2px solid #e0e0e0; background: #f8f9fa; color: #495057;">
                                        <i class="fas fa-arrow-down me-2" style="color: #dc3545;"></i>Expense
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link px-4 py-3 <?php echo $transaction['type'] == 'income' ? 'active' : ''; ?>" 
                                            id="income-tab" data-bs-toggle="pill" data-bs-target="#income" type="button" role="tab"
                                            style="border-radius: 15px; margin-left: 10px; font-weight: 600; border: 2px solid #e0e0e0; background: #f8f9fa; color: #495057;">
                                        <i class="fas fa-arrow-up me-2" style="color: #28a745;"></i>Income
                                    </button>
                                </li>
                            </ul>
                            
                            <div class="tab-content" id="transactionTabContent">
                                <!-- Expense Tab -->
                                <div class="tab-pane fade <?php echo $transaction['type'] == 'expense' ? 'show active' : ''; ?>" id="expense" role="tabpanel">
                                    <div class="mb-4">
                                        <label class="form-label">Expense Category</label>
                                        <select name="expense_category" class="form-select" <?php echo $transaction['type'] == 'expense' ? 'required' : ''; ?>>
                                            <option value="">Select an expense category</option>
                                            <?php foreach ($expenseCategories as $cat): ?>
                                                <option value="<?php echo $cat['categoryId']; ?>" 
                                                        <?php echo ($transaction['categoryId'] == $cat['categoryId']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($cat['categoryName']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- Income Tab -->
                                <div class="tab-pane fade <?php echo $transaction['type'] == 'income' ? 'show active' : ''; ?>" id="income" role="tabpanel">
                                    <div class="mb-4">
                                        <label class="form-label">Income Category</label>
                                        <select name="income_category" class="form-select" <?php echo $transaction['type'] == 'income' ? 'required' : ''; ?>>
                                            <option value="">Select an income category</option>
                                            <?php foreach ($incomeCategories as $cat): ?>
                                                <option value="<?php echo $cat['categoryId']; ?>"
                                                        <?php echo ($transaction['categoryId'] == $cat['categoryId']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($cat['categoryName']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row g-4 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Amount (RM)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">RM</span>
                                        <input type="number" step="0.01" name="amount" class="form-control" 
                                               value="<?php echo $transaction['amount']; ?>" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Date</label>
                                    <input type="date" name="date" class="form-control" 
                                           value="<?php echo $transaction['date']; ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">Note (Optional)</label>
                                <input type="text" name="note" class="form-control" 
                                       value="<?php echo htmlspecialchars($transaction['note'] ?? ''); ?>"
                                       placeholder="Add a note about this transaction">
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary-gradient" 
                                        style="background: linear-gradient(135deg, #FF6863, #FF8886); border: none; box-shadow: 0 4px 15px rgba(255, 104, 99, 0.4); font-weight: 600;">
                                    Update Transaction
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const expenseTab = document.getElementById('expense-tab');
        const incomeTab = document.getElementById('income-tab');
        const expenseSelect = document.querySelector('#expense select[name="expense_category"]');
        const incomeSelect = document.querySelector('#income select[name="income_category"]');
        
        // Set initial state based on transaction type
        <?php if ($transaction['type'] == 'expense'): ?>
        incomeSelect.removeAttribute('name');
        incomeSelect.removeAttribute('required');
        expenseSelect.setAttribute('name', 'category');
        expenseSelect.setAttribute('required', 'required');
        <?php else: ?>
        expenseSelect.removeAttribute('name');
        expenseSelect.removeAttribute('required');
        incomeSelect.setAttribute('name', 'category');
        incomeSelect.setAttribute('required', 'required');
        <?php endif; ?>
        
        expenseTab.addEventListener('click', function() {
            incomeSelect.removeAttribute('name');
            incomeSelect.removeAttribute('required');
            expenseSelect.setAttribute('name', 'category');
            expenseSelect.setAttribute('required', 'required');
        });
        
        incomeTab.addEventListener('click', function() {
            expenseSelect.removeAttribute('name');
            expenseSelect.removeAttribute('required');
            incomeSelect.setAttribute('name', 'category');
            incomeSelect.setAttribute('required', 'required');
        });
    });
    </script>
</body>
</html>