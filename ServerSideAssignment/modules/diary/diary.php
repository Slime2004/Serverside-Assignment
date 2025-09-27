<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// requireLogin();

$user_id = $_SESSION['userId'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'create':
            $title = trim($_POST['title']);
            $content = trim($_POST['content']);
            $mood = $_POST['mood'];
            $entry_date = $_POST['entry_date'];

            if (!empty($content) && !empty($mood) && !empty($entry_date)) {
                $stmt = $conn->prepare("INSERT INTO diary (user_id, title, content, mood, entry_date) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("issss", $user_id, $title, $content, $mood, $entry_date);
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Diary entry created successfully!";
                    header("Location: diary.php");
                    exit();
                } else {
                    $_SESSION['error'] = "Error creating diary entry.";
                    header("Location: diary.php");
                    exit();
                }
            }
            break;

        case 'update':
            $diary_id = $_POST['diary_id'];
            $title = trim($_POST['title']);
            $content = trim($_POST['content']);
            $mood = $_POST['mood'];
            $entry_date = $_POST['entry_date'];

            if (!empty($content) && !empty($mood) && !empty($entry_date)) {
                $stmt = $conn->prepare("UPDATE diary SET title=?, content=?, mood=?, entry_date=? WHERE diary_id=? AND user_id=?");
                $stmt->bind_param("ssssii", $title, $content, $mood, $entry_date, $diary_id, $user_id);
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Diary entry created successfully!";
                    header("Location: diary.php");
                    exit();
                } else {
                    $_SESSION['error'] = "Error creating diary entry.";
                    header("Location: diary.php");
                    exit();
                }
            }
            break;

        case 'delete':
            $diary_id = $_POST['diary_id'];
            $stmt = $conn->prepare("DELETE FROM diary WHERE diary_id=? AND user_id=?");
            $stmt->bind_param("ii", $diary_id, $user_id);
            if ($stmt->execute()) {
                $_SESSION['success'] = "Diary entry deleted successfully!";
                header("Location: diary.php");
                exit();
            } else {
                $_SESSION['error'] = "Error deleting diary entry.";
                header("Location: diary.php");
                exit();
            }
            break;

        case 'get_entry':
            if (!isset($_POST['diary_id']) || !is_numeric($_POST['diary_id'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid diary ID']);
                exit();
            }

            $diary_id = (int) $_POST['diary_id'];

            $stmt = $conn->prepare("SELECT * FROM diary WHERE diary_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $diary_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $entry = $result->fetch_assoc();
                echo json_encode(['success' => true, 'entry' => $entry]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Entry not found']);
            }

            $stmt->close();
            exit();
    }
}

// Fetch diary entries
$entries = [];
$stmt = $conn->prepare("SELECT * FROM diary WHERE user_id = ? ORDER BY entry_date DESC, created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $entries[] = $row;
}
$stmt->close();

// Mood statistics
$mood_stats = [];
$stmt = $conn->prepare("SELECT mood, COUNT(*) as count FROM diary WHERE user_id = ? GROUP BY mood ORDER BY count DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $mood_stats[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diary Journal - Student Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="diary.css">
    <link rel="stylesheet" href="../../css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../../index.php">
                <img src="../../images/logo2.png" alt="Student Tracker Logo" style="height: 40px;">
                Student Tracker
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../../index.php">Home</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            Modules
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../exerciseTracker/dashboard.php"><i class="fas fa-dumbbell me-2"></i>Exercise Tracker</a></li>
                            <li><a class="dropdown-item active" href="../../diary/diary.php/"><i class="fas fa-book-open me-2"></i>Diary Journal</a></li>
                            <li><a class="dropdown-item" href="../money/dashboard.php"><i class="fas fa-wallet me-2"></i>Money Tracker</a></li>
                            <li><a class="dropdown-item" href="../habitTracker/view/HabitDash.php"><i class="fas fa-bullseye me-2"></i>Habit Tracker</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../../logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div class="diary-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-2"><i class="fas fa-book-open me-3"></i>Diary Journal</h1>
                    <p class="mb-0">Record your thoughts, track your moods, and reflect on your daily experiences</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <button class="btn btn-light btn-lg" data-bs-toggle="modal" data-bs-target="#addEntryModal">
                        <i class="fas fa-plus me-2"></i>New Entry
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="journal-row">
            <!-- Main Content -->
             <div class="col-lg-4">
                <!-- Quick Stats -->
                <div class="card stats-card">
                    <div class="card-header bg-gradient-info text-white">
                        <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Quick Stats</h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6">
                                <div class="p-2">
                                    <h4 class="text-primary mb-1"><?php echo count($entries); ?></h4>
                                    <small class="text-muted">Total Entries</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2">
                                    <h4 class="text-success mb-1">
                                        <?php 
                                        $this_month = date('Y-m');
                                        $month_count = 0;
                                        foreach($entries as $entry) {
                                            if(date('Y-m', strtotime($entry['entry_date'])) == $this_month) {
                                                $month_count++;
                                            }
                                        }
                                        echo $month_count;
                                        ?>
                                    </h4>
                                    <small class="text-muted">This Month</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Mood Statistics -->
                <div class="card stats-card mb-4">
                    <div class="card-header bg-gradient-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Mood Statistics</h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($mood_stats)): ?>
                            <p class="text-muted text-center">No mood data yet</p>
                        <?php else: ?>
                            <?php foreach ($mood_stats as $stat): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <span class="badge mood-<?php echo strtolower($stat['mood']); ?> mood-badge">
                                            <?php echo getMoodIcon($stat['mood']); ?> <?php echo $stat['mood']; ?>
                                        </span>
                                    </div>
                                    <span class="fw-bold"><?php echo $stat['count']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Your Journal Entries</h3>
                    <span class="badge bg-primary"><?php echo count($entries); ?> entries</span>
                </div>

                <?php if (empty($entries)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No entries yet</h4>
                        <p class="text-muted">Start your journaling journey by creating your first entry!</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEntryModal">
                            <i class="fas fa-plus me-2"></i>Create First Entry
                        </button>
                    </div>
                <?php else: ?>
                    <?php foreach ($entries as $entry): ?>
                        <div class="card diary-card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <?php if (!empty($entry['title'])): ?>
                                            <h5 class="card-title mb-1"><?php echo htmlspecialchars($entry['title']); ?></h5>
                                        <?php endif; ?>
                                        <div class="d-flex align-items-center mb-2">
                                            <span class="badge mood-<?php echo strtolower($entry['mood']); ?> mood-badge me-2">
                                                <?php echo getMoodIcon($entry['mood']); ?> <?php echo $entry['mood']; ?>
                                            </span>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i><?php echo date('M d, Y', strtotime($entry['entry_date'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item" href="#" onclick="editEntry(<?php echo $entry['diary_id']; ?>)">
                                                <i class="fas fa-edit me-2"></i>Edit
                                            </a></li>
                                            <li><a class="dropdown-item text-danger" href="#" onclick="deleteEntry(<?php echo $entry['diary_id']; ?>)">
                                                <i class="fas fa-trash me-2"></i>Delete
                                            </a></li>
                                        </ul>
                                    </div>
                                </div>
                                
                                <div class="entry-content" id="content-<?php echo $entry['diary_id']; ?>">
                                    <p class="card-text"><?php echo nl2br(htmlspecialchars($entry['content'])); ?></p>
                                    <?php if (strlen($entry['content']) > 300): ?>
                                        <div class="fade-overlay"></div>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if (strlen($entry['content']) > 300): ?>
                                    <button class="btn btn-sm btn-outline-primary mt-2" onclick="toggleContent(<?php echo $entry['diary_id']; ?>)">
                                        <span id="toggle-text-<?php echo $entry['diary_id']; ?>">Read More</span>
                                    </button>
                                <?php endif; ?>
                                
                                <div class="mt-2">
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        Created: <?php echo date('M d, Y g:i A', strtotime($entry['created_at'])); ?>
                                        <?php if ($entry['updated_at'] != $entry['created_at']): ?>
                                            <span class="ms-3">
                                                <i class="fas fa-edit me-1"></i>
                                                Updated: <?php echo date('M d, Y g:i A', strtotime($entry['updated_at'])); ?>
                                            </span>
                                        <?php endif; ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add/Edit Entry Modal -->
    <div class="modal fade" id="addEntryModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">
                        <i class="fas fa-plus me-2"></i>New Diary Entry
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="entryForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="create">
                        <input type="hidden" name="diary_id" id="diaryId">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="entry_date" class="form-label">Entry Date</label>
                                <input type="date" class="form-control" id="entry_date" name="entry_date" 
                                       value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="mood" class="form-label">Mood</label>
                                <select class="form-select" id="mood" name="mood" required>
                                    <option value="" disabled selected hidden>-- Select your mood --</option>
                                    
                                    <!-- Positive Moods -->
                                    <option value="Happy">😊 Happy</option>
                                    <option value="Excited">🤩 Excited</option>
                                    <option value="Loved">❤️ Loved</option>
                                    <option value="Relaxed">😌 Relaxed</option>
                                    
                                    <!-- Neutral Mood -->
                                    <option value="Neutral">😐 Neutral</option>
                                    <option value="Tired">😴 Tired</option>
                                    
                                    <!-- Negative Moods -->
                                    <option value="Sad">😢 Sad</option>
                                    <option value="Anxious">😰 Anxious</option>
                                    <option value="Angry">😡 Angry</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   placeholder="Give your entry a title..." required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="content" class="form-label">Your Thoughts</label>
                            <textarea class="form-control no-resize" id="content" name="content" rows="6" 
                                placeholder="Share your thoughts, experiences, and feelings." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-save me-2"></i>Save Entry
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-trash me-2"></i>Delete Entry
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this diary entry? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="diary_id" id="deleteEntryId">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash me-2"></i>Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editEntry(diaryId) {
        // Fetch entry data and populate modal
        fetch('diary.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=get_entry&diary_id=${diaryId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Switch modal to edit mode
                document.getElementById('formAction').value = 'update';
                document.getElementById('diaryId').value = diaryId;
                document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Diary Entry';
                document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save me-2"></i>Update Entry';

                // Fill form fields with entry data
                document.getElementById('title').value = data.entry.title || '';
                document.getElementById('content').value = data.entry.content;
                document.getElementById('mood').value = data.entry.mood;
                document.getElementById('entry_date').value = data.entry.entry_date;

                // Show the modal
                new bootstrap.Modal(document.getElementById('addEntryModal')).show();
            } else {
                alert(data.message || 'Error loading entry data');
            }
        })
        .catch(err => console.error('Error fetching entry:', err));
    }   

        function deleteEntry(diaryId) {
            document.getElementById('deleteEntryId').value = diaryId;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }

        function toggleContent(diaryId) {
            const content = document.getElementById(`content-${diaryId}`);
            const toggleText = document.getElementById(`toggle-text-${diaryId}`);
            
            if (content.classList.contains('expanded')) {
                content.classList.remove('expanded');
                toggleText.textContent = 'Read More';
            } else {
                content.classList.add('expanded');
                toggleText.textContent = 'Read Less';
            }
        }

        // Reset modal when it's closed
        document.getElementById('addEntryModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('formAction').value = 'create';
            document.getElementById('diaryId').value = '';
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus me-2"></i>New Diary Entry';
            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save me-2"></i>Save Entry';
            document.getElementById('entryForm').reset();
            document.getElementById('entry_date').value = '<?php echo date('Y-m-d'); ?>';
        });
    </script>
</body>
</html>

<?php
function getMoodIcon($mood) {
    $icons = [
        'Happy' => '😊',
        'Excited' => '🤩',
        'Relaxed' => '😌',
        'Neutral' => '😐',
        'Tired' => '😴',
        'Sad' => '😢',
        'Anxious' => '😰',
        'Angry' => '😡'
    ];
    return $icons[$mood] ?? '🙂';
}
?>