<?php
/**
 * EncryptedDocumentManager Class
 * Handles secure storage and retrieval of encrypted PDF documents using user passwords
 */
class EncryptedDocumentManager {
    private $conn;
    private $cipher = 'AES-256-CBC';
    
    public function __construct($database_connection) {
        $this->conn = $database_connection;
    }
    
    /**
     * Generate a secure key from user password
     */
    private function generateKey($password, $salt) {
        return hash_pbkdf2('sha256', $password, $salt, 10000, 32, true);
    }
    
    /**
     * Generate a random salt
     */
    private function generateSalt() {
        return random_bytes(16);
    }
    
    /**
     * Generate a random IV
     */
    private function generateIV() {
        return random_bytes(openssl_cipher_iv_length($this->cipher));
    }
    
    /**
     * Encrypt document content
     */
    private function encryptContent($content, $password) {
        $salt = $this->generateSalt();
        $iv = $this->generateIV();
        $key = $this->generateKey($password, $salt);
        
        $encrypted = openssl_encrypt($content, $this->cipher, $key, 0, $iv);
        
        if ($encrypted === false) {
            throw new Exception('Encryption failed');
        }
        
        // Combine salt, iv, and encrypted content
        return base64_encode($salt . $iv . $encrypted);
    }
    
    /**
     * Decrypt document content
     */
    private function decryptContent($encryptedData, $password) {
        $data = base64_decode($encryptedData);
        
        if ($data === false) {
            throw new Exception('Invalid encrypted data');
        }
        
        // Extract salt, iv, and encrypted content
        $salt = substr($data, 0, 16);
        $iv = substr($data, 16, openssl_cipher_iv_length($this->cipher));
        $encrypted = substr($data, 16 + openssl_cipher_iv_length($this->cipher));
        
        $key = $this->generateKey($password, $salt);
        $decrypted = openssl_decrypt($encrypted, $this->cipher, $key, 0, $iv);
        
        if ($decrypted === false) {
            throw new Exception('Decryption failed - Invalid password or corrupted data');
        }
        
        return $decrypted;
    }
    
    /**
     * Store encrypted document in database
     */
    public function storeDocument($userId, $userRole, $filename, $fileContent, $password, $options = []) {
        try {
            // Validate file type (PDF only)
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->buffer($fileContent);
            
            if ($mimeType !== 'application/pdf') {
                throw new Exception('Only PDF files are allowed');
            }
            
            // Encrypt the file content
            $encryptedContent = $this->encryptContent($fileContent, $password);
            
            // Prepare document metadata
            $title = $options['title'] ?? pathinfo($filename, PATHINFO_FILENAME);
            $description = $options['description'] ?? '';
            $category = $options['category'] ?? 'general';
            $tags = $options['tags'] ?? '';
            $fileSize = strlen($fileContent);
            
            // Insert into database
            $stmt = $this->conn->prepare("
                INSERT INTO documents (
                    user_id, user_role, title, description, filename, 
                    encrypted_content, file_size, mime_type, category, tags,
                    created_at, updated_at, is_active
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), 1)
            ");
            
            $stmt->bind_param(
                'isssssssss',
                $userId, $userRole, $title, $description, $filename,
                $encryptedContent, $fileSize, $mimeType, $category, $tags
            );
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'document_id' => $this->conn->insert_id,
                    'message' => 'Document encrypted and stored successfully'
                ];
            } else {
                throw new Exception('Failed to store document in database');
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Retrieve and decrypt document
     */
    public function retrieveDocument($documentId, $userId, $userRole, $password) {
        try {
            // Get document from database
            $stmt = $this->conn->prepare("
                SELECT id, title, filename, encrypted_content, file_size, mime_type, 
                       category, tags, created_at, updated_at
                FROM documents 
                WHERE id = ? AND user_id = ? AND user_role = ? AND is_active = 1
            ");
            
            $stmt->bind_param('iis', $documentId, $userId, $userRole);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                throw new Exception('Document not found or access denied');
            }
            
            $document = $result->fetch_assoc();
            
            // Decrypt the content
            $decryptedContent = $this->decryptContent($document['encrypted_content'], $password);
            
            return [
                'success' => true,
                'document' => [
                    'id' => $document['id'],
                    'title' => $document['title'],
                    'filename' => $document['filename'],
                    'content' => $decryptedContent,
                    'file_size' => $document['file_size'],
                    'mime_type' => $document['mime_type'],
                    'category' => $document['category'],
                    'tags' => $document['tags'],
                    'created_at' => $document['created_at'],
                    'updated_at' => $document['updated_at']
                ]
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get user's document list (metadata only, no content)
     */
    public function getUserDocuments($userId, $userRole, $options = []) {
        $category = $options['category'] ?? null;
        $search = $options['search'] ?? null;
        $limit = $options['limit'] ?? 50;
        $offset = $options['offset'] ?? 0;
        
        $whereClause = "WHERE user_id = ? AND user_role = ? AND is_active = 1";
        $params = [$userId, $userRole];
        $types = 'is';
        
        if ($category) {
            $whereClause .= " AND category = ?";
            $params[] = $category;
            $types .= 's';
        }
        
        if ($search) {
            $whereClause .= " AND (title LIKE ? OR description LIKE ? OR tags LIKE ?)";
            $searchTerm = "%{$search}%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
            $types .= 'sss';
        }
        
        $stmt = $this->conn->prepare("
            SELECT id, title, description, filename, file_size, mime_type, 
                   category, tags, created_at, updated_at
            FROM documents 
            {$whereClause}
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?
        ");
        
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $documents = [];
        while ($row = $result->fetch_assoc()) {
            $documents[] = $row;
        }
        
        return $documents;
    }
    
    /**
     * Delete document (soft delete)
     */
    public function deleteDocument($documentId, $userId, $userRole) {
        $stmt = $this->conn->prepare("
            UPDATE documents 
            SET is_active = 0, updated_at = NOW() 
            WHERE id = ? AND user_id = ? AND user_role = ?
        ");
        
        $stmt->bind_param('iis', $documentId, $userId, $userRole);
        return $stmt->execute();
    }
    
    /**
     * Update document metadata (not content)
     */
    public function updateDocumentMetadata($documentId, $userId, $userRole, $updates) {
        $allowedFields = ['title', 'description', 'category', 'tags'];
        $setClause = [];
        $params = [];
        $types = '';
        
        foreach ($updates as $field => $value) {
            if (in_array($field, $allowedFields)) {
                $setClause[] = "{$field} = ?";
                $params[] = $value;
                $types .= 's';
            }
        }
        
        if (empty($setClause)) {
            return false;
        }
        
        $params[] = $documentId;
        $params[] = $userId;
        $params[] = $userRole;
        $types .= 'iis';
        
        $stmt = $this->conn->prepare("
            UPDATE documents 
            SET " . implode(', ', $setClause) . ", updated_at = NOW() 
            WHERE id = ? AND user_id = ? AND user_role = ?
        ");
        
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }
    
    /**
     * Verify password by attempting to decrypt a small portion
     */
    public function verifyPassword($documentId, $userId, $userRole, $password) {
        try {
            $stmt = $this->conn->prepare("
                SELECT encrypted_content 
                FROM documents 
                WHERE id = ? AND user_id = ? AND user_role = ? AND is_active = 1
                LIMIT 1
            ");
            
            $stmt->bind_param('iis', $documentId, $userId, $userRole);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                return false;
            }
            
            $document = $result->fetch_assoc();
            
            // Try to decrypt - if it fails, password is wrong
            $this->decryptContent($document['encrypted_content'], $password);
            return true;
            
        } catch (Exception $e) {
            return false;
        }
    }
}
?>