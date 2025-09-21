<?php
class Clearance {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function createRequest($resident_id, $certificate_type_id, $purpose) {
        $id = $this->generateUUID();
        $tracking_no = $this->generateTrackingNumber();
        
        $query = "INSERT INTO clearance_requests (id, resident_id, certificate_type_id, 
                  purpose, tracking_no, status) VALUES (?, ?, ?, ?, ?, 'pending')";
        
        $stmt = $this->conn->prepare($query);
        if ($stmt->execute([$id, $resident_id, $certificate_type_id, $purpose, $tracking_no])) {
            return $tracking_no;
        }
        return false;
    }
    
    public function updateStatus($id, $status, $user_id = null) {
        $query = "UPDATE clearance_requests SET status = ?";
        $params = [$status];
        
        if ($status === 'approved' && $user_id) {
            $query .= ", approved_by = ?, approved_at = NOW()";
            $params[] = $user_id;
        } elseif ($status === 'released') {
            $query .= ", released_at = NOW()";
        }
        
        $query .= " WHERE id = ?";
        $params[] = $id;
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute($params);
    }
    
    public function getByTracking($tracking_no) {
        $query = "SELECT cr.*, ct.name as certificate_name, ct.fee_amount,
                  r.first_name, r.last_name, r.middle_name 
                  FROM clearance_requests cr 
                  JOIN certificate_types ct ON cr.certificate_type_id = ct.id 
                  JOIN residents r ON cr.resident_id = r.id 
                  WHERE cr.tracking_no = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$tracking_no]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getAll($limit = 50) {
        $query = "SELECT cr.*, ct.name as certificate_name, ct.fee_amount,
                  CONCAT(r.first_name, ' ', r.last_name) as resident_name
                  FROM clearance_requests cr 
                  JOIN certificate_types ct ON cr.certificate_type_id = ct.id 
                  JOIN residents r ON cr.resident_id = r.id 
                  ORDER BY cr.requested_at DESC LIMIT " . intval($limit);
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function generateTrackingNumber() {
        return 'BR' . date('Ymd') . rand(100000, 999999);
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