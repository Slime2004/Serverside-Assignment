<?php
// File: HabitTracker/controller/HabitController.php

require_once(__DIR__ . '/../model/HabitModel.php');

class HabitController {
    private $model;
    private $userId;
    
    public function __construct($conn, $userId) {
        $this->userId = $userId;
        $this->model = new HabitModel($conn, $userId);
    }
    
    /**
     * Handle dashboard display
     */
    public function dashboard($date = null, $filter = 'all') {
        $date = $date ?: date('Y-m-d');
        
        // Get habits and statistics
        $habits = $this->model->getHabits($date);
        $stats = $this->model->getStats($date);
        
        // Separate habits by frequency
        $dailyHabits = $this->model->getHabitsByFrequency($habits, 'daily');
        $weeklyHabits = $this->model->getHabitsByFrequency($habits, 'weekly');
        
        // Apply filter
        if ($filter === 'daily') {
            $weeklyHabits = [];
        } elseif ($filter === 'weekly') {
            $dailyHabits = [];
        }
        
        return [
            'habits' => $habits,
            'dailyHabits' => $dailyHabits,
            'weeklyHabits' => $weeklyHabits,
            'stats' => $stats,
            'date' => $date,
            'filter' => $filter
        ];
    }
    
    /**
     * Toggle habit completion
     */
    public function toggleHabit($habitId, $date) {
        // Verify habit belongs to user
        if (!$this->model->getHabit($habitId)) {
            return ['success' => false, 'message' => 'Habit not found'];
        }
        
        $completed = $this->model->toggleProgress($habitId, $date);
        return ['success' => true, 'completed' => $completed];
    }
    
    /**
     * Add new habit
     */
    public function addHabit($postData) {
        // Validate and sanitize input
        $data = [
            'habit_name' => htmlspecialchars(trim($postData['habit_name'] ?? '')),
            'description' => htmlspecialchars(trim($postData['description'] ?? '')),
            'category' => htmlspecialchars($postData['category'] ?? 'Other'),
            'frequency' => htmlspecialchars($postData['frequency'] ?? 'daily'),
            'target_days' => intval($postData['target_days'] ?? 7)
        ];
        
        // Validate required fields
        if (empty($data['habit_name'])) {
            return ['success' => false, 'message' => 'Habit name is required'];
        }
        
        if ($data['target_days'] < 1 || $data['target_days'] > 7) {
            return ['success' => false, 'message' => 'Target days must be between 1 and 7'];
        }
        
        // Create habit
        if ($this->model->create($data)) {
            return ['success' => true, 'message' => 'Habit created successfully!'];
        } else {
            return ['success' => false, 'message' => 'Failed to create habit'];
        }
    }
    
    /**
     * Edit existing habit
     */
    public function editHabit($habitId, $postData) {
        // Verify habit belongs to user
        $habit = $this->model->getHabit($habitId);
        if (!$habit) {
            return ['success' => false, 'message' => 'Habit not found'];
        }
        
        // Validate and sanitize input
        $data = [
            'habit_name' => htmlspecialchars(trim($postData['habit_name'] ?? '')),
            'description' => htmlspecialchars(trim($postData['description'] ?? '')),
            'category' => htmlspecialchars($postData['category'] ?? 'Other'),
            'frequency' => htmlspecialchars($postData['frequency'] ?? 'daily'),
            'target_days' => intval($postData['target_days'] ?? 7)
        ];
        
        // Validate required fields
        if (empty($data['habit_name'])) {
            return ['success' => false, 'message' => 'Habit name is required'];
        }
        
        if ($data['target_days'] < 1 || $data['target_days'] > 7) {
            return ['success' => false, 'message' => 'Target days must be between 1 and 7'];
        }
        
        // Update habit
        if ($this->model->update($habitId, $data)) {
            return ['success' => true, 'message' => 'Habit updated successfully!'];
        } else {
            return ['success' => false, 'message' => 'Failed to update habit'];
        }
    }
    
    /**
     * Delete habit
     */
    public function deleteHabit($habitId) {
        // Verify habit belongs to user
        if (!$this->model->getHabit($habitId)) {
            return ['success' => false, 'message' => 'Habit not found'];
        }
        
        if ($this->model->delete($habitId)) {
            return ['success' => true, 'message' => 'Habit deleted successfully!'];
        } else {
            return ['success' => false, 'message' => 'Failed to delete habit'];
        }
    }
    
    /**
     * Get habit details
     */
    public function getHabitDetails($habitId) {
        return $this->model->getHabit($habitId);
    }
    
    /**
     * Get categories
     */
    public function getCategories() {
        return $this->model->getCategories();
    }
    
    /**
     * Handle AJAX requests
     */
    public function handleAjaxRequest($action, $data) {
        header('Content-Type: application/json');
        
        switch ($action) {
            case 'toggle':
                $habitId = $data['habit_id'] ?? 0;
                $date = $data['date'] ?? date('Y-m-d');
                $result = $this->toggleHabit($habitId, $date);
                echo json_encode($result);
                break;
                
            case 'getStats':
                $date = $data['date'] ?? date('Y-m-d');
                $stats = $this->model->getStats($date);
                echo json_encode(['success' => true, 'stats' => $stats]);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
        exit;
    }
}
?>