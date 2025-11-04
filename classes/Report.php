<?php
require_once __DIR__ . '/../config/database.php';

class Report {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    /**
     * Get daily guest arrivals
     */
    public function getDailyArrivals($date_from, $date_to) {
        try {
            $query = "SELECT 
                     b.booking_date,
                     b.id as booking_id,
                     g.full_name,
                     g.contact_number,
                     p.package_name,
                     b.check_in_time,
                     b.check_out_time,
                     b.payment_status,
                     b.amount
                     FROM bookings b
                     INNER JOIN guests g ON b.guest_id = g.id
                     INNER JOIN package_rates p ON b.package_id = p.id
                     WHERE b.booking_date BETWEEN :date_from AND :date_to
                     ORDER BY b.booking_date DESC, b.check_in_time ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':date_from', $date_from);
            $stmt->bindParam(':date_to', $date_to);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get daily arrivals error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get collection summary
     */
    public function getCollectionSummary($date_from, $date_to) {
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
            error_log("Get collection summary error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get revenue summary
     */
    public function getRevenueSummary($date_from, $date_to) {
        try {
            $query = "SELECT 
                     COUNT(*) as total_bookings,
                     SUM(CASE WHEN payment_status = 'Paid' THEN 1 ELSE 0 END) as paid_bookings,
                     SUM(CASE WHEN payment_status = 'Pending' THEN 1 ELSE 0 END) as pending_bookings,
                     SUM(CASE WHEN payment_status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled_bookings,
                     SUM(CASE WHEN payment_status = 'Paid' THEN amount ELSE 0 END) as total_revenue,
                     SUM(CASE WHEN payment_status = 'Pending' THEN amount ELSE 0 END) as pending_amount,
                     SUM(CASE WHEN payment_method = 'Cash' AND payment_status = 'Paid' THEN amount ELSE 0 END) as cash_total,
                     SUM(CASE WHEN payment_method = 'GCash' AND payment_status = 'Paid' THEN amount ELSE 0 END) as gcash_total,
                     SUM(CASE WHEN payment_method = 'PayMaya' AND payment_status = 'Paid' THEN amount ELSE 0 END) as paymaya_total
                     FROM bookings
                     WHERE booking_date BETWEEN :date_from AND :date_to";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':date_from', $date_from);
            $stmt->bindParam(':date_to', $date_to);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get revenue summary error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get package performance
     */
    public function getPackagePerformance($date_from, $date_to) {
        try {
            $query = "SELECT 
                     p.package_name,
                     COUNT(b.id) as booking_count,
                     SUM(CASE WHEN b.payment_status = 'Paid' THEN 1 ELSE 0 END) as paid_count,
                     SUM(CASE WHEN b.payment_status = 'Paid' THEN b.amount ELSE 0 END) as total_revenue,
                     AVG(CASE WHEN b.payment_status = 'Paid' THEN b.amount ELSE NULL END) as avg_revenue
                     FROM package_rates p
                     LEFT JOIN bookings b ON p.id = b.package_id 
                         AND b.booking_date BETWEEN :date_from AND :date_to
                     GROUP BY p.id, p.package_name
                     ORDER BY total_revenue DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':date_from', $date_from);
            $stmt->bindParam(':date_to', $date_to);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get package performance error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get frequent guests
     */
    public function getFrequentGuests($date_from, $date_to, $limit = 20) {
        try {
            $query = "SELECT 
                     g.id,
                     g.full_name,
                     g.contact_number,
                     g.address,
                     COUNT(b.id) as visit_count,
                     MAX(b.booking_date) as last_visit,
                     MIN(b.booking_date) as first_visit,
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
     * Get dashboard statistics
     */
    public function getDashboardStats() {
        try {
            $today = date('Y-m-d');
            $month_start = date('Y-m-01');
            
            $query = "SELECT 
                     (SELECT COUNT(*) FROM guests) as total_guests,
                     (SELECT COUNT(*) FROM bookings WHERE booking_date = :today) as today_bookings,
                     (SELECT COUNT(*) FROM bookings WHERE booking_date >= :month_start) as month_bookings,
                     (SELECT SUM(amount) FROM bookings WHERE payment_status = 'Paid' AND DATE(payment_date) = :today) as today_revenue,
                     (SELECT SUM(amount) FROM bookings WHERE payment_status = 'Paid' AND DATE(payment_date) >= :month_start) as month_revenue,
                     (SELECT COUNT(*) FROM bookings WHERE payment_status = 'Pending') as pending_payments";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':today', $today);
            $stmt->bindParam(':month_start', $month_start);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get dashboard stats error: " . $e->getMessage());
            return null;
        }
    }
}
