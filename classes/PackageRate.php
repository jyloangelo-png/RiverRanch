<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrail.php';

class PackageRate {
    private $conn;
    private $audit;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->audit = new AuditTrail();
    }
    
    /**
     * Create new package rate
     */
    public function create($data, $admin_id) {
        try {
            $query = "INSERT INTO package_rates (package_name, rate, description, status) 
                     VALUES (:package_name, :rate, :description, :status)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':package_name', $data['package_name']);
            $stmt->bindParam(':rate', $data['rate']);
            $stmt->bindParam(':description', $data['description']);
            $stmt->bindParam(':status', $data['status']);
            
            if ($stmt->execute()) {
                $package_id = $this->conn->lastInsertId();
                
                // Log audit trail
                $this->audit->log($admin_id, 'CREATE', 'package_rates', $package_id, null, $data);
                
                return ['success' => true, 'package_id' => $package_id, 'message' => 'Package rate created successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to create package rate'];
        } catch (PDOException $e) {
            error_log("Create package rate error: " . $e->getMessage());
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                return ['success' => false, 'message' => 'Package name already exists'];
            }
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    /**
     * Update package rate
     */
    public function update($id, $data, $admin_id) {
        try {
            // Get old values for audit
            $old_data = $this->getById($id);
            
            $query = "UPDATE package_rates 
                     SET package_name = :package_name, 
                         rate = :rate, 
                         description = :description, 
                         status = :status 
                     WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':package_name', $data['package_name']);
            $stmt->bindParam(':rate', $data['rate']);
            $stmt->bindParam(':description', $data['description']);
            $stmt->bindParam(':status', $data['status']);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                // Log audit trail
                $this->audit->log($admin_id, 'UPDATE', 'package_rates', $id, $old_data, $data);
                
                return ['success' => true, 'message' => 'Package rate updated successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to update package rate'];
        } catch (PDOException $e) {
            error_log("Update package rate error: " . $e->getMessage());
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                return ['success' => false, 'message' => 'Package name already exists'];
            }
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    /**
     * Delete package rate
     */
    public function delete($id, $admin_id) {
        try {
            // Check if package is used in bookings
            $checkQuery = "SELECT COUNT(*) as count FROM bookings WHERE package_id = :id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindParam(':id', $id);
            $checkStmt->execute();
            $result = $checkStmt->fetch();
            
            if ($result['count'] > 0) {
                return ['success' => false, 'message' => 'Cannot delete package rate with existing bookings'];
            }
            
            // Get package data for audit before deletion
            $package_data = $this->getById($id);
            
            $query = "DELETE FROM package_rates WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                // Log audit trail
                $this->audit->log($admin_id, 'DELETE', 'package_rates', $id, $package_data, null);
                
                return ['success' => true, 'message' => 'Package rate deleted successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to delete package rate'];
        } catch (PDOException $e) {
            error_log("Delete package rate error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    /**
     * Get package rate by ID
     */
    public function getById($id) {
        try {
            $query = "SELECT * FROM package_rates WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get package rate error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get all package rates
     */
    public function getAll($active_only = false) {
        try {
            $query = "SELECT * FROM package_rates";
            
            if ($active_only) {
                $query .= " WHERE status = 'Active'";
            }
            
            $query .= " ORDER BY package_name";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get all package rates error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get package rate by name
     */
    public function getByName($package_name) {
        try {
            $query = "SELECT * FROM package_rates WHERE package_name = :package_name";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':package_name', $package_name);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get package by name error: " . $e->getMessage());
            return null;
        }
    }
}
