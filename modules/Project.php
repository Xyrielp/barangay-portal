<?php
class Project {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function create($data) {
        $id = $this->generateUUID();
        $query = "INSERT INTO projects (id, barangay_id, title, category, owner_user_id, 
                  start_date, end_date, summary, status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'planned')";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $id, $data['barangay_id'], $data['title'], $data['category'],
            $data['owner_user_id'], $data['start_date'], $data['end_date'], $data['summary']
        ]);
    }
    
    public function getAll($limit = 50) {
        $sql = "SELECT p.*, u.username as owner_name 
                FROM projects p 
                LEFT JOIN users u ON p.owner_user_id = u.id 
                ORDER BY p.created_at DESC LIMIT " . intval($limit);
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getById($id) {
        $sql = "SELECT p.*, u.username as owner_name 
                FROM projects p 
                LEFT JOIN users u ON p.owner_user_id = u.id 
                WHERE p.id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);
        return [$stmt->fetch(PDO::FETCH_ASSOC)];
    }
    
    public function update($data) {
        $query = "UPDATE projects SET title = ?, category = ?, status = ?, 
                  start_date = ?, end_date = ?, summary = ? WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['title'], $data['category'], $data['status'],
            $data['start_date'], $data['end_date'], $data['summary'], $data['project_id']
        ]);
    }
    
    public function updateStatus($id, $status) {
        $query = "UPDATE projects SET status = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$status, $id]);
    }
    
    private function generateUUID() {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}
?>