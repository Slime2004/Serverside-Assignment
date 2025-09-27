<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="../../index.php">
            <img src="../../images/logo2.png" alt="Logo" style="height: 40px;">
            Student Tracker
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo ($_GET['action'] ?? 'dashboard') == 'dashboard' ? 'active' : ''; ?>" 
                       href="index.php?action=dashboard">
                        <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($_GET['action'] ?? '') == 'add' ? 'active' : ''; ?>" 
                       href="index.php?action=add">
                        <i class="fas fa-plus me-1"></i>Add Exercise
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($_GET['action'] ?? '') == 'list' ? 'active' : ''; ?>" 
                       href="index.php?action=list">
                        <i class="fas fa-list me-1"></i>My Exercises
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="../logout.php">
                        <i class="fas fa-sign-out-alt me-1"></i>Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>