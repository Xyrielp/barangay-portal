<?php
class Resident {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function create($data) {
        $id = $this->generateUUID();
        $query = "INSERT INTO residents (id, barangay_id, household_id, first_name, middle_name, 
                  last_name, suffix, sex, birthdate, civil_status, education, occupation, 
                  mobile, email, national_id_no, address, qr_code) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $qr_code = $this->generateQRCode();
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $id, $data['barangay_id'], $data['household_id'] ?? null, $data['first_name'],
            $data['middle_name'] ?? null, $data['last_name'], $data['suffix'] ?? null,
            $data['sex'], $data['birthdate'], $data['civil_status'] ?? null,
            $data['education'] ?? null, $data['occupation'] ?? null, $data['mobile'] ?? null,
            $data['email'] ?? null, $data['national_id_no'] ?? null, $data['address'] ?? null, $qr_code
        ]);
    }
    
    public function search($query, $barangay_id = null) {
        $sql = "SELECT r.*, h.household_no, h.address_line 
                FROM residents r 
                LEFT JOIN households h ON r.household_id = h.id 
                WHERE (r.first_name LIKE ? OR r.last_name LIKE ? OR r.mobile LIKE ?)";
        
        $params = ["%$query%", "%$query%", "%$query%"];
        
        if ($barangay_id) {
            $sql .= " AND r.barangay_id = ?";
            $params[] = $barangay_id;
        }
        
        $sql .= " ORDER BY r.last_name, r.first_name LIMIT 50";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getAll($limit = 50) {
        $sql = "SELECT r.*, h.household_no, h.address_line 
                FROM residents r 
                LEFT JOIN households h ON r.household_id = h.id 
                ORDER BY r.created_at DESC LIMIT " . intval($limit);
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getById($id) {
        $sql = "SELECT r.*, h.household_no, h.address_line 
                FROM residents r 
                LEFT JOIN households h ON r.household_id = h.id 
                WHERE r.id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);
        return [$stmt->fetch(PDO::FETCH_ASSOC)];
    }
    
    public function update($data) {
        $query = "UPDATE residents SET first_name = ?, middle_name = ?, last_name = ?, 
                  suffix = ?, sex = ?, birthdate = ?, civil_status = ?, mobile = ?, 
                  address = ? WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['first_name'], $data['middle_name'] ?? null, $data['last_name'],
            $data['suffix'] ?? null, $data['sex'], $data['birthdate'],
            $data['civil_status'] ?? null, $data['mobile'] ?? null,
            $data['address'] ?? null, $data['resident_id']
        ]);
    }
    
    private function generateQRCode() {
        return 'QR' . date('Ymd') . rand(1000, 9999);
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