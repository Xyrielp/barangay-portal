<?php
class Health {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function getHealthProfiles() {
        $query = "SELECT hp.*, r.first_name, r.last_name, r.address 
                  FROM health_profiles hp 
                  JOIN residents r ON hp.resident_id = r.id 
                  ORDER BY r.last_name, r.first_name";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getImmunizations() {
        $query = "SELECT i.*, r.first_name, r.last_name 
                  FROM immunizations i 
                  JOIN residents r ON i.resident_id = r.id 
                  ORDER BY i.date_administered DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function addImmunization($data) {
        $query = "INSERT INTO immunizations (id, resident_id, vaccine, dose_no, date_administered, provider) 
                  VALUES (UUID(), ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['resident_id'],
            $data['vaccine'],
            $data['dose_no'],
            $data['date_administered'],
            $data['provider']
        ]);
    }
    
    public function getStats() {
        $stats = [];
        
        // Total health profiles
        $stmt = $this->conn->query("SELECT COUNT(*) as count FROM health_profiles");
        $stats['profiles'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Total immunizations
        $stmt = $this->conn->query("SELECT COUNT(*) as count FROM immunizations");
        $stats['immunizations'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Pending checkups (profiles without recent checkup)
        $stmt = $this->conn->query("SELECT COUNT(*) as count FROM health_profiles WHERE last_checkup_at IS NULL OR last_checkup_at < DATE_SUB(NOW(), INTERVAL 1 YEAR)");
        $stats['pending_checkups'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        return $stats;
    }
    
    public function getResidentHealth($resident_id) {
        $query = "SELECT hp.*, r.first_name, r.last_name 
                  FROM health_profiles hp 
                  JOIN residents r ON hp.resident_id = r.id 
                  WHERE hp.resident_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$resident_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function createProfile($data) {
        $query = "INSERT INTO health_profiles (id, resident_id, blood_type, allergies, medical_conditions, emergency_contact, emergency_phone) 
                  VALUES (UUID(), ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['resident_id'],
            $data['blood_type'] ?? null,
            $data['allergies'] ?? null,
            $data['medical_conditions'] ?? null,
            $data['emergency_contact'] ?? null,
            $data['emergency_phone'] ?? null
        ]);
    }
}
?>