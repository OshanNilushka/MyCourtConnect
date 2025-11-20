<?php
// classes/Database.php
class Database {
    private $host = "localhost";
    private $username = "root";
    private $password = "";
    private $database = "mycourtconnect";
    private $port = 3307;
    public $connection;

    public function __construct() {
        $this->connect();
    }

    private function connect() {
        $this->connection = new mysqli($this->host, $this->username, $this->password, $this->database, $this->port);
        if ($this->connection->connect_error) {
            die("Connection failed: " . $this->connection->connect_error);
        }
        
        // Set connection options for better stability
        $this->connection->set_charset("utf8");
        $this->connection->options(MYSQLI_OPT_CONNECT_TIMEOUT, 60);
        $this->connection->options(MYSQLI_OPT_READ_TIMEOUT, 60);
    }

    public function getConnection() {
        // Check if connection is still alive
        try {
            if (!$this->connection || !$this->connection->ping()) {
                $this->connect();
            }
        } catch (Exception $e) {
            $this->connect();
        }
        return $this->connection;
    }

    public function reconnect() {
        try {
            if ($this->connection) {
                $this->connection->close();
            }
        } catch (Exception $e) {
            // Ignore close errors
        }
        $this->connect();
        return $this->connection;
    }
}
?>