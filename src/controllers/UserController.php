<?php
/**
 * Tick'n Go - User Controller
 * Handles user-related API endpoints (profile, payment methods)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/PaymentMethod.php';
require_once __DIR__ . '/../models/Order.php';

class UserController {
    private User $userModel;
    private PaymentMethod $paymentMethodModel;
    private Order $orderModel;

    public function __construct() {
        $this->userModel = new User();
        $this->paymentMethodModel = new PaymentMethod();
        $this->orderModel = new Order();
    }

    /**
     * GET /api/user/payment-method
     */
    public function getPaymentMethod(): void {
        header('Content-Type: application/json');
        
        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please login']);
            return;
        }

        try {
            $userId = Auth::getUserId();
            $paymentMethod = $this->paymentMethodModel->getByUserId($userId);
            
            echo json_encode([
                'success' => true,
                'data' => $paymentMethod
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch payment method']);
        }
    }

    /**
     * POST /api/user/payment-method
     */
    public function savePaymentMethod(): void {
        header('Content-Type: application/json');
        
        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please login']);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['card_number', 'cardholder_name', 'expiry_date'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Field '{$field}' is required"]);
                return;
            }
        }

        try {
            $userId = Auth::getUserId();
            $id = $this->paymentMethodModel->create($userId, $data);
            $paymentMethod = $this->paymentMethodModel->getByUserId($userId);
            
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Payment method saved successfully',
                'data' => $paymentMethod
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * DELETE /api/user/payment-method/{id}
     */
    public function deletePaymentMethod(int $id): void {
        header('Content-Type: application/json');
        
        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please login']);
            return;
        }

        try {
            $userId = Auth::getUserId();
            $deleted = $this->paymentMethodModel->delete($id, $userId);
            
            if (!$deleted) {
                http_response_code(404);
                echo json_encode(['error' => 'Payment method not found']);
                return;
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Payment method deleted successfully'
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete payment method']);
        }
    }

    /**
     * GET /api/user/stats
     */
    public function getStats(): void {
        header('Content-Type: application/json');
        
        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please login']);
            return;
        }

        try {
            $userId = Auth::getUserId();
            $stats = $this->orderModel->getUserStatistics($userId);
            
            echo json_encode([
                'success' => true,
                'data' => $stats
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch statistics']);
        }
    }
}