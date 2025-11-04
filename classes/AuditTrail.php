<?php
require_once __DIR__ . '/../config/database.php';

class AuditTrail {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    /**
     * Log audit trail
     */
    public function log($user_id, $action, $table_name, $record_id, $old_values = null, $new_values = null) {
        try {
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $user_agent = $_SERVER['HTTP_USER_AGENT'];
            
            $old_values_json = $old_values ? json_encode($old_values) : null;
            $new_values_json = $new_values ? json_encode($new_values) : null;
            
            $query = "INSERT INTO audit_trail 
                     (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) 
                     VALUES (:user_id, :action, :table_name, :record_id, :old_values, :new_values, :ip_address, :user_agent)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':table_name', $table_name);
            $stmt->bindParam(':record_id', $record_id);
            $stmt->bindParam(':old_values', $old_values_json);
            $stmt->bindParam(':new_values', $new_values_json);
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->bindParam(':user_agent', $user_agent);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Audit trail error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get audit logs with filters
     */
    public function getLogs($filters = [], $limit = 50, $offset = 0) {
        try {
            $query = "SELECT at.*, u.username, u.full_name 
                     FROM audit_trail at 
                     LEFT JOIN users u ON at.user_id = u.id 
                     WHERE 1=1";
            
            $params = [];
            
            if (!empty($filters['user_id'])) {
                $query .= " AND at.user_id = :user_id";
                $params[':user_id'] = $filters['user_id'];
            }
            
            if (!empty($filters['action'])) {
                $query .= " AND at.action = :action";
                $params[':action'] = $filters['action'];
            }
            
            if (!empty($filters['table_name'])) {
                $query .= " AND at.table_name = :table_name";
                $params[':table_name'] = $filters['table_name'];
            }
            
            if (!empty($filters['date_from'])) {
                $query .= " AND DATE(at.created_at) >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }
            
            if (!empty($filters['date_to'])) {
                $query .= " AND DATE(at.created_at) <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }
            
            $query .= " ORDER BY at.created_at DESC LIMIT :limit OFFSET :offset";
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get audit logs error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get total count for pagination
     */
    public function getCount($filters = []) {
        try {
            $query = "SELECT COUNT(*) as total FROM audit_trail WHERE 1=1";
            $params = [];
            
            if (!empty($filters['user_id'])) {
                $query .= " AND user_id = :user_id";
                $params[':user_id'] = $filters['user_id'];
            }
            
            if (!empty($filters['action'])) {
                $query .= " AND action = :action";
                $params[':action'] = $filters['action'];
            }
            
            if (!empty($filters['table_name'])) {
                $query .= " AND table_name = :table_name";
                $params[':table_name'] = $filters['table_name'];
            }
            
            if (!empty($filters['date_from'])) {
                $query .= " AND DATE(created_at) >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }
            
            if (!empty($filters['date_to'])) {
                $query .= " AND DATE(created_at) <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            $result = $stmt->fetch();
            
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Get audit count error: " . $e->getMessage());
            return 0;
        }
    }
}
