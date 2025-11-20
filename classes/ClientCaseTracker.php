<?php
require_once __DIR__ . '/Database.php';

class ClientCaseTracker {
    private $conn;
    private $client_id;

    public function __construct($client_id) {
        $db = new Database();
        $this->conn = $db->getConnection();
        $this->client_id = $client_id;
    }

    private function checkColumnsExist() {
        $result = $this->conn->query("SHOW COLUMNS FROM case_tracker LIKE 'case_type'");
        return $result && $result->num_rows > 0;
    }

    public function createCase($data, $files) {
        // Case creation is no longer allowed for clients
        return ["Error: Clients cannot create cases. Please contact your lawyer to create cases for you."];
    }

    public function getMyCases() {
        $cases = [];
        
        // First, get the client's full name
        $client_name = '';
        $name_stmt = $this->conn->prepare("SELECT full_name FROM users WHERE id = ? AND role = 'client'");
        if ($name_stmt) {
            $name_stmt->bind_param('i', $this->client_id);
            $name_stmt->execute();
            $name_result = $name_stmt->get_result();
            if ($name_row = $name_result->fetch_assoc()) {
                $client_name = $name_row['full_name'];
            }
            $name_stmt->close();
        }
        
        // Get cases where client is involved (either by client_id or as plaintiff)
        $stmt = $this->conn->prepare("SELECT c.*, u.full_name as lawyer_name,
            CASE 
                WHEN c.client_id = ? THEN 'assigned_client'
                WHEN c.plaintiff = ? THEN 'plaintiff'
                ELSE 'other'
            END as client_role
            FROM case_tracker c 
            LEFT JOIN lawyers l ON c.lawyer_id = l.id 
            LEFT JOIN users u ON l.id = u.id AND u.role = 'lawyer'
            WHERE (c.client_id = ? OR c.plaintiff = ?) AND c.status != 'Hidden'
            ORDER BY c.created_at DESC");
        
        if ($stmt && !empty($client_name)) {
            $stmt->bind_param('isis', $this->client_id, $client_name, $this->client_id, $client_name);
            $stmt->execute();
            $result = $stmt->get_result();
            
            // Use array to avoid duplicates if client is both assigned and plaintiff
            $unique_cases = [];
            while ($row = $result->fetch_assoc()) {
                $case_id = $row['id'];
                if (!isset($unique_cases[$case_id])) {
                    $unique_cases[$case_id] = $row;
                }
            }
            $cases = array_values($unique_cases);
            $stmt->close();
        }
        
        return $cases;
    }

    public function updateCase($case_id, $data, $files) {
        // Case editing is no longer allowed for clients
        return ["Error: Clients cannot edit cases. Please contact your lawyer for case modifications."];
    }
}
?>