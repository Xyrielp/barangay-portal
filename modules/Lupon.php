<?php
class Lupon {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function createCase($data) {
        $case_no = $this->generateCaseNumber();
        
        $query = "INSERT INTO cases (id, incident_id, case_no, complainant_resident_id, 
                  respondent_resident_id, status) 
                  VALUES (UUID(), ?, ?, ?, ?, 'filed')";
        
        $stmt = $this->conn->prepare($query);
        if ($stmt->execute([
            $data['incident_id'] ?? null, $case_no,
            $data['complainant_resident_id'], $data['respondent_resident_id']
        ])) {
            return $case_no;
        }
        return false;
    }
    
    public function scheduleSession($data) {
        try {
            $mediator_id = null;
            if (!empty($data['mediator_id']) && $data['mediator_id'] !== '') {
                $mediator_id = $data['mediator_id'];
            }
            
            $query = "INSERT INTO lupon_sessions (id, case_id, schedule_at, venue, mediator_id) 
                      VALUES (UUID(), ?, ?, ?, ?)";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([
                $data['case_id'], 
                $data['schedule_at'], 
                $data['venue'], 
                $mediator_id
            ]);
            
            if (!$result) {
                $errorInfo = $stmt->errorInfo();
                throw new Exception('SQL Error: ' . $errorInfo[2]);
            }
            
            return $result;
        } catch (PDOException $e) {
            throw new Exception('Database error: ' . $e->getMessage());
        }
    }
    
    public function updateSessionOutcome($session_id, $outcome, $notes = null) {
        $query = "UPDATE lupon_sessions SET outcome = ?, notes = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$outcome, $notes, $session_id]);
    }
    
    public function getCases($status = null) {
        $sql = "SELECT c.*, 
                CONCAT(cr.first_name, ' ', cr.last_name) as complainant_name,
                CONCAT(rr.first_name, ' ', rr.last_name) as respondent_name,
                i.type as incident_type, i.description as incident_description
                FROM cases c 
                LEFT JOIN residents cr ON c.complainant_resident_id = cr.id 
                LEFT JOIN residents rr ON c.respondent_resident_id = rr.id 
                LEFT JOIN incidents i ON c.incident_id = i.id";
        
        $params = [];
        if ($status) {
            $sql .= " WHERE c.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY c.created_at DESC LIMIT 50";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getSessions($case_id) {
        $query = "SELECT ls.*, lm.full_name as mediator_name 
                  FROM lupon_sessions ls 
                  LEFT JOIN lupon_mediators lm ON ls.mediator_id = lm.id 
                  WHERE ls.case_id = ? 
                  ORDER BY ls.schedule_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$case_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function updateCase($data) {
        $query = "UPDATE cases SET status = ?, complainant_resident_id = ?, 
                  respondent_resident_id = ?, notes = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['status'], $data['complainant_resident_id'],
            $data['respondent_resident_id'], $data['notes'] ?? null,
            $data['case_id']
        ]);
    }
    
    public function getCaseById($id) {
        $sql = "SELECT c.*, 
                CONCAT(cr.first_name, ' ', cr.last_name) as complainant_name,
                CONCAT(rr.first_name, ' ', rr.last_name) as respondent_name,
                i.type as incident_type, i.description as incident_description
                FROM cases c 
                LEFT JOIN residents cr ON c.complainant_resident_id = cr.id 
                LEFT JOIN residents rr ON c.respondent_resident_id = rr.id 
                LEFT JOIN incidents i ON c.incident_id = i.id 
                WHERE c.id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function generateCaseNumber() {
        return 'CASE-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }
}
?>