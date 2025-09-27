<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Check if user is logged in and is admin
requireLogin();

// Check if user is admin
$stmt = $conn->prepare("SELECT role FROM users WHERE userId = ?");
$stmt->bind_param("i", $_SESSION['userId']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || $user['role'] !== 'admin') {
    $_SESSION['error'] = "Access denied. Admin privileges required.";
    header("Location: index.php");
    exit();
}

// Get all users with their usage statistics
$query = "
    SELECT 
        u.userId,
        u.username,
        u.email,
        u.createdAt,
        u.role,
        -- Diary entries count
        COALESCE(d.diary_count, 0) as diary_entries,
        -- Exercise entries count
        COALESCE(e.exercise_count, 0) as exercise_sessions,
        -- Habits count
        COALESCE(h.habits_count, 0) as total_habits,
        -- Active habits count
        COALESCE(h.active_habits_count, 0) as active_habits,
        -- Money transactions count
        COALESCE(m.transaction_count, 0) as money_transactions,
        -- Habit completion rate (last 30 days)
        COALESCE(hp.completion_rate, 0) as habit_completion_rate
    FROM users u
    LEFT JOIN (
        SELECT user_id, COUNT(*) as diary_count 
        FROM diary 
        GROUP BY user_id
    ) d ON u.userId = d.user_id
    LEFT JOIN (
        SELECT user_id, COUNT(*) as exercise_count 
        FROM exercises 
        GROUP BY user_id
    ) e ON u.userId = e.user_id
    LEFT JOIN (
        SELECT user_id, 
               COUNT(*) as habits_count,
               COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_habits_count
        FROM habits 
        GROUP BY user_id
    ) h ON u.userId = h.user_id
    LEFT JOIN (
        SELECT userId, COUNT(*) as transaction_count 
        FROM moneytransactions 
        GROUP BY userId
    ) m ON u.userId = m.userId
    LEFT JOIN (
        SELECT h.user_id,
               ROUND(AVG(CASE WHEN hp.completed = 1 THEN 100 ELSE 0 END), 1) as completion_rate
        FROM habits h
        LEFT JOIN habit_progress hp ON h.habit_id = hp.habit_id 
        WHERE hp.progress_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY h.user_id
    ) hp ON u.userId = hp.user_id
    ORDER BY u.createdAt DESC
";

$users_result = $conn->query($query);

// Get overall statistics
$stats_query = "
    SELECT 
        (SELECT COUNT(*) FROM users WHERE role = 'user') as total_users,
        (SELECT COUNT(*) FROM diary) as total_diary_entries,
        (SELECT COUNT(*) FROM exercises) as total_exercises,
        (SELECT COUNT(*) FROM habits) as total_habits,
        (SELECT COUNT(*) FROM moneytransactions) as total_transactions,
        (SELECT COUNT(*) FROM users WHERE createdAt >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as new_users_month
";

$stats_result = $conn->query($stats_query);
$overall_stats = $stats_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Student Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="home-page">
    <!-- Animated Background Elements -->
    <div class="animated-bg-elements">
        <div class="floating-element element-1"></div>
        <div class="floating-element element-2"></div>
        <div class="floating-element element-3"></div>
        <div class="floating-element element-4"></div>
        <div class="floating-element element-5"></div>
        <div class="floating-element element-6"></div>
    </div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="images/logo2.png" alt="Student Tracker Logo" style="height: 40px;">
                Student Tracker 
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="admin.php">Admin Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Admin Header -->
    <section class="admin-header" style="margin-top: 86px;">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold mb-2">Admin Dashboard</h1>
                </div>
            </div>
        </div>
    </section>

    <!-- User Details Modal -->
    <div class="modal fade" id="userDetailsModal" tabindex="-1" aria-labelledby="userDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="userDetailsModalLabel">User Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="userDetailsContent">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Users Table -->
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>All Users</h2>
                <div class="d-flex gap-2">
                    <input type="text" id="searchInput" class="form-control" placeholder="Search users..." style="width: 250px;">
                    <select id="roleFilter" class="form-select" style="width: 150px;">
                        <option value="">All Roles</option>
                        <option value="user">Users</option>
                        <option value="admin">Admins</option>
                    </select>
                </div>
            </div>

            <div class="user-table">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Diary Entries</th>
                                <th>Workouts</th>
                                <th>Habits</th>
                                <th>Transactions</th>
                                <th>Activity</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody">
                            <?php while ($user = $users_result->fetch_assoc()): ?>
                            <tr data-username="<?php echo strtolower($user['username']); ?>" data-email="<?php echo strtolower($user['email']); ?>" data-role="<?php echo $user['role']; ?>">
                                <td class="user-clickable" data-user-id="<?php echo $user['userId']; ?>" title="Click to view details">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle me-3">
                                            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($user['username']); ?> 
                                            </div>
                                            <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?php echo $user['role'] === 'admin' ? 'bg-danger' : 'bg-primary'; ?> badge-role">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?php echo date('M j, Y', strtotime($user['createdAt'])); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo number_format($user['diary_entries']); ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-warning"><?php echo number_format($user['exercise_sessions']); ?></span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="badge bg-success"><?php echo $user['active_habits']; ?></span>
                                        <small class="text-muted">/ <?php echo $user['total_habits']; ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo number_format($user['money_transactions']); ?></span>
                                </td>
                                <td>
                                    <?php if ($user['habit_completion_rate'] > 0): ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress progress-mini" style="width: 60px;">
                                                <div class="progress-bar <?php echo $user['habit_completion_rate'] >= 70 ? 'bg-success' : ($user['habit_completion_rate'] >= 40 ? 'bg-warning' : 'bg-danger'); ?>" 
                                                     style="width: <?php echo $user['habit_completion_rate']; ?>%"></div>
                                            </div>
                                            <small class="text-muted"><?php echo $user['habit_completion_rate']; ?>%</small>
                                        </div>
                                    <?php else: ?>
                                        <small class="text-muted">No habits</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search and filter functionality
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const roleFilter = document.getElementById('roleFilter');
            const tableBody = document.getElementById('usersTableBody');
            const rows = Array.from(tableBody.querySelectorAll('tr'));

            function filterTable() {
                const searchTerm = searchInput.value.toLowerCase();
                const selectedRole = roleFilter.value.toLowerCase();

                rows.forEach(row => {
                    const username = row.dataset.username;
                    const email = row.dataset.email;
                    const role = row.dataset.role;

                    const matchesSearch = username.includes(searchTerm) || email.includes(searchTerm);
                    const matchesRole = selectedRole === '' || role === selectedRole;

                    if (matchesSearch && matchesRole) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }

            searchInput.addEventListener('input', filterTable);
            roleFilter.addEventListener('change', filterTable);
        });

        function showUserDetails(userId) {
            const modal = new bootstrap.Modal(document.getElementById('userDetailsModal'));
            const modalContent = document.getElementById('userDetailsContent');
            
            // Show loading state
            modalContent.innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `;
            
            modal.show();
            
            // Fetch user details
            fetch(`admin.php?action=user_details&userId=${userId}`)
                .then(response => response.json())
                .then(data => {
                    const user = data.user;
                    const recentActivity = data.recent_activity;
                    
                    modalContent.innerHTML = `
                        <div class="row">
                            <div class="col-md-4 text-center mb-4">
                                <div class="avatar-circle mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2rem;">
                                    ${user.username.charAt(0).toUpperCase()}
                                </div>
                                <h4>${user.username}</h4>
                                <p class="text-muted">${user.email}</p>
                                <span class="badge ${user.role === 'admin' ? 'bg-danger' : 'bg-primary'} px-3 py-2">
                                    ${user.role.charAt(0).toUpperCase() + user.role.slice(1)}
                                </span>
                                <p class="mt-3 small text-muted">
                                    Joined: ${new Date(user.createdAt).toLocaleDateString()}
                                </p>
                            </div>
                            <div class="col-md-8">
                                <h5 class="mb-3">Usage Statistics</h5>
                                <div class="row g-3 mb-4">
                                    <div class="col-6">
                                        <div class="card text-center bg-light">
                                            <div class="card-body py-3">
                                                <i class="fas fa-book-open text-info fs-4 mb-2"></i>
                                                <h6 class="mb-1">${user.diary_count || 0}</h6>
                                                <small class="text-muted">Diary Entries</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="card text-center bg-light">
                                            <div class="card-body py-3">
                                                <i class="fas fa-dumbbell text-warning fs-4 mb-2"></i>
                                                <h6 class="mb-1">${user.exercise_count || 0}</h6>
                                                <small class="text-muted">Workouts</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="card text-center bg-light">
                                            <div class="card-body py-3">
                                                <i class="fas fa-bullseye text-danger fs-4 mb-2"></i>
                                                <h6 class="mb-1">${user.active_habits || 0}/${user.total_habits || 0}</h6>
                                                <small class="text-muted">Active Habits</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="card text-center bg-light">
                                            <div class="card-body py-3">
                                                <i class="fas fa-wallet text-secondary fs-4 mb-2"></i>
                                                <h6 class="mb-1">${user.transaction_count || 0}</h6>
                                                <small class="text-muted">Transactions</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                ${user.total_income || user.total_expenses ? `
                                <h6 class="mb-2">Financial Summary</h6>
                                <div class="row mb-4">
                                    <div class="col-6">
                                        <div class="d-flex justify-content-between">
                                            <span class="text-success">Income:</span>
                                            <strong class="text-success">${parseFloat(user.total_income || 0).toFixed(2)}</strong>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="d-flex justify-content-between">
                                            <span class="text-danger">Expenses:</span>
                                            <strong class="text-danger">${parseFloat(user.total_expenses || 0).toFixed(2)}</strong>
                                        </div>
                                    </div>
                                </div>
                                ` : ''}
                                
                                <h6 class="mb-3">Recent Activity</h6>
                                <div class="activity-list" style="max-height: 200px; overflow-y: auto;">
                                    ${recentActivity.length > 0 ? recentActivity.map(activity => `
                                        <div class="d-flex align-items-center mb-2 p-2 bg-light rounded">
                                            <i class="fas ${activity.type === 'diary' ? 'fa-book-open text-info' : 'fa-dumbbell text-warning'} me-3"></i>
                                            <div>
                                                <div class="small fw-semibold">${activity.title}</div>
                                                <div class="text-muted" style="font-size: 0.8rem;">
                                                    ${new Date(activity.date).toLocaleDateString()}
                                                </div>
                                            </div>
                                        </div>
                                    `).join('') : '<p class="text-muted">No recent activity</p>'}
                                </div>
                            </div>
                        </div>
                    `;
                })
                .catch(error => {
                    console.error('Error fetching user details:', error);
                    modalContent.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Error loading user details. Please try again.
                        </div>
                    `;
                });
        }
    </script>
</body>
</html>