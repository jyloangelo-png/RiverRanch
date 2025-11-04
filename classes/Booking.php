<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrail.php';

class Booking {
    private $conn;
    private $audit;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->audit = new AuditTrail();
    }
    
    /**
     * Create new booking
     */
    public function create($data, $user_id) {
        try {
            $this->conn->beginTransaction();
            
            $query = "INSERT INTO bookings 
                     (guest_id, package_id, booking_date, check_in_time, check_out_time, 
                      payment_method, amount, reference_id, payment_status, payment_date, notes, created_by, updated_by) 
                     VALUES 
                     (:guest_id, :package_id, :booking_date, :check_in_time, :check_out_time, 
                      :payment_method, :amount, :reference_id, :payment_status, :payment_date, :notes, :created_by, :updated_by)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':guest_id', $data['guest_id']);
            $stmt->bindParam(':package_id', $data['package_id']);
            $stmt->bindParam(':booking_date', $data['booking_date']);
            $stmt->bindParam(':check_in_time', $data['check_in_time']);
            $stmt->bindParam(':check_out_time', $data['check_out_time']);
            $stmt->bindParam(':payment_method', $data['payment_method']);
            $stmt->bindParam(':amount', $data['amount']);
            $stmt->bindParam(':reference_id', $data['reference_id']);
            $stmt->bindParam(':payment_status', $data['payment_status']);
            $stmt->bindParam(':payment_date', $data['payment_date']);
            $stmt->bindParam(':notes', $data['notes']);
            $stmt->bindParam(':created_by', $user_id);
            $stmt->bindParam(':updated_by', $user_id);
            
            if ($stmt->execute()) {
                $booking_id = $this->conn->lastInsertId();
                
                // Update guest visit count
                $updateQuery = "UPDATE guests SET visit_count = visit_count + 1 WHERE id = :guest_id";
                $updateStmt = $this->conn->prepare($updateQuery);
                $updateStmt->bindParam(':guest_id', $data['guest_id']);
                $updateStmt->execute();
                
                // Log audit trail
                $this->audit->log($user_id, 'CREATE', 'bookings', $booking_id, null, $data);
                
                $this->conn->commit();
                
                return ['success' => true, 'booking_id' => $booking_id, 'message' => 'Booking created successfully'];
            }
            
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Failed to create booking'];
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Create booking error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    /**
     * Update booking
     */
    public function update($id, $data, $user_id) {
        try {
            // Get old values for audit
            $old_data = $this->getById($id);
            
            $query = "UPDATE bookings 
                     SET guest_id = :guest_id, 
                         package_id = :package_id, 
                         booking_date = :booking_date, 
                         check_in_time = :check_in_time, 
                         check_out_time = :check_out_time, 
                         payment_method = :payment_method, 
                         amount = :amount, 
                         reference_id = :reference_id, 
                         payment_status = :payment_status, 
                         payment_date = :payment_date, 
                         notes = :notes, 
                         updated_by = :updated_by 
                     WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':guest_id', $data['guest_id']);
            $stmt->bindParam(':package_id', $data['package_id']);
            $stmt->bindParam(':booking_date', $data['booking_date']);
            $stmt->bindParam(':check_in_time', $data['check_in_time']);
            $stmt->bindParam(':check_out_time', $data['check_out_time']);
            $stmt->bindParam(':payment_method', $data['payment_method']);
            $stmt->bindParam(':amount', $data['amount']);
            $stmt->bindParam(':reference_id', $data['reference_id']);
            $stmt->bindParam(':payment_status', $data['payment_status']);
            $stmt->bindParam(':payment_date', $data['payment_date']);
            $stmt->bindParam(':notes', $data['notes']);
            $stmt->bindParam(':updated_by', $user_id);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                // Log audit trail
                $this->audit->log($user_id, 'UPDATE', 'bookings', $id, $old_data, $data);
                
                return ['success' => true, 'message' => 'Booking updated successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to update booking'];
        } catch (PDOException $e) {
            error_log("Update booking error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    /**
     * Delete booking
     */
    public function delete($id, $user_id) {
        try {
            // Get booking data for audit before deletion
            $booking_data = $this->getById($id);
            
            $query = "DELETE FROM bookings WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                // Log audit trail
                $this->audit->log($user_id, 'DELETE', 'bookings', $id, $booking_data, null);
                
                return ['success' => true, 'message' => 'Booking deleted successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to delete booking'];
        } catch (PDOException $e) {
            error_log("Delete booking error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    /**
     * Get booking by ID
     */
    public function getById($id) {
        try {
            $query = "SELECT b.*, g.full_name as guest_name, g.contact_number, 
                     p.package_name, p.rate as package_rate,
                     u1.username as created_by_name, u2.username as updated_by_name 
                     FROM bookings b 
                     INNER JOIN guests g ON b.guest_id = g.id 
                     INNER JOIN package_rates p ON b.package_id = p.id 
                     LEFT JOIN users u1 ON b.created_by = u1.id 
                     LEFT JOIN users u2 ON b.updated_by = u2.id 
                     WHERE b.id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get booking error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get all bookings with pagination
     */
    public function getAll($filters = [], $limit = 10, $offset = 0) {
        try {
            $query = "SELECT b.*, g.full_name as guest_name, g.contact_number, 
                     p.package_name, u.username as created_by_name 
                     FROM bookings b 
                     INNER JOIN guests g ON b.guest_id = g.id 
                     INNER JOIN package_rates p ON b.package_id = p.id 
                     LEFT JOIN users u ON b.created_by = u.id 
                     WHERE 1=1";
            
            $params = [];
            
            if (!empty($filters['date_from'])) {
                $query .= " AND b.booking_date >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }
            
            if (!empty($filters['date_to'])) {
                $query .= " AND b.booking_date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }
            
            if (!empty($filters['payment_status'])) {
                $query .= " AND b.payment_status = :payment_status";
                $params[':payment_status'] = $filters['payment_status'];
            }
            
            if (!empty($filters['payment_method'])) {
                $query .= " AND b.payment_method = :payment_method";
                $params[':payment_method'] = $filters['payment_method'];
            }
            
            if (!empty($filters['guest_id'])) {
                $query .= " AND b.guest_id = :guest_id";
                $params[':guest_id'] = $filters['guest_id'];
            }
            
            $query .= " ORDER BY b.booking_date DESC, b.created_at DESC LIMIT :limit OFFSET :offset";
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get all bookings error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get total count
     */
    public function getCount($filters = []) {
        try {
            $query = "SELECT COUNT(*) as total FROM bookings WHERE 1=1";
            $params = [];
            
            if (!empty($filters['date_from'])) {
                $query .= " AND booking_date >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }
            
            if (!empty($filters['date_to'])) {
                $query .= " AND booking_date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }
            
            if (!empty($filters['payment_status'])) {
                $query .= " AND payment_status = :payment_status";
                $params[':payment_status'] = $filters['payment_status'];
            }
            
            if (!empty($filters['payment_method'])) {
                $query .= " AND payment_method = :payment_method";
                $params[':payment_method'] = $filters['payment_method'];
            }
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            $result = $stmt->fetch();
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Get booking count error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get daily collections report
     */
    public function getDailyCollections($date_from, $date_to) {
        try {
            $query = "SELECT 
                     DATE(payment_date) as collection_date,
                     payment_method,
                     COUNT(*) as transaction_count,
                     SUM(amount) as total_amount
                     FROM bookings
                     WHERE payment_status = 'Paid' 
                     AND payment_date IS NOT NULL
                     AND DATE(payment_date) BETWEEN :date_from AND :date_to
                     GROUP BY DATE(payment_date), payment_method
                     ORDER BY collection_date DESC, payment_method";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':date_from', $date_from);
            $stmt->bindParam(':date_to', $date_to);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get daily collections error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get daily bookings summary
     */
    public function getDailySummary($date_from, $date_to) {
        try {
            $query = "SELECT 
                     b.booking_date,
                     p.package_name,
                     COUNT(*) as booking_count,
                     SUM(CASE WHEN b.payment_status = 'Paid' THEN 1 ELSE 0 END) as paid_count,
                     SUM(CASE WHEN b.payment_status = 'Paid' THEN b.amount ELSE 0 END) as total_amount
                     FROM bookings b
                     INNER JOIN package_rates p ON b.package_id = p.id
                     WHERE b.booking_date BETWEEN :date_from AND :date_to
                     GROUP BY b.booking_date, p.package_name
                     ORDER BY b.booking_date DESC, p.package_name";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':date_from', $date_from);
            $stmt->bindParam(':date_to', $date_to);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get daily summary error: " . $e->getMessage());
            return [];
        }
    }
}
