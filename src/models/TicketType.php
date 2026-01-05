<?php
/**
 * Tick'n Go - Ticket Type Model (Fixed stock handling)
 */

require_once __DIR__ . '/../config/Database.php';

class TicketType {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Find ticket type by ID
     */
    public function findById(int $id): ?array {
        $sql = "SELECT * FROM ticket_types WHERE id = :id";
        return $this->db->fetch($sql, ['id' => $id]);
    }

    /**
     * Get all ticket types for an event
     */
    public function getByEventId(int $eventId): array {
        $sql = "SELECT * FROM ticket_types WHERE event_id = :event_id ORDER BY price ASC";
        return $this->db->fetchAll($sql, ['event_id' => $eventId]);
    }

    /**
     * Create new ticket type
     */
    public function create(array $data): int {
        // NEW: tolerate alternate client keys (common bug source from EO dashboard payloads)
        $eventId = $data['event_id'] ?? $data['eventId'] ?? $data['event'] ?? null;
        $name = $data['name'] ?? $data['ticket_name'] ?? $data['ticketName'] ?? null;
        $price = $data['price'] ?? $data['ticket_price'] ?? $data['ticketPrice'] ?? null;

        $quotaRaw = $data['total_quota'] ?? $data['totalQuota'] ?? $data['quota'] ?? $data['stock'] ?? null;

        if (!is_numeric($eventId) || (int)$eventId <= 0) {
            throw new Exception('event_id is required');
        }
        if (!$name || trim((string)$name) === '') {
            throw new Exception('name is required');
        }
        if (!is_numeric($price) || (float)$price < 0) {
            throw new Exception('price is required');
        }
        if (!is_numeric($quotaRaw) || (int)$quotaRaw < 1) {
            throw new Exception('total_quota is required');
        }

        $totalQuota = (int) $quotaRaw;

        // CHANGED: include base_price (fallback if column doesn't exist)
        $insertData = [
            'event_id' => (int)$eventId,
            'name' => trim((string)$name),
            'price' => (float)$price,
            'base_price' => (float)$price, // NEW
            'total_quota' => $totalQuota,
            'available_stock' => $totalQuota,
            'locked_stock' => 0
        ];

        try {
            return (int) $this->db->insert('ticket_types', $insertData);
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                unset($insertData['base_price']);
                return (int) $this->db->insert('ticket_types', $insertData);
            }
            throw $e;
        }
    }

    /**
     * Update ticket type
     */
    public function update(int $id, array $data): bool {
        $allowedFields = ['name', 'price', 'total_quota'];
        $updateData = [];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        // If total_quota is updated, adjust available_stock
        if (isset($updateData['total_quota'])) {
            $current = $this->findById($id);
            $oldQuota = (int) $current['total_quota'];
            $newQuota = (int) $updateData['total_quota'];
            $diff = $newQuota - $oldQuota;
            
            if ($diff > 0) {
                // Increasing quota: add to available stock
                $sql = "UPDATE ticket_types SET available_stock = available_stock + :diff WHERE id = :id";
                $this->db->query($sql, ['diff' => $diff, 'id' => $id]);
            } elseif ($diff < 0) {
                // Decreasing quota: subtract from available stock (but not below 0)
                $sql = "UPDATE ticket_types SET available_stock = GREATEST(0, available_stock + :diff) WHERE id = :id";
                $this->db->query($sql, ['diff' => $diff, 'id' => $id]);
            }
        }

        if (empty($updateData)) {
            return false;
        }

        return $this->db->update('ticket_types', $updateData, 'id = :id', ['id' => $id]) > 0;
    }

    /**
     * Delete ticket type
     */
    public function delete(int $id): bool {
        return $this->db->delete('ticket_types', 'id = :id', ['id' => $id]) > 0;
    }

    /**
     * Check stock availability
     */
    public function checkAvailability(int $id, int $quantity): bool {
        $ticket = $this->findById($id);
        if (!$ticket) {
            return false;
        }
        return (int) $ticket['available_stock'] >= $quantity;
    }

    /**
     * Lock stock for checkout
     * Reduces available_stock and increases locked_stock
     */
    public function lockStock(int $id, int $quantity): bool {
        $this->db->beginTransaction();
        
        try {
            // Lock the row for update
            $sql = "SELECT available_stock, locked_stock FROM ticket_types WHERE id = :id FOR UPDATE";
            $ticket = $this->db->fetch($sql, ['id' => $id]);
            
            if (!$ticket) {
                $this->db->rollback();
                return false;
            }

            $availableStock = (int) $ticket['available_stock'];
            
            if ($availableStock < $quantity) {
                $this->db->rollback();
                return false;
            }
            
            // Update stock
            $sql = "UPDATE ticket_types 
                    SET available_stock = available_stock - :quantity,
                        locked_stock = locked_stock + :quantity2
                    WHERE id = :id AND available_stock >= :quantity3";
            
            $result = $this->db->query($sql, [
                'quantity' => $quantity,
                'quantity2' => $quantity,
                'quantity3' => $quantity,
                'id' => $id
            ]);
            
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    /**
     * Release locked stock (on payment failure/expiry)
     * Returns stock to available and reduces locked
     */
    public function releaseStock(int $id, int $quantity): void {
        $sql = "UPDATE ticket_types 
                SET available_stock = available_stock + :quantity,
                    locked_stock = GREATEST(0, locked_stock - :quantity2)
                WHERE id = :id";
        
        $this->db->query($sql, [
            'quantity' => $quantity,
            'quantity2' => $quantity,
            'id' => $id
        ]);
    }

    /**
     * Confirm sale (on successful payment)
     * Just reduces locked_stock (stock is already not available)
     */
    public function confirmSale(int $id, int $quantity): void {
        $sql = "UPDATE ticket_types 
                SET locked_stock = GREATEST(0, locked_stock - :quantity)
                WHERE id = :id";
        
        $this->db->query($sql, [
            'quantity' => $quantity,
            'id' => $id
        ]);
    }
}