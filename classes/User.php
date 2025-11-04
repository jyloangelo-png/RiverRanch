<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrail.php';

class User {
    private $conn;
    private $audit;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->audit = new AuditTrail();
    }
    
    /**
     * Create new user
     */
    public function create($data, $admin_id) {
        try {
            // Check if username already exists
            $checkQuery = "SELECT id FROM users WHERE username = :username";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindParam(':username', $data['username']);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Username already exists'];
            }
            
            $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
            
            $query = "INSERT INTO users (username, password, full_name, email, role, status) 
                     VALUES (:username, :password, :full_name, :email, :role, :status)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $data['username']);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':full_name', $data['full_name']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':role', $data['role']);
            $stmt->bindParam(':status', $data['status']);
            
            if ($stmt->execute()) {
                $user_id = $this->conn->lastInsertId();
                
                // Log audit trail
                $audit_data = $data;
                unset($audit_data['password']); // Don't log password
                $this->audit->log($admin_id, 'CREATE', 'users', $user_id, null, $audit_data);
                
                return ['success' => true, 'user_id' => $user_id, 'message' => 'User created successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to create user'];
        } catch (PDOException $e) {
            error_log("Create user error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    /**
     * Update user
     */
    public function update($id, $data, $admin_id) {
        try {
            // Get old values for audit
            $old_data = $this->getById($id);
            
            $query = "UPDATE users 
                     SET full_name = :full_name, 
                         email = :email, 
                         role = :role, 
                         status = :status 
                     WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':full_name', $data['full_name']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':role', $data['role']);
            $stmt->bindParam(':status', $data['status']);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                // Log audit trail
                $this->audit->log($admin_id, 'UPDATE', 'users', $id, $old_data, $data);
                
                return ['success' => true, 'message' => 'User updated successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to update user'];
        } catch (PDOException $e) {
            error_log("Update user error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    /**
     * Reset user password
     */
    public function resetPassword($id, $new_password, $admin_id) {
        try {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $query = "UPDATE users SET password = :password WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                // Log audit trail
                $this->audit->log($admin_id, 'RESET_PASSWORD', 'users', $id, null, ['action' => 'Password reset']);
                
                return ['success' => true, 'message' => 'Password reset successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to reset password'];
        } catch (PDOException $e) {
            error_log("Reset password error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    /**
     * Delete user
     */
    public function delete($id, $admin_id) {
        try {
            // Prevent deleting own account
            if ($id == $admin_id) {
                return ['success' => false, 'message' => 'Cannot delete your own account'];
            }
            
            // Get user data for audit before deletion
            $user_data = $this->getById($id);
            
            $query = "DELETE FROM users WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                // Log audit trail
                unset($user_data['password']); // Don't log password
                $this->audit->log($admin_id, 'DELETE', 'users', $id, $user_data, null);
                
                return ['success' => true, 'message' => 'User deleted successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to delete user'];
        } catch (PDOException $e) {
            error_log("Delete user error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    /**
     * Get user by ID
     */
    public function getById($id) {
        try {
            $query = "SELECT id, username, full_name, email, role, status, created_at, updated_at, last_login 
                     FROM users WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get user error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get all users
     */
    public function getAll($limit = 50, $offset = 0) {
        try {
            $query = "SELECT id, username, full_name, email, role, status, created_at, last_login 
                     FROM users 
                     ORDER BY created_at DESC 
                     LIMIT :limit OFFSET :offset";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get all users error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get total count
     */
    public function getCount() {
        try {
            $query = "SELECT COUNT(*) as total FROM users";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch();
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Get user count error: " . $e->getMessage());
            return 0;
        }
    }
}
