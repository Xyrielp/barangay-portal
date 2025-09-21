<?php
class Announcement {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function create($data) {
        $query = "INSERT INTO announcements (barangay_id, title, content_md, 
                  audience, created_by, publish_at, expire_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['barangay_id'], $data['title'], $data['content_md'],
            $data['audience'] ?? 'public', $data['created_by'],
            $data['publish_at'] ?? date('Y-m-d H:i:s'), $data['expire_at'] ?? null
        ]);
    }
    
    public function getAll($audience = null, $limit = 50) {
        $sql = "SELECT a.*, u.username as author 
                FROM announcements a 
                LEFT JOIN users u ON a.created_by = u.id 
                WHERE a.publish_at <= NOW()";
        
        $params = [];
        if ($audience) {
            $sql .= " AND a.audience = ?";
            $params[] = $audience;
        }
        
        $sql .= " ORDER BY a.publish_at DESC LIMIT " . intval($limit);
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>