<?php
/**
 * Tick'n Go - Payment Method Model
 */

require_once __DIR__ . '/../config/Database.php';

class PaymentMethod {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create payment methods table if not exists
     */
    private function ensureTableExists(): void {
        $sql = "CREATE TABLE IF NOT EXISTS payment_methods (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            card_type VARCHAR(50) DEFAULT 'VISA',
            card_number_masked VARCHAR(20) NOT NULL,
            cardholder_name VARCHAR(255) NOT NULL,
            expiry_date VARCHAR(10) NOT NULL,
            is_default BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id)
        ) ENGINE=InnoDB";
        
        try {
            $this->db->query($sql);
        } catch (Exception $e) {
            // Table might already exist, ignore
        }
    }

    /**
     * Get payment method by user ID
     */
    public function getByUserId(int $userId): ?array {
        $this->ensureTableExists();
        
        $sql = "SELECT * FROM payment_methods WHERE user_id = :user_id AND is_default = 1 ORDER BY created_at DESC LIMIT 1";
        return $this->db->fetch($sql, ['user_id' => $userId]);
    }

    /**
     * Get all payment methods for a user
     */
    public function getAllByUserId(int $userId): array {
        $this->ensureTableExists();
        
        $sql = "SELECT * FROM payment_methods WHERE user_id = :user_id ORDER BY is_default DESC, created_at DESC";
        return $this->db->fetchAll($sql, ['user_id' => $userId]);
    }

    /**
     * Create new payment method
     */
    public function create(int $userId, array $data): int {
        $this->ensureTableExists();
        
        // Validate card number (16 digits)
        $cardNumber = preg_replace('/\D/', '', $data['card_number']);
        if (strlen($cardNumber) < 13 || strlen($cardNumber) > 19) {
            throw new Exception('Invalid card number');
        }

        // Validate expiry date (MM/YY format)
        if (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $data['expiry_date'])) {
            throw new Exception('Invalid expiry date format (use MM/YY)');
        }

        // Mask card number (show only last 4 digits)
        $maskedNumber = '****' . substr($cardNumber, -4);

        // Remove any existing default
        $this->db->query(
            "UPDATE payment_methods SET is_default = 0 WHERE user_id = :user_id",
            ['user_id' => $userId]
        );

        $insertData = [
            'user_id' => $userId,
            'card_type' => $data['card_type'] ?? 'VISA',
            'card_number_masked' => $maskedNumber,
            'cardholder_name' => trim($data['cardholder_name']),
            'expiry_date' => $data['expiry_date'],
            'is_default' => 1
        ];

        return (int) $this->db->insert('payment_methods', $insertData);
    }

    /**
     * Delete payment method
     */
    public function delete(int $id, int $userId): bool {
        $this->ensureTableExists();
        
        return $this->db->delete('payment_methods', 'id = :id AND user_id = :user_id', [
            'id' => $id,
            'user_id' => $userId
        ]) > 0;
    }

    /**
     * Check if user has payment method
     */
    public function hasPaymentMethod(int $userId): bool {
        $method = $this->getByUserId($userId);
        return $method !== null;
    }
}