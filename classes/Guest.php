<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrail.php';

class Guest {
    private $conn;
    private $audit;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->audit = new AuditTrail();
    }
    
    /**
     * Create new guest
     */
    public function create($data, $user_id) {
        try {
            $query = "INSERT INTO guests (full_name, address, contact_number, email, created_by, updated_by) 
                     VALUES (:full_name, :address, :contact_number, :email, :created_by, :updated_by)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':full_name', $data['full_name']);
            $stmt->bindParam(':address', $data['address']);
            $stmt->bindParam(':contact_number', $data['contact_number']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':created_by', $user_id);
            $stmt->bindParam(':updated_by', $user_id);
            
            if ($stmt->execute()) {
                $guest_id = $this->conn->lastInsertId();
                
                // Log audit trail
                $this->audit->log($user_id, 'CREATE', 'guests', $guest_id, null, $data);
                
                return ['success' => true, 'guest_id' => $guest_id, 'message' => 'Guest added successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to add guest'];
        } catch (PDOException $e) {
            error_log("Create guest error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Update guest
     */
    public function update($id, $data, $user_id) {
        try {
            // Get old values for audit
            $old_data = $this->getById($id);
            
            $query = "UPDATE guests 
                     SET full_name = :full_name, 
                         address = :address, 
                         contact_number = :contact_number, 
                         email = :email, 
                         updated_by = :updated_by 
                     WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':full_name', $data['full_name']);
            $stmt->bindParam(':address', $data['address']);
            $stmt->bindParam(':contact_number', $data['contact_number']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':updated_by', $user_id);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                // Log audit trail
                $this->audit->log($user_id, 'UPDATE', 'guests', $id, $old_data, $data);
                
                return ['success' => true, 'message' => 'Guest updated successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to update guest'];
        } catch (PDOException $e) {
            error_log("Update guest error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    /**
     * Delete guest
     */
    public function delete($id, $user_id) {
        try {
            // Get guest data for audit before deletion
            $guest_data = $this->getById($id);
            
            $query = "DELETE FROM guests WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                // Log audit trail
                $this->audit->log($user_id, 'DELETE', 'guests', $id, $guest_data, null);
                
                return ['success' => true, 'message' => 'Guest deleted successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to delete guest'];
        } catch (PDOException $e) {
            error_log("Delete guest error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Cannot delete guest with existing bookings'];
        }
    }
    
    /**
     * Get guest by ID
     */
    public function getById($id) {
        try {
            $query = "SELECT g.*, u1.username as created_by_name, u2.username as updated_by_name 
                     FROM guests g 
                     LEFT JOIN users u1 ON g.created_by = u1.id 
                     LEFT JOIN users u2 ON g.updated_by = u2.id 
                     WHERE g.id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get guest error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Search guests
     */
    public function search($search_term, $limit = 10, $offset = 0) {
        try {
            $search_param = "%{$search_term}%";
            
            $query = "SELECT g.*, 
                     (SELECT COUNT(*) FROM bookings WHERE guest_id = g.id) as total_bookings,
                     (SELECT MAX(booking_date) FROM bookings WHERE guest_id = g.id) as last_visit
                     FROM guests g 
                     WHERE g.full_name LIKE :search 
                     OR g.contact_number LIKE :search 
                     OR g.address LIKE :search 
                     OR g.email LIKE :search
                     ORDER BY g.created_at DESC 
                     LIMIT :limit OFFSET :offset";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':search', $search_param);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Search guests error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get all guests with pagination
     */
    public function getAll($limit = 10, $offset = 0) {
        try {
            $query = "SELECT g.*, 
                     (SELECT COUNT(*) FROM bookings WHERE guest_id = g.id) as total_bookings,
                     (SELECT MAX(booking_date) FROM bookings WHERE guest_id = g.id) as last_visit
                     FROM guests g 
                     ORDER BY g.created_at DESC 
                     LIMIT :limit OFFSET :offset";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get all guests error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get total count
     */
    public function getCount($search_term = '') {
        try {
            if (!empty($search_term)) {
                $search_param = "%{$search_term}%";
                $query = "SELECT COUNT(*) as total FROM guests 
                         WHERE full_name LIKE :search 
                         OR contact_number LIKE :search 
                         OR address LIKE :search 
                         OR email LIKE :search";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':search', $search_param);
            } else {
                $query = "SELECT COUNT(*) as total FROM guests";
                $stmt = $this->conn->prepare($query);
            }
            
            $stmt->execute();
            $result = $stmt->fetch();
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Get guest count error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get frequent guests
     */
    public function getFrequentGuests($date_from, $date_to, $limit = 10) {
        try {
            $query = "SELECT g.*, COUNT(b.id) as visit_count, 
                     MAX(b.booking_date) as last_visit,
                     SUM(CASE WHEN b.payment_status = 'Paid' THEN b.amount ELSE 0 END) as total_spent
                     FROM guests g
                     INNER JOIN bookings b ON g.id = b.guest_id
                     WHERE b.booking_date BETWEEN :date_from AND :date_to
                     GROUP BY g.id
                     ORDER BY visit_count DESC, total_spent DESC
                     LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':date_from', $date_from);
            $stmt->bindParam(':date_to', $date_to);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get frequent guests error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Validate phone number format
     */
    public function validatePhone($phone) {
        // Philippine phone number format: +63XXXXXXXXXX or 09XXXXXXXXX
        $pattern = '/^(\+639|09)\d{9}$/';
        return preg_match($pattern, $phone);
    }
}
