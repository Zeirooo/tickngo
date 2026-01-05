<?php
/**
 * Tick'n Go - Auth Controller
 * Handles authentication API endpoints
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private User $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    /**
     * POST /api/auth/register
     */
    public function register(): void {
        header('Content-Type: application/json');
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        // For EO registration with file uploads, check if this is multipart form data
        $isMultipart = !empty($_FILES);
        
        if ($isMultipart) {
            $data = $_POST;
        }
        
        // Validate required fields
        $required = ['email', 'password', 'full_name', 'nik', 'phone_number'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Field '{$field}' is required"]);
                return;
            }
        }

        // Validate email format
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid email format']);
            return;
        }

        // Validate password length
        if (strlen($data['password']) < 6) {
            http_response_code(400);
            echo json_encode(['error' => 'Password must be at least 6 characters']);
            return;
        }

        // Handle EO registration with document uploads
        if (isset($data['role']) && $data['role'] === 'eo') {
            require_once __DIR__ . '/../config/FileUpload.php';
            
            // Validate required documents for EO
            if (empty($_FILES['eo_profile_doc']) || empty($_FILES['ktp_doc'])) {
                http_response_code(400);
                echo json_encode(['error' => 'EO Profile Document and KTP are required for Event Organizer registration']);
                return;
            }

            try {
                // Upload EO profile document
                $eoProfilePath = FileUpload::upload($_FILES['eo_profile_doc'], 'eo_documents');
                if (!$eoProfilePath) {
                    throw new Exception('Failed to upload EO profile document');
                }

                // Upload KTP document
                $ktpPath = FileUpload::upload($_FILES['ktp_doc'], 'eo_documents');
                if (!$ktpPath) {
                    // Rollback: delete previously uploaded file
                    FileUpload::delete($eoProfilePath);
                    throw new Exception('Failed to upload KTP document');
                }

                // Add file paths to data
                $data['eo_profile_doc'] = $eoProfilePath;
                $data['ktp_doc'] = $ktpPath;
                $data['verification_status'] = 'pending'; // EO accounts need approval
                
            } catch (Exception $e) {
                http_response_code(400);
                echo json_encode(['error' => $e->getMessage()]);
                return;
            }
        }
        try {
            $userId = $this->userModel->create($data);
            
            // CHANGED: fetch full user including verification_status
            $user = $this->userModel->findById($userId);

            // Only auto-login if not a pending EO
            if ($user['role'] !== 'eo' || (($user['verification_status'] ?? 'approved') === 'approved')) {
                Auth::login($user);
            }
            
            http_response_code(201);
            
            if ($user['role'] === 'eo' && (($user['verification_status'] ?? 'pending') === 'pending')) {
                echo json_encode([
                    'success' => true,
                    'message' => 'EO registration submitted. Please wait for admin approval before logging in.',
                    'pending_verification' => true,
                    'user' => [
                        'id' => $user['id'],
                        'email' => $user['email'],
                        'full_name' => $user['full_name'],
                        'role' => $user['role'],
                        'verification_status' => 'pending'
                    ]
                ]);
                return;
            }

            // ...existing non-pending response...
            echo json_encode([
                'success' => true,
                'message' => 'Registration successful',
                'user' => [
                    'id' => $user['id'],
                    'email' => $user['email'],
                    'full_name' => $user['full_name'],
                    'role' => $user['role']
                ]
            ]);
        } catch (Exception $e) {
            // ...existing code...
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * POST /api/auth/login
     */
    public function login(): void {
        header('Content-Type: application/json');
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['email']) || empty($data['password'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Email and password are required']);
            return;
        }

        $user = $this->userModel->authenticate($data['email'], $data['password']);
        
        if (!$user) {
            // ...existing code...
            http_response_code(401);
            echo json_encode(['error' => 'Invalid email or password']);
            return;
        }

        // NEW: block EO login if still pending approval
        if (($user['role'] ?? '') === 'eo' && (($user['verification_status'] ?? 'approved') === 'pending')) {
            http_response_code(403);
            echo json_encode(['error' => 'Your EO account is pending admin approval. Please wait.']);
            return;
        }

        Auth::login($user);
        
        // ...existing code...
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $user['id'],
                'email' => $user['email'],
                'full_name' => $user['full_name'],
                'role' => $user['role']
            ]
        ]);
    }

    /**
     * POST /api/auth/logout
     */
    public function logout(): void {
        header('Content-Type: application/json');
        
        Auth::logout();
        
        echo json_encode([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    }

    /**
     * GET /api/auth/me
     */
    public function me(): void {
        header('Content-Type: application/json');
        
        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Not authenticated']);
            return;
        }

        $userId = Auth::getUserId();
        $user = $this->userModel->findById($userId);
        
        if (!$user) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            return;
        }

        // Mask sensitive data
        $nik = $user['nik'] ?? '';
        $phone = $user['phone_number'] ?? '';
        
        $maskedNik = strlen($nik) > 8 ? substr($nik, 0, 4) . '********' . substr($nik, -4) : $nik;
        $maskedPhone = strlen($phone) > 8 ? substr($phone, 0, 4) . '****' . substr($phone, -4) : $phone;

        echo json_encode([
            'success' => true,
            'user' => [
                'id' => $user['id'],
                'email' => $user['email'],
                'full_name' => $user['full_name'],
                'nik' => $maskedNik,
                'phone_number' => $maskedPhone,
                'role' => $user['role'],
                'is_verified' => (int)($user['is_verified'] ?? 1)
            ]
        ]);
    }

    /**
     * POST /api/auth/reset-demo
     * Reset demo account password to 'admin123'
     */
    public function resetDemo(): void {
        header('Content-Type: application/json');

        $data = json_decode(file_get_contents('php://input'), true);
        $email = strtolower(trim($data['email'] ?? ''));

        if (!$email) {
            http_response_code(400);
            echo json_encode(['error' => 'Email is required']);
            return;
        }

        $demoEmails = [
            'admin@tickngo.com',
            'eo@tickngo.com',
            'user@tickngo.com',
        ];

        if (!in_array($email, $demoEmails, true)) {
            http_response_code(400);
            echo json_encode(['error' => 'Only demo accounts can be reset']);
            return;
        }

        try {
            $user = $this->userModel->findByEmail($email);
            if (!$user) {
                http_response_code(404);
                echo json_encode(['error' => 'User not found']);
                return;
            }

            $newHash = Auth::hashPassword('admin123');
            $updated = $this->userModel->update((int)$user['id'], ['password' => 'admin123']);

            if (!$updated) {
                // Fallback: direct hash update if update() rejects no-op formats
                $this->userModel->update((int)$user['id'], ['password' => 'admin123']);
            }

            echo json_encode([
                'success' => true,
                'message' => 'Password reset to admin123. Try logging in again.'
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to reset password']);
        }
    }
}