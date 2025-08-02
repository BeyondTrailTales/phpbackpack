<?php
/**
 * Database Connection Class
 * 
 * Handles database connections and provides query methods
 */

namespace BeyondTrailTales\Core;

use PDO;
use PDOException;

class Database {
    private static $instance = null;
    private $connection;
    private $statement;
    
    /**
     * Private constructor for singleton pattern
     */
    private function __construct() {
        try {
            require_once __DIR__ . '/../config/database.php';
            
            $dsn = getDatabaseDSN();
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, PDO_OPTIONS);
            
        } catch (PDOException $e) {
            $this->handleError($e, "Database connection failed");
        }
    }
    
    /**
     * Get database instance (singleton)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Prepare and execute a query
     */
    public function query($sql, $params = []) {
        try {
            $this->statement = $this->connection->prepare($sql);
            
            // Bind parameters
            foreach ($params as $key => $value) {
                if (is_int($key)) {
                    $this->statement->bindValue($key + 1, $value);
                } else {
                    $this->statement->bindValue(':' . $key, $value);
                }
            }
            
            $this->statement->execute();
            return $this;
            
        } catch (PDOException $e) {
            $this->handleError($e, "Query execution failed");
        }
    }
    
    /**
     * Get all results
     */
    public function fetchAll() {
        return $this->statement->fetchAll();
    }
    
    /**
     * Get single result
     */
    public function fetch() {
        return $this->statement->fetch();
    }
    
    /**
     * Get single column value
     */
    public function fetchColumn($column = 0) {
        return $this->statement->fetchColumn($column);
    }
    
    /**
     * Get row count
     */
    public function rowCount() {
        return $this->statement->rowCount();
    }
    
    /**
     * Get last insert ID
     */
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        return $this->connection->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        return $this->connection->rollBack();
    }
    
    /**
     * Insert data
     */
    public function insert($table, $data) {
        $fields = array_keys($data);
        $placeholders = array_map(function($field) { return ':' . $field; }, $fields);
        
        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $table,
            implode(', ', $fields),
            implode(', ', $placeholders)
        );
        
        $this->query($sql, $data);
        return $this->lastInsertId();
    }
    
    /**
     * Update data
     */
    public function update($table, $data, $where, $whereParams = []) {
        $setPairs = [];
        foreach ($data as $field => $value) {
            $setPairs[] = "$field = :set_$field";
        }
        
        $sql = sprintf(
            "UPDATE %s SET %s WHERE %s",
            $table,
            implode(', ', $setPairs),
            $where
        );
        
        // Prefix data keys to avoid conflicts with where params
        $params = [];
        foreach ($data as $key => $value) {
            $params["set_$key"] = $value;
        }
        
        // Add where parameters
        foreach ($whereParams as $key => $value) {
            $params[$key] = $value;
        }
        
        $this->query($sql, $params);
        return $this->rowCount();
    }
    
    /**
     * Delete data
     */
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM $table WHERE $where";
        $this->query($sql, $params);
        return $this->rowCount();
    }
    
    /**
     * Select data with pagination
     */
    public function select($table, $where = null, $params = [], $options = []) {
        $sql = "SELECT * FROM $table";
        
        if ($where) {
            $sql .= " WHERE $where";
        }
        
        if (isset($options['order'])) {
            $sql .= " ORDER BY " . $options['order'];
        }
        
        if (isset($options['limit'])) {
            $sql .= " LIMIT " . (int)$options['limit'];
            
            if (isset($options['offset'])) {
                $sql .= " OFFSET " . (int)$options['offset'];
            }
        }
        
        $this->query($sql, $params);
        
        if (isset($options['single']) && $options['single']) {
            return $this->fetch();
        }
        
        return $this->fetchAll();
    }
    
    /**
     * Count records
     */
    public function count($table, $where = null, $params = []) {
        $sql = "SELECT COUNT(*) FROM $table";
        
        if ($where) {
            $sql .= " WHERE $where";
        }
        
        $this->query($sql, $params);
        return (int)$this->fetchColumn();
    }
    
    /**
     * Check if record exists
     */
    public function exists($table, $where, $params = []) {
        return $this->count($table, $where, $params) > 0;
    }
    
    /**
     * Handle database errors
     */
    private function handleError(PDOException $e, $message = "Database error") {
        // Log error (implement proper logging)
        error_log($message . ": " . $e->getMessage());
        
        // In production, don't expose database errors
        if (getenv('APP_ENV') === 'production') {
            throw new \Exception($message);
        } else {
            throw new \Exception($message . ": " . $e->getMessage());
        }
    }
    
    /**
     * Prevent cloning
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        throw new \Exception("Cannot unserialize singleton");
    }
}