<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

class Auth {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    /**
     * Login user
     */
    public function login($username, $password, $ip_address, $user_agent) {
        try {
            $query = "SELECT id, username, password, full_name, email, role, status 
                     FROM users WHERE username = :username AND status = 'Active'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch();
                
                if (password_verify($password, $user['password'])) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Update last login
                    $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";
                    $updateStmt = $this->conn->prepare($updateQuery);
                    $updateStmt->bindParam(':id', $user['id']);
                    $updateStmt->execute();
                    
                    // Log access
                    $this->logAccess($user['id'], $username, 'Login', $ip_address, $user_agent, 'Success');
                    
                    return ['success' => true, 'role' => $user['role']];
                }
            }
            
            // Log failed attempt
            $this->logAccess(null, $username, 'Login Failed', $ip_address, $user_agent, 'Failed');
            return ['success' => false, 'message' => 'Invalid username or password'];
            
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed. Please try again.'];
        }
    }
    
    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $this->logAccess($_SESSION['user_id'], $_SESSION['username'], 'Logout', 
                           $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'], 'Success');
        }
        
        session_unset();
        session_destroy();
        return true;
    }
    
    /**
     * Change password
     */
    public function changePassword($user_id, $old_password, $new_password) {
        try {
            // Verify old password
            $query = "SELECT password FROM users WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $user_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch();
                
                if (password_verify($old_password, $user['password'])) {
                    // Update password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $updateQuery = "UPDATE users SET password = :password WHERE id = :id";
                    $updateStmt = $this->conn->prepare($updateQuery);
                    $updateStmt->bindParam(':password', $hashed_password);
                    $updateStmt->bindParam(':id', $user_id);
                    
                    if ($updateStmt->execute()) {
                        return ['success' => true, 'message' => 'Password changed successfully'];
                    }
                }
                return ['success' => false, 'message' => 'Old password is incorrect'];
            }
            return ['success' => false, 'message' => 'User not found'];
            
        } catch (PDOException $e) {
            error_log("Change password error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to change password'];
        }
    }
    
    /**
     * Log access
     */
    private function logAccess($user_id, $username, $action, $ip_address, $user_agent, $status) {
        try {
            $query = "INSERT INTO access_logs (user_id, username, action, ip_address, user_agent, status) 
                     VALUES (:user_id, :username, :action, :ip_address, :user_agent, :status)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->bindParam(':user_agent', $user_agent);
            $stmt->bindParam(':status', $status);
            $stmt->execute();
        } catch (PDOException $e) {
            error_log("Log access error: " . $e->getMessage());
        }
    }
}
