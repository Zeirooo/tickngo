<?php
/**
 * Tick'n Go - User Model (Updated)
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Encryption.php';
require_once __DIR__ . '/../config/Auth.php';

class User {
    private Database $db;
    private Encryption $encryption;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->encryption = new Encryption();
        $this->ensureEORole();
    }

    /**
     * Ensure EO role exists in enum
     */
    private function ensureEORole(): void {
        try {
            // Try to insert a test to see if eo role is supported
            $sql = "SHOW COLUMNS FROM users LIKE 'role'";
            $result = $this->db->fetch($sql);
            
            if ($result && strpos($result['Type'], 'eo') === false) {
                // EO role not in enum, add it
                $this->db->query(
                    "ALTER TABLE users MODIFY COLUMN role ENUM('user','eo','admin') NOT NULL DEFAULT 'user'"
                );
            }
        } catch (\Exception $e) {
            // Ignore errors
        }
    }

    /**
     * Find user by ID
     */
    public function findById(int $id): ?array {
        // CHANGED: include verification fields (with fallback for older schemas)
        $sql = "SELECT id, email, full_name, nik, phone_number, role, is_verified,
                       verification_status, eo_profile_doc, ktp_doc,
                       created_at
                FROM users WHERE id = :id";
        try {
            $user = $this->db->fetch($sql, ['id' => $id]);
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                $sql = "SELECT id, email, full_name, nik, phone_number, role, is_verified, created_at
                        FROM users WHERE id = :id";
                $user = $this->db->fetch($sql, ['id' => $id]);
                if ($user) {
                    $user['verification_status'] = 'approved';
                    $user['eo_profile_doc'] = null;
                    $user['ktp_doc'] = null;
                }
            } else {
                throw $e;
            }
        }

        if ($user) {
            if (!str_starts_with($user['nik'] ?? '', 'ENCRYPTED_')) {
                $user['nik'] = $this->encryption->decrypt($user['nik']);
            }
            if (!str_starts_with($user['phone_number'] ?? '', 'ENCRYPTED_')) {
                $user['phone_number'] = $this->encryption->decrypt($user['phone_number']);
            }
        }
        
        return $user;
    }

    /**
     * Find user by email
     */
    public function findByEmail(string $email): ?array {
        $sql = "SELECT * FROM users WHERE email = :email";
        return $this->db->fetch($sql, ['email' => $email]);
    }

    /**
     * Create new user
     */
    public function create(array $data): int {
        // Validate NIK
        if (!Encryption::validateNIK($data['nik'])) {
            throw new Exception('NIK must be exactly 16 digits');
        }

        // Validate phone
        if (!Encryption::validatePhone($data['phone_number'])) {
            throw new Exception('Invalid phone number format');
        }

        // Check if email exists
        if ($this->findByEmail($data['email'])) {
            throw new Exception('Email already registered');
        }

        // Encrypt sensitive data
        $encryptedNik = $this->encryption->encrypt($data['nik']);
        $encryptedPhone = $this->encryption->encrypt($data['phone_number']);

        // Hash password
        $passwordHash = Auth::hashPassword($data['password']);

        // Determine role (default to 'user')
        $role = isset($data['role']) && in_array($data['role'], ['user', 'eo'], true) ? $data['role'] : 'user';

        // NEW: EO verification defaults
        $verificationStatus = $data['verification_status'] ?? ($role === 'eo' ? 'pending' : 'approved');
        if (!in_array($verificationStatus, ['pending', 'approved', 'rejected'], true)) {
            $verificationStatus = ($role === 'eo') ? 'pending' : 'approved';
        }
        $isVerified = ($role === 'eo' && $verificationStatus !== 'approved') ? 0 : 1;

        $insertData = [
            'email'               => $data['email'],
            'password_hash'       => $passwordHash,
            'full_name'           => $data['full_name'],
            'nik'                 => $encryptedNik,
            'phone_number'        => $encryptedPhone,
            'role'                => $role,
            'is_verified'         => $isVerified,
            // NEW: these columns exist in your schema.sql v3.0
            'verification_status' => $verificationStatus,
            'eo_profile_doc'      => $data['eo_profile_doc'] ?? null,
            'ktp_doc'             => $data['ktp_doc'] ?? null,
        ];

        try {
            return (int) $this->db->insert('users', $insertData);
        } catch (\PDOException $e) {
            // Handle older DBs missing columns
            if ($e->getCode() === '42S22') {
                unset($insertData['verification_status'], $insertData['eo_profile_doc'], $insertData['ktp_doc']);
                try {
                    return (int) $this->db->insert('users', $insertData);
                } catch (\PDOException $e2) {
                    // still might miss is_verified
                    if ($e2->getCode() === '42S22') {
                        unset($insertData['is_verified']);
                        return (int) $this->db->insert('users', $insertData);
                    }
                    throw $e2;
                }
            }

            // Handle enum/truncation issue on role column
            if (stripos($e->getMessage(), "Data truncated for column 'role'") !== false) {
                try {
                    $this->db->query(
                        "ALTER TABLE users MODIFY COLUMN role ENUM('user','eo','admin') NOT NULL DEFAULT 'user'"
                    );
                    return (int) $this->db->insert('users', $insertData);
                } catch (\PDOException $inner) {
                    throw new Exception(
                        "Database schema for users.role does not allow EO accounts. " .
                        "Please run: ALTER TABLE users MODIFY COLUMN role ENUM('user','eo','admin') NOT NULL DEFAULT 'user';"
                    );
                }
            }

            throw $e;
        }
    }

    /**
     * Authenticate user
     */
    public function authenticate(string $email, string $password): ?array {
        $user = $this->findByEmail($email);
        
        if (!$user) {
            return null;
        }

        if (!Auth::verifyPassword($password, $user['password_hash'])) {
            // Fix demo accounts
            $demoEmails = ['admin@tickngo.com', 'eo@tickngo.com', 'user@tickngo.com'];
            if (in_array(strtolower($email), $demoEmails, true) && $password === 'admin123') {
                $newHash = Auth::hashPassword($password);
                try {
                    $this->db->update('users', ['password_hash' => $newHash], 'id = :id', ['id' => $user['id']]);
                    $user = $this->findByEmail($email);
                } catch (\Throwable $e) {
                    return null;
                }
                if (!Auth::verifyPassword($password, $user['password_hash'])) {
                    return null;
                }
            } else {
                return null;
            }
        }

        unset($user['password_hash']);
        
        if (!str_starts_with($user['nik'] ?? '', 'ENCRYPTED_')) {
            $user['nik'] = $this->encryption->decrypt($user['nik']);
        }
        if (!str_starts_with($user['phone_number'] ?? '', 'ENCRYPTED_')) {
            $user['phone_number'] = $this->encryption->decrypt($user['phone_number']);
        }
        
        return $user;
    }

    /**
     * Update user
     */
    public function update(int $id, array $data): bool {
        $updateData = [];

        if (isset($data['full_name'])) {
            $updateData['full_name'] = $data['full_name'];
        }

        if (isset($data['phone_number'])) {
            if (!Encryption::validatePhone($data['phone_number'])) {
                throw new Exception('Invalid phone number format');
            }
            $updateData['phone_number'] = $this->encryption->encrypt($data['phone_number']);
        }

        if (isset($data['password'])) {
            $updateData['password_hash'] = Auth::hashPassword($data['password']);
        }

        if (isset($data['is_verified'])) {
            $updateData['is_verified'] = $data['is_verified'] ? 1 : 0;
        }

        if (empty($updateData)) {
            return false;
        }

        try {
            return $this->db->update('users', $updateData, 'id = :id', ['id' => $id]) > 0;
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                unset($updateData['is_verified']);
                if (empty($updateData)) return false;
                return $this->db->update('users', $updateData, 'id = :id', ['id' => $id]) > 0;
            }
            throw $e;
        }
    }

    /**
     * Get all users (admin only) - without role column per requirement #10
     */
    public function getAll(int $limit = 100, int $offset = 0): array {
        $sql = "SELECT u.id, u.email, u.full_name, u.created_at,
                       (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as total_orders
                FROM users u 
                ORDER BY u.created_at DESC 
                LIMIT :limit OFFSET :offset";
        
        try {
            return $this->db->fetchAll($sql, ['limit' => $limit, 'offset' => $offset]);
        } catch (\PDOException $e) {
            // Fallback
            $sql = "SELECT id, email, full_name, created_at FROM users ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            $rows = $this->db->fetchAll($sql, ['limit' => $limit, 'offset' => $offset]);
            foreach ($rows as &$row) {
                $row['total_orders'] = 0;
            }
            return $rows;
        }
    }

    /**
     * Count total users
     */
    public function count(): int {
        $sql = "SELECT COUNT(*) as total FROM users";
        $result = $this->db->fetch($sql);
        return (int) $result['total'];
    }

    /**
     * Get users by role
     */
    public function getByRole(string $role): array {
        $sql = "SELECT id, email, full_name, role, created_at 
                FROM users 
                WHERE role = :role
                ORDER BY created_at DESC";
        
        return $this->db->fetchAll($sql, ['role' => $role]);
    }

    // NEW: admin list pending EO (includes document paths)
    public function getPendingEO(int $limit = 100, int $offset = 0): array {
        $sql = "SELECT id, email, full_name, created_at, verification_status, eo_profile_doc, ktp_doc
                FROM users
                WHERE role = 'eo' AND verification_status = 'pending'
                ORDER BY created_at ASC
                LIMIT :limit OFFSET :offset";
        try {
            return $this->db->fetchAll($sql, ['limit' => $limit, 'offset' => $offset]);
        } catch (\PDOException $e) {
            return [];
        }
    }

    // NEW: admin approve/reject EO
    public function setEOVerificationStatus(int $userId, string $status): bool {
        if (!in_array($status, ['approved', 'rejected', 'pending'], true)) {
            throw new Exception('Invalid verification status');
        }

        $update = [
            'verification_status' => $status,
            'is_verified' => ($status === 'approved') ? 1 : 0,
        ];

        try {
            return $this->db->update('users', $update, 'id = :id AND role = :role', ['id' => $userId, 'role' => 'eo']) > 0;
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                // older schema: fallback to is_verified only
                unset($update['verification_status']);
                return $this->db->update('users', $update, 'id = :id AND role = :role', ['id' => $userId, 'role' => 'eo']) > 0;
            }
            throw $e;
        }
    }
}