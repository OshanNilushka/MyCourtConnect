<?php
// classes/PasswordReset.php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/EmailService.php';

class PasswordReset {
    private $db;
    private $emailService;
    public $error = "";
    public $success = "";

    public function __construct() {
        $this->db = new Database();
        $this->emailService = new EmailService();
    }

    /**
     * Request a password reset by generating token and sending email
     */
    public function requestReset($email) {
        $email = strtolower(trim($email));
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error = "Please enter a valid email address.";
            return false;
        }

        $conn = $this->db->getConnection();
        
        // Check if user exists
        $stmt = $conn->prepare("SELECT id, full_name, role FROM users WHERE LOWER(email) = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            // Don't reveal if email exists or not for security
            $this->success = "If an account with this email exists, a password reset link has been sent.";
            return true;
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // Generate secure token
        $token = $this->generateResetToken();
        $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
        
        // Clean up old tokens for this email
        $cleanupStmt = $conn->prepare("DELETE FROM password_reset_tokens WHERE email = ? OR expires_at < NOW()");
        $cleanupStmt->bind_param("s", $email);
        $cleanupStmt->execute();
        $cleanupStmt->close();
        
        // Insert new token
        $insertStmt = $conn->prepare("INSERT INTO password_reset_tokens (email, token, expires_at) VALUES (?, ?, ?)");
        $insertStmt->bind_param("sss", $email, $token, $expiresAt);
        
        if ($insertStmt->execute()) {
            $insertStmt->close();
            
            // Send email
            $emailSent = $this->emailService->sendPasswordResetEmail($email, $token, $user['full_name']);
            
            if ($emailSent) {
                $this->success = "A password reset link has been sent to your email address. Please check your inbox and spam folder.";
                error_log("Password reset token sent successfully to: " . $email);
                return true;
            } else {
                $this->error = "Failed to send reset email. Please try again later or contact support.";
                error_log("Failed to send password reset email to: " . $email . " - " . $this->emailService->getLastError());
                
                // Clean up token since email failed
                $deleteStmt = $conn->prepare("DELETE FROM password_reset_tokens WHERE token = ?");
                $deleteStmt->bind_param("s", $token);
                $deleteStmt->execute();
                $deleteStmt->close();
                
                return false;
            }
        } else {
            $insertStmt->close();
            $this->error = "Database error. Please try again later.";
            error_log("Failed to insert password reset token for: " . $email);
            return false;
        }
    }

    /**
     * Verify if a reset token is valid
     */
    public function verifyToken($token) {
        if (empty($token)) {
            return false;
        }

        $conn = $this->db->getConnection();
        
        $stmt = $conn->prepare("SELECT email, expires_at, used FROM password_reset_tokens WHERE token = ? LIMIT 1");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt->close();
            return false;
        }
        
        $tokenData = $result->fetch_assoc();
        $stmt->close();
        
        // Check if token is used
        if ($tokenData['used']) {
            return false;
        }
        
        // Check if token is expired
        if (strtotime($tokenData['expires_at']) < time()) {
            return false;
        }
        
        return $tokenData['email'];
    }

    /**
     * Reset password using valid token
     */
    public function resetPassword($token, $newPassword) {
        if (empty($token) || empty($newPassword)) {
            $this->error = "Token and password are required.";
            return false;
        }

        // Validate password strength
        if (!$this->validatePassword($newPassword)) {
            return false;
        }

        $email = $this->verifyToken($token);
        if (!$email) {
            $this->error = "Invalid or expired reset token.";
            return false;
        }

        $conn = $this->db->getConnection();
        
        // Hash the new password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        // Update user password
        $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE LOWER(email) = ?");
        $updateStmt->bind_param("ss", $hashedPassword, $email);
        
        if ($updateStmt->execute()) {
            $updateStmt->close();
            
            // Mark token as used
            $markUsedStmt = $conn->prepare("UPDATE password_reset_tokens SET used = 1 WHERE token = ?");
            $markUsedStmt->bind_param("s", $token);
            $markUsedStmt->execute();
            $markUsedStmt->close();
            
            $this->success = "Your password has been successfully updated. You can now log in with your new password.";
            error_log("Password successfully reset for: " . $email);
            return true;
        } else {
            $updateStmt->close();
            $this->error = "Failed to update password. Please try again.";
            error_log("Failed to update password for: " . $email);
            return false;
        }
    }

    /**
     * Generate a secure reset token
     */
    private function generateResetToken() {
        return bin2hex(random_bytes(32)) . '_' . time();
    }

    /**
     * Validate password strength
     */
    private function validatePassword($password) {
        if (strlen($password) < 8) {
            $this->error = "Password must be at least 8 characters long.";
            return false;
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $this->error = "Password must contain at least one uppercase letter.";
            return false;
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $this->error = "Password must contain at least one lowercase letter.";
            return false;
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $this->error = "Password must contain at least one number.";
            return false;
        }
        
        return true;
    }

    /**
     * Clean up expired tokens (run periodically)
     */
    public function cleanupExpiredTokens() {
        $conn = $this->db->getConnection();
        $stmt = $conn->prepare("DELETE FROM password_reset_tokens WHERE expires_at < NOW()");
        $stmt->execute();
        $deletedCount = $stmt->affected_rows;
        $stmt->close();
        
        error_log("Cleaned up {$deletedCount} expired password reset tokens");
        return $deletedCount;
    }
}
?>