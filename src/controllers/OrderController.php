<?php
/**
 * Tick'n Go - Order Controller (Updated with payment method check)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/PaymentMethod.php';

class OrderController {
    private Order $orderModel;
    private PaymentMethod $paymentMethodModel;

    public function __construct() {
        $this->orderModel = new Order();
        $this->paymentMethodModel = new PaymentMethod();
    }

    /**
     * POST /api/orders/checkout
     */
    public function checkout(): void {
        header('Content-Type: application/json');
        
        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please login to checkout']);
            return;
        }

        $userId = Auth::getUserId();

        // Check if user has payment method
        if (!$this->paymentMethodModel->hasPaymentMethod($userId)) {
            http_response_code(400);
            echo json_encode([
                'error' => 'Please add a payment method before purchasing tickets',
                'code' => 'NO_PAYMENT_METHOD'
            ]);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['ticket_type_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ticket_type_id is required']);
            return;
        }

        $quantity = (int) ($data['quantity'] ?? 1);
        
        if ($quantity < 1 || $quantity > 10) {
            http_response_code(400);
            echo json_encode(['error' => 'Quantity must be between 1 and 10']);
            return;
        }

        try {
            $order = $this->orderModel->create($userId, $data['ticket_type_id'], $quantity);
            
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Order created. Please complete payment within 10 minutes.',
                'data' => $order
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * GET /api/orders/{id}
     */
    public function show(string $id): void {
        header('Content-Type: application/json');
        
        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please login to view orders']);
            return;
        }

        try {
            $order = $this->orderModel->findById($id);
            
            if (!$order) {
                http_response_code(404);
                echo json_encode(['error' => 'Order not found']);
                return;
            }

            if ($order['user_id'] != Auth::getUserId() && !Auth::isAdmin()) {
                http_response_code(403);
                echo json_encode(['error' => 'Access denied']);
                return;
            }

            if ($order['status'] === 'PAID' && $order['qr_code_token']) {
                require_once __DIR__ . '/../config/QRGenerator.php';
                $qrGenerator = new QRGenerator();
                $order['qr_image'] = $qrGenerator->getQRPath($id);
            }

            if ($order['status'] === 'PENDING') {
                $remaining = strtotime($order['expired_at']) - time();
                $order['remaining_seconds'] = max(0, $remaining);
            }
            
            echo json_encode([
                'success' => true,
                'data' => $order
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch order']);
        }
    }

    /**
     * GET /api/orders (user's orders)
     */
    public function myOrders(): void {
        header('Content-Type: application/json');
        
        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please login to view orders']);
            return;
        }

        try {
            $userId = Auth::getUserId();
            $orders = $this->orderModel->getByUserId($userId);
            
            echo json_encode([
                'success' => true,
                'data' => $orders
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch orders']);
        }
    }

    /**
     * POST /api/payment/confirm/{order_id}
     */
    public function confirmPayment(string $orderId): void {
        header('Content-Type: application/json');
        
        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please login']);
            return;
        }

        try {
            $order = $this->orderModel->findById($orderId);
            
            if (!$order) {
                http_response_code(404);
                echo json_encode(['error' => 'Order not found']);
                return;
            }

            if ($order['user_id'] != Auth::getUserId() && !Auth::isAdmin()) {
                http_response_code(403);
                echo json_encode(['error' => 'Access denied']);
                return;
            }

            $updatedOrder = $this->orderModel->confirmPayment($orderId);
            
            echo json_encode([
                'success' => true,
                'message' => 'Payment confirmed! Your ticket QR code has been generated.',
                'data' => $updatedOrder
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * POST /api/orders/{id}/cancel
     */
    public function cancel(string $orderId): void {
        header('Content-Type: application/json');
        
        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please login']);
            return;
        }

        try {
            $order = $this->orderModel->findById($orderId);
            
            if (!$order) {
                http_response_code(404);
                echo json_encode(['error' => 'Order not found']);
                return;
            }

            if ($order['user_id'] != Auth::getUserId() && !Auth::isAdmin()) {
                http_response_code(403);
                echo json_encode(['error' => 'Access denied']);
                return;
            }

            $this->orderModel->cancel($orderId);
            
            echo json_encode([
                'success' => true,
                'message' => 'Order cancelled successfully'
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * GET /api/qr/validate/{token}
     */
    public function validateQR(string $token): void {
        header('Content-Type: application/json');
        
        try {
            $order = $this->orderModel->validateQRToken($token);
            
            if (!$order) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'valid' => false,
                    'message' => 'Invalid or expired QR code'
                ]);
                return;
            }

            require_once __DIR__ . '/../config/Encryption.php';
            $encryption = new Encryption();
            $nik = $encryption->decrypt($order['nik']);
            $maskedNik = substr($nik, 0, 4) . '********' . substr($nik, -4);
            
            echo json_encode([
                'success' => true,
                'valid' => true,
                'data' => [
                    'order_id' => $order['id'],
                    'event_title' => $order['event_title'],
                    'event_date' => $order['event_date'],
                    'venue' => $order['venue'],
                    'ticket_type' => $order['ticket_name'],
                    'quantity' => $order['quantity'],
                    'buyer_name' => $order['user_name'],
                    'buyer_nik' => $maskedNik,
                    'status' => $order['status']
                ]
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Validation failed']);
        }
    }
}
