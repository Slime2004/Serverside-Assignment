<?php
// File: HabitTracker/model/HabitModel.php

class HabitModel {
    private $conn;
    private $userId;
    
    public function __construct($conn, $userId) {
        $this->conn = $conn;
        $this->userId = $userId;
    }
    
    /**
     * Get all habits for a specific date
     */
    public function getHabits($date = null) {
        $date = $date ?: date('Y-m-d');
        $query = "
            SELECT h.*, 
                   hp.completed,
                   (SELECT COUNT(*) FROM habit_progress WHERE habit_id = h.habit_id AND completed = 1) as total_completions
            FROM habits h
            LEFT JOIN habit_progress hp ON h.habit_id = hp.habit_id AND hp.progress_date = ?
            WHERE h.user_id = ? AND h.is_active = 1
            ORDER BY h.created_at DESC
        ";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) return [];
        $stmt->bind_param("si", $date, $this->userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Get a single habit by ID
     */
    public function getHabit($habitId) {
        $stmt = $this->conn->prepare("SELECT * FROM habits WHERE habit_id = ? AND user_id = ?");
        if (!$stmt) return null;
        $stmt->bind_param("ii", $habitId, $this->userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    /**
     * Create a new habit
     */
    public function create($data) {
        $stmt = $this->conn->prepare("
            INSERT INTO habits (user_id, habit_name, description, category, frequency, target_days) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        if (!$stmt) return false;
        $stmt->bind_param("issssi", 
            $this->userId, 
            $data['habit_name'], 
            $data['description'], 
            $data['category'], 
            $data['frequency'], 
            $data['target_days']
        );
        return $stmt->execute();
    }
    
    /**
     * Update an existing habit
     */
    public function update($habitId, $data) {
        $stmt = $this->conn->prepare("
            UPDATE habits 
            SET habit_name = ?, description = ?, category = ?, frequency = ?, target_days = ?
            WHERE habit_id = ? AND user_id = ?
        ");
        if (!$stmt) return false;
        $stmt->bind_param("ssssiii", 
            $data['habit_name'], 
            $data['description'], 
            $data['category'], 
            $data['frequency'], 
            $data['target_days'],
            $habitId,
            $this->userId
        );
        return $stmt->execute();
    }
    
    /**
     * Delete a habit
     */
    public function delete($habitId) {
        $stmt = $this->conn->prepare("DELETE FROM habits WHERE habit_id = ? AND user_id = ?");
        if (!$stmt) return false;
        $stmt->bind_param("ii", $habitId, $this->userId);
        return $stmt->execute();
    }
    
    /**
     * Toggle habit progress for a specific date
     */
    public function toggleProgress($habitId, $date) {
        // Check if progress exists for this date
        $stmt = $this->conn->prepare("SELECT completed FROM habit_progress WHERE habit_id = ? AND progress_date = ?");
        if (!$stmt) return false;
        $stmt->bind_param("is", $habitId, $date);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Update existing progress
            $completed = !$result->fetch_assoc()['completed'];
            $stmt = $this->conn->prepare("UPDATE habit_progress SET completed = ? WHERE habit_id = ? AND progress_date = ?");
            $stmt->bind_param("iis", $completed, $habitId, $date);
        } else {
            // Insert new progress
            $completed = 1;
            $stmt = $this->conn->prepare("INSERT INTO habit_progress (habit_id, progress_date, completed) VALUES (?, ?, 1)");
            $stmt->bind_param("is", $habitId, $date);
        }
        
        $stmt->execute();
        return $completed;
    }
    
    /**
     * Get statistics for habits
     */
    public function getStats($date = null) {
        $date = $date ?: date('Y-m-d');
        $stats = ['total' => 0, 'completed' => 0, 'rate' => 0, 'weekData' => []];
        
        // Get total active habits
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM habits WHERE user_id = ? AND is_active = 1");
        if ($stmt) {
            $stmt->bind_param("i", $this->userId);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            $stats['total'] = $result['total'] ?? 0;
        }
        
        // Get completed habits for today
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as completed 
            FROM habit_progress hp 
            JOIN habits h ON hp.habit_id = h.habit_id 
            WHERE h.user_id = ? AND hp.progress_date = ? AND hp.completed = 1
        ");
        if ($stmt) {
            $stmt->bind_param("is", $this->userId, $date);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            $stats['completed'] = $result['completed'] ?? 0;
        }
        
        // Calculate completion rate
        $stats['rate'] = $stats['total'] > 0 
            ? round(($stats['completed'] / $stats['total']) * 100) 
            : 0;
        
        // Get week data (Sunday to Saturday)
        $stats['weekData'] = $this->getWeekData($date);
            
        return $stats;
    }
    
    /**
     * Get week data for statistics
     */
    private function getWeekData($date) {
        $weekData = [];
        $currentDate = new DateTime($date);
        $dayOfWeek = $currentDate->format('w'); // 0=Sunday, 1=Monday, ..., 6=Saturday
        
        // Find the Sunday of current week
        $startDate = clone $currentDate;
        $startDate->modify("-{$dayOfWeek} days");
        
        // Generate 7 days starting from Sunday
        for ($i = 0; $i < 7; $i++) {
            $dayDate = clone $startDate;
            $dayDate->modify("+$i days");
            $dateStr = $dayDate->format('Y-m-d');
            
            // Get completion count for this day
            $dayCompleted = 0;
            $totalHabits = $this->getTotalHabitsCount();
            
            if ($totalHabits > 0) {
                $stmt = $this->conn->prepare("
                    SELECT COUNT(*) as completed 
                    FROM habit_progress hp 
                    JOIN habits h ON hp.habit_id = h.habit_id 
                    WHERE h.user_id = ? AND hp.progress_date = ? AND hp.completed = 1
                ");
                if ($stmt) {
                    $stmt->bind_param("is", $this->userId, $dateStr);
                    $stmt->execute();
                    $result = $stmt->get_result()->fetch_assoc();
                    $dayCompleted = $result['completed'] ?? 0;
                }
            }
            
            $dayRate = $totalHabits > 0 ? round(($dayCompleted / $totalHabits) * 100) : 0;
            
            $weekData[] = [
                'date' => $dateStr,
                'day' => $dayDate->format('D'), // Sun, Mon, Tue, etc.
                'rate' => $dayRate,
                'isToday' => $dateStr === $date
            ];
        }
        
        return $weekData;
    }
    
    /**
     * Get total habits count
     */
    private function getTotalHabitsCount() {
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM habits WHERE user_id = ? AND is_active = 1");
        if (!$stmt) return 0;
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['total'] ?? 0;
    }
    
    /**
     * Get available categories
     */
    public function getCategories() {
        return [
            'Health & Fitness',
            'Study & Learning', 
            'Productivity',
            'Mindfulness',
            'Social',
            'Creative',
            'Financial',
            'Other'
        ];
    }
    
    /**
     * Get habit by frequency type
     */
    public function getHabitsByFrequency($habits, $frequency) {
        return array_filter($habits, function($h) use ($frequency) { 
            return ($h['frequency'] ?? 'daily') === $frequency; 
        });
    }
}
?>