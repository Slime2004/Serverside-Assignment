<?php
class Exercise {
    private $conn;
    
    public function __construct($database) {
        $this->conn = $database;
    }
    
    // Get all exercises for a user
    public function getAllByUserId($user_id) {
        $sql = "SELECT * FROM exercises WHERE user_id = ? ORDER BY date DESC, created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Get recent exercises (last 5)
    public function getRecentByUserId($user_id, $limit = 5) {
        $sql = "SELECT * FROM exercises WHERE user_id = ? ORDER BY date DESC, created_at DESC LIMIT ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $user_id, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Get exercise by ID and user ID
    public function getByIdAndUserId($id, $user_id) {
        $sql = "SELECT * FROM exercises WHERE id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    // Get user statistics
    public function getUserStats($user_id) {
        $sql = "SELECT 
            COUNT(*) as total_exercises,
            SUM(duration) as total_duration,
            SUM(calories) as total_calories,
            AVG(duration) as avg_duration
            FROM exercises WHERE user_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    // Get exercises grouped by type
    public function getExercisesByType($user_id) {
        $exercises = $this->getAllByUserId($user_id);
        $types = [];
        
        foreach ($exercises as $exercise) {
            $type = $exercise['exercise_type'];
            if (!isset($types[$type])) {
                $types[$type] = ['count' => 0, 'duration' => 0, 'calories' => 0];
            }
            $types[$type]['count']++;
            $types[$type]['duration'] += $exercise['duration'];
            $types[$type]['calories'] += $exercise['calories'];
        }
        
        return $types;
    }
    
    // Create new exercise
    public function create($user_id, $name, $type, $duration, $calories, $date) {
        $sql = "INSERT INTO exercises (user_id, exercise_name, exercise_type, duration, calories, date) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ississ", $user_id, $name, $type, $duration, $calories, $date);
        return $stmt->execute();
    }
    
    // Update exercise
    public function update($id, $user_id, $name, $type, $duration, $calories, $date) {
        $sql = "UPDATE exercises SET exercise_name = ?, exercise_type = ?, duration = ?, calories = ?, date = ? WHERE id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssiisii", $name, $type, $duration, $calories, $date, $id, $user_id);
        return $stmt->execute();
    }
    
    // Delete exercise
    public function delete($id, $user_id) {
        $sql = "DELETE FROM exercises WHERE id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $id, $user_id);
        return $stmt->execute();
    }
    
    // Validate exercise data
    public function validate($name, $type, $duration, $calories, $date) {
        $errors = [];
        
        if (empty(trim($name))) {
            $errors[] = "Exercise name is required.";
        }
        
        if (empty($type)) {
            $errors[] = "Please select an exercise type.";
        }
        
        if ($duration <= 0) {
            $errors[] = "Duration must be greater than 0.";
        }
        
        if ($calories < 0) {
            $errors[] = "Calories cannot be negative.";
        }
        
        if (empty($date)) {
            $errors[] = "Date is required.";
        }
        
        return $errors;
    }
    
    // Get available exercise types
    public function getExerciseTypes() {
        return [
            'Running', 'Walking', 'Cycling', 'Swimming', 
            'Weight Training', 'Yoga', 'Basketball', 'Soccer', 'Other'
        ];
    }
}
?>