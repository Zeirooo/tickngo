<?php
/**
 * Tick'n Go - Order Expiry Checker
 * Handles expired orders and stock release
 */

require_once __DIR__ . '/Database.php';

class ExpiryChecker {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Check and process all expired orders
     * This should be called periodically (cron job) or before order operations
     */
    public function processExpiredOrders(): array {
        $expiredOrders = [];
        
        try {
            $this->db->beginTransaction();

            // Find all PENDING orders that have expired
            $sql = "SELECT o.id, o.ticket_type_id, o.quantity 
                    FROM orders o 
                    WHERE o.status = 'PENDING' 
                    AND o.expired_at < NOW()";
            
            $orders = $this->db->fetchAll($sql);

            foreach ($orders as $order) {
                // Update order status to EXPIRED
                $this->db->update(
                    'orders',
                    ['status' => 'EXPIRED'],
                    'id = :id',
                    ['id' => $order['id']]
                );

                // Release locked stock back to available
                $this->releaseStock($order['ticket_type_id'], $order['quantity']);
                
                $expiredOrders[] = $order['id'];
            }

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }

        return $expiredOrders;
    }

    /**
     * Release locked stock back to available
     */
    private function releaseStock(int $ticketTypeId, int $quantity): void {
        $sql = "UPDATE ticket_types 
                SET available_stock = available_stock + :quantity,
                    locked_stock = GREATEST(0, locked_stock - :quantity2)
                WHERE id = :ticket_type_id";
        
        $this->db->query($sql, [
            'quantity' => $quantity,
            'quantity2' => $quantity,
            'ticket_type_id' => $ticketTypeId
        ]);
    }

    /**
     * Check if a specific order is expired
     */
    public function isOrderExpired(string $orderId): bool {
        $sql = "SELECT expired_at, status FROM orders WHERE id = :id";
        $order = $this->db->fetch($sql, ['id' => $orderId]);
        
        if (!$order) {
            return true;
        }

        if ($order['status'] !== 'PENDING') {
            return false;
        }

        return strtotime($order['expired_at']) < time();
    }

    /**
     * Get remaining time for an order (in seconds)
     */
    public function getRemainingTime(string $orderId): int {
        $sql = "SELECT expired_at FROM orders WHERE id = :id AND status = 'PENDING'";
        $order = $this->db->fetch($sql, ['id' => $orderId]);
        
        if (!$order) {
            return 0;
        }

        $remaining = strtotime($order['expired_at']) - time();
        return max(0, $remaining);
    }
}
