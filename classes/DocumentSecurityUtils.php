<?php
/**
 * Document Security Utilities
 * Helper functions for password management and security
 */

class DocumentSecurityUtils {
    
    /**
     * Check password strength
     */
    public static function checkPasswordStrength($password) {
        $score = 0;
        $feedback = [];
        
        // Length check
        if (strlen($password) >= 8) {
            $score += 2;
        } elseif (strlen($password) >= 6) {
            $score += 1;
            $feedback[] = "Password should be at least 8 characters long";
        } else {
            $feedback[] = "Password is too short (minimum 6 characters)";
        }
        
        // Uppercase check
        if (preg_match('/[A-Z]/', $password)) {
            $score += 1;
        } else {
            $feedback[] = "Add uppercase letters for better security";
        }
        
        // Lowercase check
        if (preg_match('/[a-z]/', $password)) {
            $score += 1;
        } else {
            $feedback[] = "Add lowercase letters for better security";
        }
        
        // Number check
        if (preg_match('/[0-9]/', $password)) {
            $score += 1;
        } else {
            $feedback[] = "Add numbers for better security";
        }
        
        // Special character check
        if (preg_match('/[^A-Za-z0-9]/', $password)) {
            $score += 1;
        } else {
            $feedback[] = "Add special characters (!@#$%^&*) for better security";
        }
        
        // Common password check
        $commonPasswords = [
            'password', '123456', '123456789', 'qwerty', 'abc123', 
            'password123', 'admin', 'letmein', 'welcome', 'monkey'
        ];
        
        if (in_array(strtolower($password), $commonPasswords)) {
            $score = 0;
            $feedback[] = "This is a commonly used password. Please choose something unique.";
        }
        
        // Determine strength
        if ($score >= 6) {
            $strength = 'Very Strong';
            $color = 'success';
        } elseif ($score >= 4) {
            $strength = 'Strong';
            $color = 'info';
        } elseif ($score >= 2) {
            $strength = 'Medium';
            $color = 'warning';
        } else {
            $strength = 'Weak';
            $color = 'danger';
        }
        
        return [
            'score' => $score,
            'strength' => $strength,
            'color' => $color,
            'feedback' => $feedback
        ];
    }
    
    /**
     * Generate a secure password
     */
    public static function generateSecurePassword($length = 16) {
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $numbers = '0123456789';
        $special = '!@#$%^&*()_+-=[]{}|;:,.<>?';
        
        $all = $uppercase . $lowercase . $numbers . $special;
        
        $password = '';
        
        // Ensure at least one character from each category
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $special[random_int(0, strlen($special) - 1)];
        
        // Fill the rest randomly
        for ($i = 4; $i < $length; $i++) {
            $password .= $all[random_int(0, strlen($all) - 1)];
        }
        
        // Shuffle the password
        return str_shuffle($password);
    }
    
    /**
     * Create password hints without revealing the password
     */
    public static function createPasswordHints($password) {
        $hints = [];
        
        if (strlen($password) > 0) {
            $hints[] = "Length: " . strlen($password) . " characters";
        }
        
        if (preg_match('/[A-Z]/', $password)) {
            $count = preg_match_all('/[A-Z]/', $password);
            $hints[] = "Contains $count uppercase letter(s)";
        }
        
        if (preg_match('/[0-9]/', $password)) {
            $count = preg_match_all('/[0-9]/', $password);
            $hints[] = "Contains $count number(s)";
        }
        
        if (preg_match('/[^A-Za-z0-9]/', $password)) {
            $count = preg_match_all('/[^A-Za-z0-9]/', $password);
            $hints[] = "Contains $count special character(s)";
        }
        
        // First and last character hints
        if (strlen($password) >= 2) {
            $first = substr($password, 0, 1);
            $last = substr($password, -1);
            $hints[] = "Starts with: " . (ctype_alpha($first) ? 'letter' : (ctype_digit($first) ? 'number' : 'special char'));
            $hints[] = "Ends with: " . (ctype_alpha($last) ? 'letter' : (ctype_digit($last) ? 'number' : 'special char'));
        }
        
        return $hints;
    }
    
    /**
     * Estimate time to crack password
     */
    public static function estimateTimeTocrack($password) {
        $charset_size = 0;
        
        if (preg_match('/[a-z]/', $password)) $charset_size += 26;
        if (preg_match('/[A-Z]/', $password)) $charset_size += 26;
        if (preg_match('/[0-9]/', $password)) $charset_size += 10;
        if (preg_match('/[^A-Za-z0-9]/', $password)) $charset_size += 32;
        
        $length = strlen($password);
        $combinations = pow($charset_size, $length);
        
        // Assume 1 billion attempts per second (modern hardware)
        $seconds = $combinations / 2 / 1000000000;
        
        if ($seconds < 60) {
            return "Less than 1 minute";
        } elseif ($seconds < 3600) {
            return number_format($seconds / 60, 1) . " minutes";
        } elseif ($seconds < 86400) {
            return number_format($seconds / 3600, 1) . " hours";
        } elseif ($seconds < 31536000) {
            return number_format($seconds / 86400, 1) . " days";
        } elseif ($seconds < 31536000000) {
            return number_format($seconds / 31536000, 1) . " years";
        } else {
            return "More than 1000 years";
        }
    }
}

// If called directly, run interactive password checker
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['PHP_SELF'])) {
    echo "=== Document Password Security Checker ===\n\n";
    
    while (true) {
        echo "Options:\n";
        echo "1. Check password strength\n";
        echo "2. Generate secure password\n";
        echo "3. Get password hints\n";
        echo "4. Estimate crack time\n";
        echo "5. Exit\n\n";
        
        echo "Choose an option (1-5): ";
        $choice = trim(fgets(STDIN));
        
        switch ($choice) {
            case '1':
                echo "Enter password to check: ";
                $password = trim(fgets(STDIN));
                $result = DocumentSecurityUtils::checkPasswordStrength($password);
                
                echo "\nPassword Strength: " . $result['strength'] . " (Score: " . $result['score'] . "/6)\n";
                if (!empty($result['feedback'])) {
                    echo "Suggestions:\n";
                    foreach ($result['feedback'] as $feedback) {
                        echo "- $feedback\n";
                    }
                }
                echo "\n";
                break;
                
            case '2':
                echo "Enter desired length (default 16): ";
                $length = trim(fgets(STDIN));
                $length = $length ? (int)$length : 16;
                
                $password = DocumentSecurityUtils::generateSecurePassword($length);
                echo "Generated password: $password\n";
                
                $strength = DocumentSecurityUtils::checkPasswordStrength($password);
                echo "Strength: " . $strength['strength'] . "\n\n";
                break;
                
            case '3':
                echo "Enter password: ";
                $password = trim(fgets(STDIN));
                $hints = DocumentSecurityUtils::createPasswordHints($password);
                
                echo "\nPassword hints:\n";
                foreach ($hints as $hint) {
                    echo "- $hint\n";
                }
                echo "\n";
                break;
                
            case '4':
                echo "Enter password: ";
                $password = trim(fgets(STDIN));
                $time = DocumentSecurityUtils::estimateTimeTocrack($password);
                
                echo "\nEstimated time to crack: $time\n";
                echo "(Assuming 1 billion attempts per second)\n\n";
                break;
                
            case '5':
                echo "Goodbye!\n";
                exit;
                
            default:
                echo "Invalid option. Please choose 1-5.\n\n";
        }
    }
}
?>