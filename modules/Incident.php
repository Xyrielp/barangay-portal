<?php
class Incident {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function create($data) {
        $query = "INSERT INTO incidents (barangay_id, type, date_time, location_text, 
                  description, reported_by_resident_id, created_by) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['barangay_id'], $data['type'], $data['date_time'],
            $data['location_text'], $data['description'], 
            $data['reported_by_resident_id'] ?? null, $data['created_by']
        ]);
    }
    
    public function getAll($limit = 50) {
        $sql = "SELECT i.*, r.first_name, r.last_name 
                FROM incidents i 
                LEFT JOIN residents r ON i.reported_by_resident_id = r.id 
                ORDER BY i.date_time DESC LIMIT " . intval($limit);
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function updateStatus($id, $status) {
        $query = "UPDATE incidents SET status = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$status, $id]);
    }
    
    public function update($data) {
        $query = "UPDATE incidents SET type = ?, date_time = ?, location_text = ?, 
                  description = ?, status = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['type'], $data['date_time'], $data['location_text'],
            $data['description'], $data['status'], $data['incident_id']
        ]);
    }
    
    public function getById($id) {
        $sql = "SELECT i.*, r.first_name, r.last_name 
                FROM incidents i 
                LEFT JOIN residents r ON i.reported_by_resident_id = r.id 
                WHERE i.id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>