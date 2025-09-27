<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

requireLogin();

$userId = $_SESSION['userId'];
$error = '';
$success = '';

// Default categories
$defaultCategories = [
    // Income categories
    ['Salary', 'income'],
    ['Allowance', 'income'],
    ['Scholarship', 'income'],
    ['Part-time Job', 'income'],
    ['Gift', 'income'],
    ['Other Income', 'income'],
    
    // Expense categories
    ['Food', 'expense'],
    ['Transportation', 'expense'],
    ['Books & Supplies', 'expense'],
    ['Entertainment', 'expense'],
    ['Rent', 'expense'],
    ['Utilities', 'expense'],
    ['Clothing', 'expense'],
    ['Health', 'expense'],
    ['Education', 'expense'],
    ['Other Expense', 'expense']
];

// Initialize default categories if user has none
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM moneycategories WHERE userId=?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if ($result['count'] == 0) {
    foreach ($defaultCategories as $cat) {
        $stmt = $conn->prepare("INSERT INTO moneycategories (userId, categoryName, type) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $userId, $cat[0], $cat[1]);
        $stmt->execute();
    }
    $success = "Default categories have been set up for you!";
}

// Add custom category (still allowing this for flexibility)
if (isset($_POST['add'])) {
    $name = trim($_POST['categoryName']);
    $type = $_POST['type'];
    if ($name && in_array($type, ['income', 'expense'])) {
        $stmt = $conn->prepare("INSERT INTO moneycategories (userId, categoryName, type) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $userId, $name, $type);
        if ($stmt->execute()) $success = "Custom category added!";
        else $error = "Failed to add category.";
    } else {
        $error = "Please fill in all fields.";
    }
}

// Edit category
if (isset($_POST['edit'])) {
    $catId = intval($_POST['categoryId']);
    $name = trim($_POST['categoryName']);
    $type = $_POST['type'];
    $stmt = $conn->prepare("UPDATE moneycategories SET categoryName=?, type=? WHERE categoryId=? AND userId=?");
    $stmt->bind_param("ssii", $name, $type, $catId, $userId);
    if ($stmt->execute()) $success = "Category updated!";
    else $error = "Failed to update category.";
}

// Delete category
if (isset($_POST['delete'])) {
    $catId = intval($_POST['categoryId']);
    
    // Check if category is used in transactions
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM moneytransactions WHERE categoryId=? AND userId=?");
    $stmt->bind_param("ii", $catId, $userId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result['count'] > 0) {
        $error = "Cannot delete: This category is used in transactions.";
    } else {
        $stmt = $conn->prepare("DELETE FROM moneycategories WHERE categoryId=? AND userId=?");
        $stmt->bind_param("ii", $catId, $userId);
        if ($stmt->execute()) $success = "Category deleted!";
        else $error = "Failed to delete category.";
    }
}

// Fetch categories
$stmt = $conn->prepare("SELECT * FROM moneycategories WHERE userId=? ORDER BY type, categoryName");
$stmt->bind_param("i", $userId);
$stmt->execute();
$categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Separate categories by type
$incomeCategories = array_filter($categories, function($cat) {
    return $cat['type'] == 'income';
});
$expenseCategories = array_filter($categories, function($cat) {
    return $cat['type'] == 'expense';
});

// Count categories for stats
$totalCategories = count($categories);
$incomeCount = count($incomeCategories);
$expenseCount = count($expenseCategories);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Categories - Money Tracker</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php elseif ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="card p-4 hover-lift stat-animate" style="animation-delay: 0.7s">
                    <div class="summary-section-title">
                        <i class="fas fa-plus me-2"></i>Add New Category
                    </div>
                    <form method="post" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Category Name</label>
                            <input type="text" name="categoryName" class="form-control" placeholder="Enter category name" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-select" required>
                                <option value="">Select type</option>
                                <option value="income">Income</option>
                                <option value="expense">Expense</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" name="add" 
                                class="btn w-100" 
                                style="background: linear-gradient(135deg, #FF6863, #FF8886); 
                                    border: none; 
                                    box-shadow: 0 4px 15px rgba(255, 104, 99, 0.4); 
                                    font-weight: 600;">
                                <i class="fas fa-plus-circle me-2"></i> Add Category
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card p-4 h-100 hover-lift stat-animate" style="animation-delay: 0.9s">
                    <div class="summary-section-title">
                        <i class="fas fa-circle-plus me-2"></i>Income Categories
                    </div>
                    <div class="table-responsive">
                        <table class="table recent-table mb-0">
                            <thead>
                                <tr>
                                    <th>Category Name</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($incomeCategories)): ?>
                                <tr>
                                    <td colspan="2" class="text-center text-muted">No income categories yet.</td>
                                </tr>
                            <?php else: foreach ($incomeCategories as $index => $cat): ?>
                                <tr class="stat-animate" style="animation-delay: <?php echo (1.1 + $index * 0.1); ?>s">
                                    <form method="post" class="d-inline w-100">
                                        <td>
                                            <input type="hidden" name="categoryId" value="<?php echo $cat['categoryId']; ?>">
                                            <input type="hidden" name="type" value="income">
                                            <input type="text" name="categoryName" value="<?php echo htmlspecialchars($cat['categoryName']); ?>" class="form-control form-control-sm" required>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="submit" name="edit" class="btn btn-outline-success btn-sm">
                                                    <i class="fas fa-save"></i>
                                                </button>
                                                <button type="submit" name="delete" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this category? This cannot be undone.')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </form>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="card p-4 h-100 hover-lift stat-animate" style="animation-delay: 1.1s">
                    <div class="summary-section-title">
                        <i class="fas fa-circle-minus me-2"></i>Expense Categories
                    </div>
                    <div class="table-responsive">
                        <table class="table recent-table mb-0">
                            <thead>
                                <tr>
                                    <th>Category Name</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($expenseCategories)): ?>
                                <tr>
                                    <td colspan="2" class="text-center text-muted">No expense categories yet.</td>
                                </tr>
                            <?php else: foreach ($expenseCategories as $index => $cat): ?>
                                <tr class="stat-animate" style="animation-delay: <?php echo (1.3 + $index * 0.1); ?>s">
                                    <form method="post" class="d-inline w-100">
                                        <td>
                                            <input type="hidden" name="categoryId" value="<?php echo $cat['categoryId']; ?>">
                                            <input type="hidden" name="type" value="expense">
                                            <input type="text" name="categoryName" value="<?php echo htmlspecialchars($cat['categoryName']); ?>" class="form-control form-control-sm" required>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="submit" name="edit" class="btn btn-outline-danger btn-sm">
                                                    <i class="fas fa-save"></i>
                                                </button>
                                                <button type="submit" name="delete" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this category? This cannot be undone.')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </form>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>