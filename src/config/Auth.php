<?php
/**
 * Tick'n Go - Authentication Helper
 * Session-based authentication
 */

class Auth {
    private static bool $sessionStarted = false;

    /**
     * Start session if not already started
     */
    public static function startSession(): void {
        if (!self::$sessionStarted && session_status() === PHP_SESSION_NONE) {
            session_start();
            self::$sessionStarted = true;
        }
    }

    /**
     * Login user - store in session
     */
    public static function login(array $user): void {
        self::startSession();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];

        // NEW
        if (isset($user['verification_status'])) {
            $_SESSION['verification_status'] = $user['verification_status'];
        }

        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
    }

    /**
     * Logout user - destroy session
     */
    public static function logout(): void {
        self::startSession();
        $_SESSION = [];
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        session_destroy();
        self::$sessionStarted = false;
    }

    /**
     * Check if user is logged in
     */
    public static function isLoggedIn(): bool {
        self::startSession();
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /**
     * Get current user ID
     */
    public static function getUserId(): ?int {
        self::startSession();
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Get current user data
     */
    public static function getUser(): ?array {
        self::startSession();
        if (!self::isLoggedIn()) {
            return null;
        }
        return [
            'id' => $_SESSION['user_id'],
            'email' => $_SESSION['user_email'],
            'full_name' => $_SESSION['user_name'],
            'role' => $_SESSION['user_role'],
            // NEW
            'verification_status' => $_SESSION['verification_status'] ?? null,
        ];
    }

    /**
     * Check if current user is admin
     */
    public static function isAdmin(): bool {
        self::startSession();
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    }

    /**
     * Check if current user is EO (Event Organizer)
     */
    public static function isEO(): bool {
        self::startSession();
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'eo';
    }

    /**
     * Require authentication - redirect or return error
     */
    public static function requireAuth(): void {
        if (!self::isLoggedIn()) {
            if (self::isApiRequest()) {
                http_response_code(401);
                echo json_encode(['error' => 'Unauthorized. Please login.']);
                exit;
            }
            header('Location: /login');
            exit;
        }
    }

    /**
     * Require admin role
     */
    public static function requireAdmin(): void {
        self::requireAuth();
        if (!self::isAdmin()) {
            if (self::isApiRequest()) {
                http_response_code(403);
                echo json_encode(['error' => 'Forbidden. Admin access required.']);
                exit;
            }
            header('Location: /');
            exit;
        }
    }

    /**
     * Hash password using bcrypt
     */
    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    /**
     * Verify password against hash
     */
    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    /**
     * Check if request is an API request
     */
    private static function isApiRequest(): bool {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        return strpos($uri, '/api/') !== false;
    }
}
