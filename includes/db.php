<?php
/**
 * Database connection class
 * Handles all database operations using MySQLi
 */

class Database {
    private $connection;
    private static $instance = null;

    /**
     * Private constructor for singleton pattern
     */
    private function __construct() {
        $this->connect();
    }

    /**
     * Get database instance (Singleton pattern)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    /**
     * Establish database connection
     */
    private function connect() {
        $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

        // Check connection
        if ($this->connection->connect_error) {
            die("Connection failed: " . $this->connection->connect_error);
        }

        // Set charset to UTF-8
        $this->connection->set_charset("utf8mb4");
    }

    /**
     * Get connection object
     */
    public function getConnection() {
        return $this->connection;
    }

    /**
     * Execute query with prepared statement
     */
    public function executeQuery($sql, $params = [], $types = "") {
        $stmt = $this->connection->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Query preparation failed: " . $this->connection->error);
        }

        if (!empty($params)) {
            if (empty($types)) {
                $types = str_repeat('s', count($params));
            }
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        
        return $stmt;
    }

    /**
     * Fetch single row
     */
    public function fetchOne($sql, $params = [], $types = "") {
        $stmt = $this->executeQuery($sql, $params, $types);
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row;
    }

    /**
     * Fetch all rows
     */
    public function fetchAll($sql, $params = [], $types = "") {
        $stmt = $this->executeQuery($sql, $params, $types);
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    /**
     * Insert data and return last insert ID
     */
    public function insert($sql, $params = [], $types = "") {
        $stmt = $this->executeQuery($sql, $params, $types);
        $insertId = $stmt->insert_id;
        $stmt->close();
        return $insertId;
    }

    /**
     * Update data and return affected rows
     */
    public function update($sql, $params = [], $types = "") {
        $stmt = $this->executeQuery($sql, $params, $types);
        $affectedRows = $stmt->affected_rows;
        $stmt->close();
        return $affectedRows;
    }

    /**
     * Close connection
     */
    public function close() {
        if ($this->connection) {
            $this->connection->close();
        }
    }

    /**
     * Prevent cloning of instance
     */
    private function __clone() {}

    /**
     * Prevent unserializing of instance
     */
    public function __wakeup() {}
}
?>