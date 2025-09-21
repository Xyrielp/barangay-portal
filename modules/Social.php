<?php
class Social {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function enrollBeneficiary($data) {
        $query = "INSERT INTO beneficiaries (id, resident_id, program, id_no, status) 
                  VALUES (UUID(), ?, ?, ?, 'active')";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['resident_id'], $data['program'], $data['id_no'] ?? null
        ]);
    }
    
    public function releaseAid($data) {
        $query = "INSERT INTO aid_releases (id, beneficiary_id, date, amount, purpose, released_by) 
                  VALUES (UUID(), ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['beneficiary_id'], $data['date'], $data['amount'] ?? 0,
            $data['purpose'], $data['released_by']
        ]);
    }
    
    public function getBeneficiaries($program = null) {
        $sql = "SELECT b.*, CONCAT(r.first_name, ' ', r.last_name) as resident_name,
                r.birthdate, h.address_line
                FROM beneficiaries b 
                JOIN residents r ON b.resident_id = r.id 
                LEFT JOIN households h ON r.household_id = h.id 
                WHERE b.status = 'active'";
        
        $params = [];
        if ($program) {
            $sql .= " AND b.program = ?";
            $params[] = $program;
        }
        
        $sql .= " ORDER BY b.enrolled_at DESC LIMIT 100";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getAidReleases($beneficiary_id = null) {
        $sql = "SELECT ar.*, b.program, CONCAT(r.first_name, ' ', r.last_name) as resident_name
                FROM aid_releases ar 
                JOIN beneficiaries b ON ar.beneficiary_id = b.id 
                JOIN residents r ON b.resident_id = r.id";
        
        $params = [];
        if ($beneficiary_id) {
            $sql .= " WHERE ar.beneficiary_id = ?";
            $params[] = $beneficiary_id;
        }
        
        $sql .= " ORDER BY ar.date DESC LIMIT 100";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>