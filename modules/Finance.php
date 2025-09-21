<?php
class Finance {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function createBudget($data) {
        $id = $this->generateUUID();
        $query = "INSERT INTO budgets (id, project_id, fiscal_year, source, 
                  amount_allocated, approved_by) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $id, $data['project_id'], $data['fiscal_year'], $data['source'],
            $data['amount_allocated'], $data['approved_by']
        ]);
    }
    
    public function createDisbursement($data) {
        $id = $this->generateUUID();
        $query = "INSERT INTO disbursements (id, project_id, date, payee, amount, 
                  mop, dv_no, ors_no, particulars) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $id, $data['project_id'], $data['date'], $data['payee'], $data['amount'],
            $data['mop'] ?? 'cash', $data['dv_no'] ?? null, 
            $data['ors_no'] ?? null, $data['particulars']
        ]);
    }
    
    public function getCollections($date_from = null, $date_to = null) {
        $sql = "SELECT p.*, ct.name as certificate_name, 
                CONCAT(r.first_name, ' ', r.last_name) as resident_name
                FROM payments p 
                JOIN clearance_requests cr ON p.clearance_request_id = cr.id 
                JOIN certificate_types ct ON cr.certificate_type_id = ct.id 
                JOIN residents r ON cr.resident_id = r.id 
                WHERE 1=1";
        
        $params = [];
        if ($date_from) {
            $sql .= " AND DATE(p.paid_at) >= ?";
            $params[] = $date_from;
        }
        if ($date_to) {
            $sql .= " AND DATE(p.paid_at) <= ?";
            $params[] = $date_to;
        }
        
        $sql .= " ORDER BY p.paid_at DESC LIMIT 100";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getDisbursements($project_id = null) {
        $sql = "SELECT d.*, p.title as project_title 
                FROM disbursements d 
                JOIN projects p ON d.project_id = p.id";
        
        $params = [];
        if ($project_id) {
            $sql .= " WHERE d.project_id = ?";
            $params[] = $project_id;
        }
        
        $sql .= " ORDER BY d.date DESC LIMIT 100";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getBudgetSummary($fiscal_year = null) {
        $sql = "SELECT b.source, 
                SUM(b.amount_allocated) as total_allocated,
                COALESCE(SUM(d.amount), 0) as total_disbursed
                FROM budgets b 
                LEFT JOIN disbursements d ON b.project_id = d.project_id";
        
        $params = [];
        if ($fiscal_year) {
            $sql .= " WHERE b.fiscal_year = ?";
            $params[] = $fiscal_year;
        } else {
            $sql .= " WHERE b.fiscal_year = YEAR(NOW())";
        }
        
        $sql .= " GROUP BY b.source";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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