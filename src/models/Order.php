<?php
/**
 * Tick'n Go - Order Model (Updated)
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/QRGenerator.php';
require_once __DIR__ . '/../config/ExpiryChecker.php';
require_once __DIR__ . '/TicketType.php';

// Fallback for setups where the constant is not defined in config
if (!defined('ORDER_EXPIRY_MINUTES')) {
    define('ORDER_EXPIRY_MINUTES', 10);
}

// Fallback for setups where the constant is not defined in config
if (!defined('APP_URL')) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $basePath = '';

    if (!empty($_SERVER['SCRIPT_NAME'])) {
        $basePath = rtrim(str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']), '/');
    }

    define('APP_URL', $scheme . '://' . $host . $basePath);
}

class Order {
    private Database $db;
    private QRGenerator $qrGenerator;
    private TicketType $ticketType;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->qrGenerator = new QRGenerator();
        $this->ticketType = new TicketType();
    }

    /**
     * Generate UUID v4
     */
    private function generateUUID(): string {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * Create new order (checkout)
     */
    public function create(int $userId, int $ticketTypeId, int $quantity): array {
        // First, process any expired orders to free up stock
        $expiryChecker = new ExpiryChecker();
        $expiryChecker->processExpiredOrders();

        // Get ticket type info
        $ticket = $this->ticketType->findById($ticketTypeId);
        if (!$ticket) {
            throw new Exception('Ticket type not found');
        }

        // Validate stock availability before locking
        $availableStock = (int) $ticket['available_stock'];
        if ($availableStock < $quantity) {
            throw new Exception("Only {$availableStock} tickets available. Please reduce quantity.");
        }

        // Lock stock
        if (!$this->ticketType->lockStock($ticketTypeId, $quantity)) {
            throw new Exception('Unable to reserve tickets. Please try again.');
        }

        // Calculate total
        // CHANGED: use base_price if present; compute fee+tax per ticket and total for the order
        $unitBasePrice = (isset($ticket['base_price']) && (float)$ticket['base_price'] > 0)
            ? (float)$ticket['base_price']
            : (float)$ticket['price'];

        $baseSubtotal = round($unitBasePrice * $quantity, 2);

        // Fee 6% per ticket
        $platformFee = round(($unitBasePrice * 0.06) * $quantity, 2);

        // Tax 11% per ticket (apply on base + fee, per your T&C)
        $taxAmount = round((($unitBasePrice + ($unitBasePrice * 0.06)) * 0.11) * $quantity, 2);

        $totalAmount = round($baseSubtotal + $platformFee + $taxAmount, 2);

        // NEW: base_price per ticket (DB may require this column)
        $basePrice = (float) $unitBasePrice;

        // Generate order ID
        $orderId = $this->generateUUID();

        // Calculate expiry time (10 minutes from now)
        $createdAt = date('Y-m-d H:i:s');
        $expiredAt = date('Y-m-d H:i:s', strtotime('+' . ORDER_EXPIRY_MINUTES . ' minutes'));

        // Generate payment URL
        $paymentUrl = APP_URL . '/payment?order_id=' . $orderId;

        // Insert order
        try {
            // CHANGED: include base_price + platform_fee + tax_amount
            $sql = "INSERT INTO orders (id, user_id, ticket_type_id, quantity, base_price, platform_fee, tax_amount, total_amount, status, payment_url, created_at, expired_at)
                    VALUES (:id, :user_id, :ticket_type_id, :quantity, :base_price, :platform_fee, :tax_amount, :total_amount, 'PENDING', :payment_url, :created_at, :expired_at)";

            $this->db->query($sql, [
                'id' => $orderId,
                'user_id' => $userId,
                'ticket_type_id' => $ticketTypeId,
                'quantity' => $quantity,
                'base_price' => $basePrice,
                'platform_fee' => $platformFee,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'payment_url' => $paymentUrl,
                'created_at' => $createdAt,
                'expired_at' => $expiredAt
            ]);
        } catch (\PDOException $e) {
            // Fallbacks for older schemas
            if ($e->getCode() === '42S22') {
                try {
                    // Missing platform_fee/tax_amount but has base_price
                    $sql = "INSERT INTO orders (id, user_id, ticket_type_id, quantity, base_price, total_amount, status, payment_url, created_at, expired_at)
                            VALUES (:id, :user_id, :ticket_type_id, :quantity, :base_price, :total_amount, 'PENDING', :payment_url, :created_at, :expired_at)";
                    $this->db->query($sql, [
                        'id' => $orderId,
                        'user_id' => $userId,
                        'ticket_type_id' => $ticketTypeId,
                        'quantity' => $quantity,
                        'base_price' => $basePrice,
                        'total_amount' => $totalAmount,
                        'payment_url' => $paymentUrl,
                        'created_at' => $createdAt,
                        'expired_at' => $expiredAt
                    ]);
                } catch (\PDOException $e2) {
                    if ($e2->getCode() === '42S22') {
                        // Missing base_price too
                        $sql = "INSERT INTO orders (id, user_id, ticket_type_id, quantity, total_amount, status, payment_url, created_at, expired_at)
                                VALUES (:id, :user_id, :ticket_type_id, :quantity, :total_amount, 'PENDING', :payment_url, :created_at, :expired_at)";
                        $this->db->query($sql, [
                            'id' => $orderId,
                            'user_id' => $userId,
                            'ticket_type_id' => $ticketTypeId,
                            'quantity' => $quantity,
                            'total_amount' => $totalAmount,
                            'payment_url' => $paymentUrl,
                            'created_at' => $createdAt,
                            'expired_at' => $expiredAt
                        ]);
                    } else {
                        throw $e2;
                    }
                }
            } else {
                throw $e;
            }
        }

        return $this->findById($orderId);
    }

    /**
     * Find order by ID
     */
    public function findById(string $id): ?array {
        $sql = "SELECT o.*, 
                       tt.name as ticket_name, tt.price as ticket_price,
                       e.id as event_id, e.title as event_title, e.event_date, e.venue, e.banner_image, e.region,
                       u.full_name as user_name, u.email as user_email,
                       eo.full_name as creator_name, eo.email as creator_email
                FROM orders o
                JOIN ticket_types tt ON o.ticket_type_id = tt.id
                JOIN events e ON tt.event_id = e.id
                JOIN users u ON o.user_id = u.id
                LEFT JOIN users eo ON e.creator_id = eo.id
                WHERE o.id = :id";

        try {
            return $this->db->fetch($sql, ['id' => $id]);
        } catch (\PDOException $e) {
            // Fallback without region/creator fields
            $sql = "SELECT o.*, 
                           tt.name as ticket_name, tt.price as ticket_price,
                           e.id as event_id, e.title as event_title, e.event_date, e.venue, e.banner_image,
                           u.full_name as user_name, u.email as user_email
                    FROM orders o
                    JOIN ticket_types tt ON o.ticket_type_id = tt.id
                    JOIN events e ON tt.event_id = e.id
                    JOIN users u ON o.user_id = u.id
                    WHERE o.id = :id";
            return $this->db->fetch($sql, ['id' => $id]);
        }
    }

    /**
     * Get orders by user ID
     */
    public function getByUserId(int $userId): array {
        // Process expired orders first
        $expiryChecker = new ExpiryChecker();
        $expiryChecker->processExpiredOrders();

        $sql = "SELECT o.*, 
                       tt.name as ticket_name, tt.price as ticket_price,
                       e.id as event_id, e.title as event_title, e.event_date, e.venue, e.banner_image,
                       eo.full_name as creator_name
                FROM orders o
                JOIN ticket_types tt ON o.ticket_type_id = tt.id
                JOIN events e ON tt.event_id = e.id
                LEFT JOIN users eo ON e.creator_id = eo.id
                WHERE o.user_id = :user_id
                ORDER BY o.created_at DESC";
        
        return $this->db->fetchAll($sql, ['user_id' => $userId]);
    }

    /**
     * Get user order statistics
     */
    public function getUserStatistics(int $userId): array {
        // Process expired orders first
        $expiryChecker = new ExpiryChecker();
        $expiryChecker->processExpiredOrders();

        $sql = "SELECT 
                    COUNT(*) as total_orders,
                    SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) as pending_count,
                    SUM(CASE WHEN status = 'PAID' THEN 1 ELSE 0 END) as paid_count,
                    SUM(CASE WHEN status = 'EXPIRED' THEN 1 ELSE 0 END) as expired_count,
                    SUM(CASE WHEN status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled_count
                FROM orders WHERE user_id = :user_id";
        
        $result = $this->db->fetch($sql, ['user_id' => $userId]);
        
        return $result ?: [
            'total_orders' => 0,
            'pending_count' => 0,
            'paid_count' => 0,
            'expired_count' => 0,
            'cancelled_count' => 0
        ];
    }

    /**
     * Get orders by event creator ID (for EO dashboard)
     */
    public function getByCreatorId(int $creatorId): array {
        $sql = "SELECT o.*, 
                       tt.name as ticket_name, tt.price as ticket_price,
                       e.title as event_title, e.event_date, e.venue, e.banner_image,
                       u.full_name as user_name, u.email as user_email
                FROM orders o
                JOIN ticket_types tt ON o.ticket_type_id = tt.id
                JOIN events e ON tt.event_id = e.id
                JOIN users u ON o.user_id = u.id
                WHERE e.creator_id = :creator_id
                ORDER BY o.created_at DESC";
        
        try {
            return $this->db->fetchAll($sql, ['creator_id' => $creatorId]);
        } catch (\PDOException $e) {
            return [];
        }
    }

    /**
     * Confirm payment (simulated)
     */
    public function confirmPayment(string $orderId): array {
        // Process expired orders first
        $expiryChecker = new ExpiryChecker();
        $expiryChecker->processExpiredOrders();

        $order = $this->findById($orderId);
        
        if (!$order) {
            throw new Exception('Order not found');
        }

        if ($order['status'] !== 'PENDING') {
            throw new Exception('Order is not in PENDING status. Current status: ' . $order['status']);
        }

        // Check if expired
        if (strtotime($order['expired_at']) < time()) {
            $this->db->update('orders', ['status' => 'EXPIRED'], 'id = :id', ['id' => $orderId]);
            $this->ticketType->releaseStock($order['ticket_type_id'], $order['quantity']);
            throw new Exception('Order has expired');
        }

        $this->db->beginTransaction();
        
        try {
            // Generate QR token
            $qrToken = $this->qrGenerator->generateToken();
            
            // Update order status
            $this->db->update('orders', [
                'status' => 'PAID',
                'qr_code_token' => $qrToken
            ], 'id = :id', ['id' => $orderId]);

            // Confirm stock sale (reduce locked stock)
            $this->ticketType->confirmSale($order['ticket_type_id'], $order['quantity']);

            // Generate QR code image
            $qrPath = $this->qrGenerator->generateQRImage($qrToken, $orderId);

            $this->db->commit();

            $updatedOrder = $this->findById($orderId);
            $updatedOrder['qr_image'] = $qrPath;
            
            return $updatedOrder;
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Cancel order
     */
    public function cancel(string $orderId): bool {
        $order = $this->findById($orderId);
        
        if (!$order) {
            throw new Exception('Order not found');
        }

        if ($order['status'] !== 'PENDING') {
            throw new Exception('Only PENDING orders can be cancelled');
        }

        $this->db->beginTransaction();
        
        try {
            $this->db->update('orders', ['status' => 'CANCELLED'], 'id = :id', ['id' => $orderId]);
            $this->ticketType->releaseStock($order['ticket_type_id'], $order['quantity']);
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Validate QR code token
     */
    public function validateQRToken(string $token): ?array {
        $sql = "SELECT o.*, 
                       tt.name as ticket_name,
                       e.title as event_title, e.event_date, e.venue,
                       u.full_name as user_name, u.nik
                FROM orders o
                JOIN ticket_types tt ON o.ticket_type_id = tt.id
                JOIN events e ON tt.event_id = e.id
                JOIN users u ON o.user_id = u.id
                WHERE o.qr_code_token = :token AND o.status = 'PAID'";
        
        return $this->db->fetch($sql, ['token' => $token]);
    }

    /**
     * Get all orders (admin)
     */
    public function getAll(int $limit = 100, int $offset = 0, ?string $status = null): array {
        $sql = "SELECT o.*, 
                       tt.name as ticket_name,
                       e.title as event_title, e.region,
                       u.full_name as user_name, u.email as user_email
                FROM orders o
                JOIN ticket_types tt ON o.ticket_type_id = tt.id
                JOIN events e ON tt.event_id = e.id
                JOIN users u ON o.user_id = u.id";
        
        $params = [];
        
        if ($status) {
            $sql .= " WHERE o.status = :status";
            $params['status'] = $status;
        }
        
        $sql .= " ORDER BY o.created_at DESC LIMIT :limit OFFSET :offset";
        $params['limit'] = $limit;
        $params['offset'] = $offset;
        
        try {
            return $this->db->fetchAll($sql, $params);
        } catch (\PDOException $e) {
            // Fallback without region
            $sql = str_replace('e.region,', '', $sql);
            return $this->db->fetchAll($sql, $params);
        }
    }

    /**
     * Count orders
     */
    public function count(?string $status = null): int {
        $sql = "SELECT COUNT(*) as total FROM orders";
        $params = [];
        
        if ($status) {
            $sql .= " WHERE status = :status";
            $params['status'] = $status;
        }
        
        $result = $this->db->fetch($sql, $params);
        return (int) $result['total'];
    }

    /**
     * Get order statistics
     */
    public function getStatistics(): array {
        $sql = "SELECT 
                    COUNT(*) as total_orders,
                    COALESCE(SUM(CASE WHEN status = 'PAID' THEN total_amount ELSE 0 END), 0) as total_revenue,
                    COALESCE(SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END), 0) as pending_count,
                    COALESCE(SUM(CASE WHEN status = 'PAID' THEN 1 ELSE 0 END), 0) as paid_count,
                    COALESCE(SUM(CASE WHEN status = 'EXPIRED' THEN 1 ELSE 0 END), 0) as expired_count,
                    COALESCE(SUM(CASE WHEN status = 'CANCELLED' THEN 1 ELSE 0 END), 0) as cancelled_count
                FROM orders";
        
        return $this->db->fetch($sql) ?: [
            'total_orders' => 0,
            'total_revenue' => 0,
            'pending_count' => 0,
            'paid_count' => 0,
            'expired_count' => 0,
            'cancelled_count' => 0
        ];
    }

    /**
     * Revenue aggregated per event (admin)
     */
    public function getRevenueByEvent(): array {
        $sql = "SELECT 
                    e.id AS event_id,
                    e.title,
                    e.region,
                    e.event_date,
                    u.full_name AS creator_name,
                    COUNT(*) AS paid_orders,
                    COALESCE(SUM(o.quantity), 0) AS tickets_sold,
                    COALESCE(SUM(o.total_amount), 0) AS revenue
                FROM orders o
                JOIN ticket_types tt ON o.ticket_type_id = tt.id
                JOIN events e ON tt.event_id = e.id
                LEFT JOIN users u ON e.creator_id = u.id
                WHERE o.status = 'PAID'
                GROUP BY e.id, e.title, e.region, e.event_date, u.full_name
                ORDER BY revenue DESC";

        try {
            return $this->db->fetchAll($sql, []);
        } catch (\PDOException $e) {
            // Fallback if region/creator_id not available
            $sql = "SELECT 
                        e.id AS event_id,
                        e.title,
                        e.event_date,
                        COUNT(*) AS paid_orders,
                        COALESCE(SUM(o.quantity), 0) AS tickets_sold,
                        COALESCE(SUM(o.total_amount), 0) AS revenue
                    FROM orders o
                    JOIN ticket_types tt ON o.ticket_type_id = tt.id
                    JOIN events e ON tt.event_id = e.id
                    WHERE o.status = 'PAID'
                    GROUP BY e.id, e.title, e.event_date
                    ORDER BY revenue DESC";
            return $this->db->fetchAll($sql, []);
        }
    }

    /**
     * EO analytics: tickets sold + revenue breakdown per event (includes events with 0 sales)
     * - tickets_sold: based on PAID orders
     * - eo_profit: sum(base_price * qty) (your "profit gained")
     * - platform_fee_total: sum(platform_fee)
     * - tax_total: sum(tax_amount)
     * - gross_total: sum(total_amount)
     */
    public function getEOAnalyticsByEvent(int $creatorId): array {
        $sql = "SELECT
                    e.id AS event_id,
                    e.title AS event_title,
                    e.event_date,
                    e.venue,
                    e.region,
                    COALESCE(SUM(tt.total_quota), 0) AS total_quota,
                    COALESCE(SUM(tt.available_stock), 0) AS available_stock,
                    COALESCE(SUM(tt.locked_stock), 0) AS locked_stock,

                    /* Sold by PAID orders (ground truth for paid sales) */
                    COALESCE(SUM(o.quantity), 0) AS tickets_sold,

                    /* Profit to EO = base ticket subtotal (exclude platform fee + tax) */
                    COALESCE(SUM(o.base_price * o.quantity), 0) AS eo_profit,

                    /* Platform + tax totals (charged per ticket) */
                    COALESCE(SUM(o.platform_fee), 0) AS platform_fee_total,
                    COALESCE(SUM(o.tax_amount), 0) AS tax_total,

                    /* Total charged to user */
                    COALESCE(SUM(o.total_amount), 0) AS gross_total
                FROM events e
                LEFT JOIN ticket_types tt ON tt.event_id = e.id
                LEFT JOIN orders o
                    ON o.ticket_type_id = tt.id
                   AND o.status = 'PAID'
                WHERE e.creator_id = :creator_id
                GROUP BY e.id, e.title, e.event_date, e.venue, e.region
                ORDER BY e.created_at DESC";

        try {
            return $this->db->fetchAll($sql, ['creator_id' => $creatorId]);
        } catch (\PDOException $e) {
            // Fallback for older schemas missing fee/tax/base_price columns
            if ($e->getCode() === '42S22') {
                $sql2 = "SELECT
                            e.id AS event_id,
                            e.title AS event_title,
                            e.event_date,
                            e.venue,
                            e.region,
                            COALESCE(SUM(tt.total_quota), 0) AS total_quota,
                            COALESCE(SUM(tt.available_stock), 0) AS available_stock,
                            COALESCE(SUM(tt.locked_stock), 0) AS locked_stock,
                            COALESCE(SUM(o.quantity), 0) AS tickets_sold,
                            COALESCE(SUM(o.total_amount), 0) AS gross_total
                        FROM events e
                        LEFT JOIN ticket_types tt ON tt.event_id = e.id
                        LEFT JOIN orders o
                            ON o.ticket_type_id = tt.id
                           AND o.status = 'PAID'
                        WHERE e.creator_id = :creator_id
                        GROUP BY e.id, e.title, e.event_date, e.venue, e.region
                        ORDER BY e.created_at DESC";
                return $this->db->fetchAll($sql2, ['creator_id' => $creatorId]);
            }
            throw $e;
        }
    }
}
