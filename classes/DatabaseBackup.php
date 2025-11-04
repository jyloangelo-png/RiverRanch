<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

class DatabaseBackup {
    private $conn;
    private $dbName;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->dbName = 'guest_logging_system';
    }
    
    /**
     * Create database backup
     */
    public function createBackup() {
        try {
            $filename = 'backup_' . $this->dbName . '_' . date('Y-m-d_His') . '.sql';
            $filepath = BACKUP_PATH . $filename;
            
            // Get all tables
            $tables = [];
            $result = $this->conn->query("SHOW TABLES");
            while ($row = $result->fetch(PDO::FETCH_NUM)) {
                $tables[] = $row[0];
            }
            
            // Start backup content
            $backup = "-- Database Backup\n";
            $backup .= "-- Database: {$this->dbName}\n";
            $backup .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
            $backup .= "SET FOREIGN_KEY_CHECKS=0;\n";
            $backup .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
            $backup .= "SET time_zone = \"+00:00\";\n\n";
            
            // Loop through tables
            foreach ($tables as $table) {
                // Drop table
                $backup .= "-- --------------------------------------------------------\n";
                $backup .= "-- Table: `{$table}`\n";
                $backup .= "-- --------------------------------------------------------\n\n";
                $backup .= "DROP TABLE IF EXISTS `{$table}`;\n";
                
                // Create table
                $result = $this->conn->query("SHOW CREATE TABLE `{$table}`");
                $row = $result->fetch(PDO::FETCH_NUM);
                $backup .= $row[1] . ";\n\n";
                
                // Table data
                $result = $this->conn->query("SELECT * FROM `{$table}`");
                $num_rows = $result->rowCount();
                
                if ($num_rows > 0) {
                    $backup .= "-- Data for table `{$table}`\n\n";
                    
                    // Get column names
                    $result2 = $this->conn->query("SHOW COLUMNS FROM `{$table}`");
                    $columns = [];
                    while ($col = $result2->fetch(PDO::FETCH_ASSOC)) {
                        $columns[] = $col['Field'];
                    }
                    
                    $backup .= "INSERT INTO `{$table}` (`" . implode('`, `', $columns) . "`) VALUES\n";
                    
                    $rows = $result->fetchAll(PDO::FETCH_ASSOC);
                    $row_count = 0;
                    foreach ($rows as $row) {
                        $values = [];
                        foreach ($row as $value) {
                            if ($value === null) {
                                $values[] = 'NULL';
                            } else {
                                $values[] = "'" . $this->conn->quote($value) . "'";
                            }
                        }
                        
                        $backup .= "(" . implode(", ", $values) . ")";
                        $row_count++;
                        
                        if ($row_count < $num_rows) {
                            $backup .= ",\n";
                        } else {
                            $backup .= ";\n\n";
                        }
                    }
                }
            }
            
            $backup .= "SET FOREIGN_KEY_CHECKS=1;\n";
            
            // Write to file
            file_put_contents($filepath, $backup);
            
            return [
                'success' => true,
                'filename' => $filename,
                'filepath' => $filepath,
                'size' => filesize($filepath),
                'message' => 'Backup created successfully'
            ];
            
        } catch (Exception $e) {
            error_log("Backup error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to create backup: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Download backup file
     */
    public function downloadBackup($filename) {
        $filepath = BACKUP_PATH . $filename;
        
        if (!file_exists($filepath)) {
            return ['success' => false, 'message' => 'Backup file not found'];
        }
        
        header('Content-Description: File Transfer');
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . basename($filepath) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    }
    
    /**
     * Get list of backups
     */
    public function getBackupList() {
        try {
            $backups = [];
            $files = glob(BACKUP_PATH . '*.sql');
            
            foreach ($files as $file) {
                $backups[] = [
                    'filename' => basename($file),
                    'size' => filesize($file),
                    'date' => date('Y-m-d H:i:s', filemtime($file))
                ];
            }
            
            // Sort by date (newest first)
            usort($backups, function($a, $b) {
                return strtotime($b['date']) - strtotime($a['date']);
            });
            
            return $backups;
        } catch (Exception $e) {
            error_log("Get backup list error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Delete backup file
     */
    public function deleteBackup($filename) {
        try {
            $filepath = BACKUP_PATH . $filename;
            
            if (!file_exists($filepath)) {
                return ['success' => false, 'message' => 'Backup file not found'];
            }
            
            if (unlink($filepath)) {
                return ['success' => true, 'message' => 'Backup deleted successfully'];
            }
            
            return ['success' => false, 'message' => 'Failed to delete backup'];
        } catch (Exception $e) {
            error_log("Delete backup error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete backup'];
        }
    }
    
    /**
     * Restore database from backup
     */
    public function restoreBackup($filename) {
        try {
            $filepath = BACKUP_PATH . $filename;
            
            if (!file_exists($filepath)) {
                return ['success' => false, 'message' => 'Backup file not found'];
            }
            
            // Read SQL file
            $sql = file_get_contents($filepath);
            
            // Execute SQL
            $this->conn->exec($sql);
            
            return ['success' => true, 'message' => 'Database restored successfully'];
        } catch (Exception $e) {
            error_log("Restore backup error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to restore backup: ' . $e->getMessage()];
        }
    }
}
