<?php
class ExerciseController {
    private $exerciseModel;
    
    public function __construct($database) {
        $this->exerciseModel = new Exercise($database);
    }
    
    // Dashboard action
    public function dashboard() {
        if (!isLoggedIn()) {
            header("Location: ../login.php");
            exit();
        }
        
        $user_id = $_SESSION['userId'];
        $data = [];
        
        // Get success message
        $data['message'] = isset($_GET['added']) && $_GET['added'] == '1' ? "Exercise added successfully!" : '';
        
        // Get stats and recent exercises
        $data['stats'] = $this->exerciseModel->getUserStats($user_id);
        $data['recent_exercises'] = $this->exerciseModel->getRecentByUserId($user_id);
        $data['username'] = $_SESSION['username'];
        
        // Load view
        $this->loadView('dashboard', $data);
    }
    
    // View all exercises action
    public function viewAll() {
        if (!isLoggedIn()) {
            header("Location: ../login.php");
            exit();
        }
        
        $user_id = $_SESSION['userId'];
        $data = [];
        
        // Handle delete request
        if ($_POST && isset($_POST['delete_exercise'])) {
            $exercise_id = (int)$_POST['exercise_id'];
            if ($this->exerciseModel->delete($exercise_id, $user_id)) {
                $data['message'] = "Exercise deleted successfully!";
            } else {
                $data['message'] = "Error deleting exercise.";
            }
        }
        
        // Get success message from edit
        if (isset($_GET['updated']) && $_GET['updated'] == '1') {
            $data['message'] = "Exercise updated successfully!";
        }
        
        // Get all exercises and summary data
        $data['exercises'] = $this->exerciseModel->getAllByUserId($user_id);
        $data['exercise_types'] = $this->exerciseModel->getExercisesByType($user_id);
        $data['total_exercises'] = count($data['exercises']);
        $data['total_duration'] = array_sum(array_column($data['exercises'], 'duration'));
        $data['total_calories'] = array_sum(array_column($data['exercises'], 'calories'));
        
        // Load view
        $this->loadView('view_exercise', $data);
    }
    
    // Add exercise action
    public function add() {
        if (!isLoggedIn()) {
            header("Location: ../login.php");
            exit();
        }
        
        $user_id = $_SESSION['userId'];
        $data = ['error' => '', 'form_data' => []];
        
        // Handle form submission
        if ($_POST && isset($_POST['add_exercise'])) {
            $name = trim($_POST['exercise_name']);
            $type = $_POST['exercise_type'];
            $duration = (int)$_POST['duration'];
            $calories = (int)$_POST['calories'];
            $date = $_POST['date'];
            
            // Store form data for repopulation
            $data['form_data'] = compact('name', 'type', 'duration', 'calories', 'date');
            
            // Validate
            $errors = $this->exerciseModel->validate($name, $type, $duration, $calories, $date);
            
            if (empty($errors)) {
                if ($this->exerciseModel->create($user_id, $name, $type, $duration, $calories, $date)) {
                    header("Location: dashboard.php?added=1");
                    exit();
                } else {
                    $data['error'] = "Error adding exercise. Please try again.";
                }
            } else {
                $data['error'] = implode(' ', $errors);
            }
        }
        
        // Get exercise types for dropdown
        $data['exercise_types'] = $this->exerciseModel->getExerciseTypes();
        
        // Load view
        $this->loadView('add_exercise', $data);
    }
    
    // Edit exercise action
    public function edit() {
        if (!isLoggedIn()) {
            header("Location: ../login.php");
            exit();
        }
        
        $user_id = $_SESSION['userId'];
        $exercise_id = (int)($_GET['id'] ?? 0);
        $data = ['error' => ''];
        
        // Get exercise data
        $data['exercise'] = $this->exerciseModel->getByIdAndUserId($exercise_id, $user_id);
        
        // Redirect if exercise not found
        if (!$data['exercise']) {
            header("Location: view_exercise.php");
            exit();
        }
        
        // Handle form submission
        if ($_POST && isset($_POST['update_exercise'])) {
            $name = trim($_POST['exercise_name']);
            $type = $_POST['exercise_type'];
            $duration = (int)$_POST['duration'];
            $calories = (int)$_POST['calories'];
            $date = $_POST['date'];
            
            // Validate
            $errors = $this->exerciseModel->validate($name, $type, $duration, $calories, $date);
            
            if (empty($errors)) {
                if ($this->exerciseModel->update($exercise_id, $user_id, $name, $type, $duration, $calories, $date)) {
                    header("Location: view_exercise.php?updated=1");
                    exit();
                } else {
                    $data['error'] = "Error updating exercise. Please try again.";
                }
            } else {
                $data['error'] = implode(' ', $errors);
            }
        }
        
        // Get exercise types for dropdown
        $data['exercise_types'] = $this->exerciseModel->getExerciseTypes();
        
        // Load view
        $this->loadView('edit_exercise', $data);
    }
    
    // Load view helper method
    private function loadView($view, $data = []) {
        // Extract data array to variables
        extract($data);
        
        // Include the view file
        include __DIR__ . "/../views/{$view}.php";
    }
}
?>