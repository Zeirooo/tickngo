<?php
/**
 * Tick'n Go - Event Model (Updated with Region)
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Auth.php'; // NEW

class Event {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->ensureRegionColumn();
        $this->ensureCreatorIdColumn(); // NEW
        $this->ensureStatusColumn();    // NEW
    }

    /**
     * Ensure region column exists
     */
    private function ensureRegionColumn(): void {
        try {
            $this->db->query("SELECT region FROM events LIMIT 1");
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                // Column doesn't exist, add it
                try {
                    $this->db->query("ALTER TABLE events ADD COLUMN region VARCHAR(100) DEFAULT 'Jakarta' AFTER venue");
                } catch (\Exception $ex) {
                    // Ignore if already exists
                }
            }
        }
    }

    /**
     * Ensure creator_id column exists (EO ownership)
     */
    private function ensureCreatorIdColumn(): void {
        try {
            $this->db->query("SELECT creator_id FROM events LIMIT 1");
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                try {
                    // Keep it minimal (FK may fail in some environments), just add column + index
                    $this->db->query("ALTER TABLE events ADD COLUMN creator_id INT NULL AFTER id");
                    $this->db->query("ALTER TABLE events ADD INDEX idx_creator (creator_id)");
                } catch (\Exception $ex) {
                    // Ignore if already exists / no permission
                }
            }
        }
    }

    /**
     * Ensure status column exists (pending/approved/rejected)
     */
    private function ensureStatusColumn(): void {
        try {
            $this->db->query("SELECT status FROM events LIMIT 1");
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                try {
                    $this->db->query("ALTER TABLE events ADD COLUMN status ENUM('pending','approved','rejected') DEFAULT 'approved' AFTER is_active");
                    $this->db->query("ALTER TABLE events ADD INDEX idx_status (status)");
                } catch (\Exception $ex) {
                    // Ignore if already exists / no permission
                }
            }
        }
    }

    // NEW: infer region from venue text when region is missing/default
    private function inferRegion(?string $region, ?string $venue): ?string {
        $region = $region !== null ? trim((string)$region) : null;
        $venue = $venue !== null ? trim((string)$venue) : '';

        $venueLower = mb_strtolower($venue);
        $regionLower = $region ? mb_strtolower($region) : '';

        $known = [
            'jakarta' => 'Jakarta',
            'bandung' => 'Bandung',
            'jogja' => 'Jogja',
            'yogyakarta' => 'Jogja',
            'surabaya' => 'Surabaya',
            'bali' => 'Bali',
            'tangerang' => 'Tangerang',
        ];

        // If region missing, infer from venue
        if (!$region) {
            foreach ($known as $needle => $proper) {
                if (str_contains($venueLower, $needle)) return $proper;
            }
            return null;
        }

        // If region is default Jakarta but venue clearly indicates another city, override for correctness
        if ($regionLower === 'jakarta') {
            foreach ($known as $needle => $proper) {
                if ($proper === 'Jakarta') continue;
                if (str_contains($venueLower, $needle)) return $proper;
            }
        }

        return $region;
    }

    // UPDATED: accept different client keys and normalize into `region` (+ infer from venue)
    private function normalizeRegion(array &$data): void {
        if (!isset($data['region']) || trim((string)$data['region']) === '') {
            if (isset($data['location']) && trim((string)$data['location']) !== '') {
                $data['region'] = $data['location'];
            } elseif (isset($data['city']) && trim((string)$data['city']) !== '') {
                $data['region'] = $data['city'];
            }
        }

        if (isset($data['region'])) {
            $data['region'] = trim((string)$data['region']);
            if ($data['region'] === '') unset($data['region']);
        }

        // If still not set (or left as default), infer from venue text
        $maybe = $this->inferRegion($data['region'] ?? null, $data['venue'] ?? null);
        if ($maybe) $data['region'] = $maybe;
    }

    // NEW: normalize creator id from different client keys
    private function normalizeCreatorId(array &$data): void {
        // If client didn’t send creator_id, bind it from the current EO session
        if (
            (!isset($data['creator_id']) || $data['creator_id'] === '' || $data['creator_id'] === null) &&
            Auth::isLoggedIn() && Auth::isEO()
        ) {
            $data['creator_id'] = Auth::getUserId();
        }

        if (!isset($data['creator_id']) || $data['creator_id'] === '' || $data['creator_id'] === null) {
            if (isset($data['creatorId']) && $data['creatorId'] !== '') {
                $data['creator_id'] = $data['creatorId'];
            } elseif (isset($data['user_id']) && $data['user_id'] !== '') {
                $data['creator_id'] = $data['user_id'];
            }
        }

        if (isset($data['creator_id'])) {
            $data['creator_id'] = is_numeric($data['creator_id']) ? (int)$data['creator_id'] : null;
            if (!$data['creator_id']) unset($data['creator_id']);
        }
    }

    // NEW: normalize incoming region filter values to the canonical ones you display
    private function normalizeRegionFilter(?string $region): ?string {
        if ($region === null) return null;

        $region = trim((string)$region);
        if ($region === '' || strtolower($region) === 'all') return null;

        $map = [
            'yogyakarta' => 'Jogja',
            'jogja'      => 'Jogja',
            'jakarta'    => 'Jakarta',
            'bandung'    => 'Bandung',
            'surabaya'   => 'Surabaya',
            'bali'       => 'Bali',
            'tangerang'  => 'Tangerang',
        ];

        $key = mb_strtolower($region);
        return $map[$key] ?? $region; // keep custom regions as-is
    }

    // NEW: filter using inferred region so dropdown matches badges
    private function filterByInferredRegion(array $events, string $region): array {
        $region = $this->normalizeRegionFilter($region);
        if (!$region) return $events;

        $out = [];
        foreach ($events as $ev) {
            $evRegion = $this->inferRegion($ev['region'] ?? null, $ev['venue'] ?? null) ?? ($ev['region'] ?? '');
            if (trim((string)$evRegion) === $region) {
                $out[] = $ev;
            }
        }
        return $out;
    }

    /**
     * Get all events (shows ALL approved events, not filtered by date)
     */
    public function getAll(bool $activeOnly = true, ?string $region = null): array {
        $sql = "SELECT e.*, u.full_name as creator_name FROM events e 
                LEFT JOIN users u ON e.creator_id = u.id";
        $params = [];
        $conditions = [];

        if ($activeOnly) {
            $conditions[] = "e.is_active = 1";
            $conditions[] = "e.status = 'approved'";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $sql .= " ORDER BY e.event_date ASC";

        try {
            $rows = $this->db->fetchAll($sql, $params);
            foreach ($rows as &$ev) {
                $ev['region'] = $this->inferRegion($ev['region'] ?? null, $ev['venue'] ?? null) ?? ($ev['region'] ?? null);
            }
            return $region ? $this->filterByInferredRegion($rows, $region) : $rows;
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                // Fallback without region/creator columns
                $sql = "SELECT * FROM events";
                if ($activeOnly) {
                    $sql .= " WHERE is_active = 1";
                }
                $sql .= " ORDER BY event_date ASC";

                $rows = $this->db->fetchAll($sql, []);
                foreach ($rows as &$ev) {
                    $ev['region'] = $this->inferRegion($ev['region'] ?? null, $ev['venue'] ?? null) ?? ($ev['region'] ?? null);
                }
                return $region ? $this->filterByInferredRegion($rows, $region) : $rows;
            }
            throw $e;
        }
    }

    /**
     * Get distinct regions
     */
    public function getRegions(): array {
        try {
            // Build from stored region + inferred-from-venue so dropdown matches badges
            try {
                $rows = $this->db->fetchAll(
                    "SELECT region, venue FROM events WHERE is_active = 1 AND status = 'approved'",
                    []
                );
            } catch (\PDOException $e) {
                // Fallback for older schemas (no status/is_active)
                $rows = $this->db->fetchAll("SELECT region, venue FROM events", []);
            }

            $set = [];
            foreach ($rows as $row) {
                $r = $this->inferRegion($row['region'] ?? null, $row['venue'] ?? null) ?? ($row['region'] ?? '');
                $r = trim((string)$r);
                if ($r === '' || mb_strtolower($r) === 'other') continue;
                $set[$r] = true;
            }

            $regions = array_keys($set);
            if (empty($regions)) {
                return ['Jakarta', 'Tangerang', 'Jogja', 'Bandung', 'Surabaya', 'Bali'];
            }

            sort($regions, SORT_NATURAL | SORT_FLAG_CASE);
            return $regions;
        } catch (\Exception $e) {
            return ['Jakarta', 'Tangerang', 'Jogja', 'Bandung', 'Surabaya', 'Bali'];
        }
    }

    /**
     * Find event by ID
     */
    public function findById(int $id): ?array {
        $sql = "SELECT e.*, u.full_name as creator_name, u.email as creator_email 
                FROM events e 
                LEFT JOIN users u ON e.creator_id = u.id 
                WHERE e.id = :id";
        try {
            $ev = $this->db->fetch($sql, ['id' => $id]);
            if ($ev) $ev['region'] = $this->inferRegion($ev['region'] ?? null, $ev['venue'] ?? null) ?? ($ev['region'] ?? null);
            return $ev;
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                $sql = "SELECT * FROM events WHERE id = :id";
                $ev = $this->db->fetch($sql, ['id' => $id]);
                if ($ev) $ev['region'] = $this->inferRegion($ev['region'] ?? null, $ev['venue'] ?? null) ?? ($ev['region'] ?? null);
                return $ev;
            }
            throw $e;
        }
    }

    /**
     * Get event with ticket types
     */
    public function getWithTickets(int $id): ?array {
        $event = $this->findById($id);
        
        if (!$event) {
            return null;
        }

        $sql = "SELECT * FROM ticket_types WHERE event_id = :event_id ORDER BY price ASC";
        $event['ticket_types'] = $this->db->fetchAll($sql, ['event_id' => $id]);
        
        return $event;
    }

    /**
     * Get events by creator ID (for EO dashboard)
     */
    public function getByCreatorId(int $creatorId): array {
        $sql = "SELECT * FROM events WHERE creator_id = :creator_id ORDER BY created_at DESC";
        try {
            $events = $this->db->fetchAll($sql, ['creator_id' => $creatorId]);
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                return [];
            }
            throw $e;
        }

        foreach ($events as &$event) {
            $event['region'] = $this->inferRegion($event['region'] ?? null, $event['venue'] ?? null) ?? ($event['region'] ?? null);
            $sql = "SELECT * FROM ticket_types WHERE event_id = :event_id ORDER BY price ASC";
            $event['ticket_types'] = $this->db->fetchAll($sql, ['event_id' => $event['id']]);
        }

        return $events;
    }

    /**
     * Create new event
     */
    public function create(array $data): int {
        $this->normalizeCreatorId($data);
        $this->normalizeRegion($data);

        $insertData = [
            'creator_id'   => $data['creator_id'] ?? null,
            'title'        => $data['title'],
            'event_date'   => $data['event_date'],
            'venue'        => $data['venue'],
            'region'       => $data['region'] ?? 'Jakarta',
            'description'  => $data['description'] ?? '',
            'banner_image' => $data['banner_image'] ?? '',
            'is_active'    => $data['is_active'] ?? 1,
            'status'       => $data['status'] ?? 'pending',

            // NEW: persist EO required docs + T&C flags if provided
            'proposal_document' => $data['proposal_document'] ?? null,
            'responsible_ktp'   => $data['responsible_ktp'] ?? null,
            'sk_document'       => $data['sk_document'] ?? null,
            'terms_accepted'    => isset($data['terms_accepted']) ? (int)!!$data['terms_accepted'] : 0,
            'terms_version'     => $data['terms_version'] ?? 'v1.0',
        ];

        try {
            $eventId = (int) $this->db->insert('events', $insertData);

            // NEW: if EO create-event payload includes ticket_types, persist them too
            // Accepts array or JSON string (common when sent via FormData).
            $ticketTypes = $data['ticket_types'] ?? null;
            if (is_string($ticketTypes)) {
                $decoded = json_decode($ticketTypes, true);
                if (json_last_error() === JSON_ERROR_NONE) $ticketTypes = $decoded;
            }

            if (is_array($ticketTypes)) {
                foreach ($ticketTypes as $t) {
                    if (!is_array($t)) continue;

                    $name = $t['name'] ?? $t['ticket_name'] ?? $t['ticketName'] ?? null;
                    $price = $t['price'] ?? $t['ticket_price'] ?? $t['ticketPrice'] ?? null;
                    $quotaRaw = $t['total_quota'] ?? $t['totalQuota'] ?? $t['quota'] ?? $t['stock'] ?? null;

                    if (!$name || trim((string)$name) === '') continue;
                    if (!is_numeric($price)) continue;
                    if (!is_numeric($quotaRaw) || (int)$quotaRaw < 1) continue;

                    $q = (int) $quotaRaw;

                    // CHANGED: include base_price + fallback
                    $ttInsert = [
                        'event_id' => $eventId,
                        'name' => trim((string)$name),
                        'price' => (float)$price,
                        'base_price' => (float)$price, // NEW
                        'total_quota' => $q,
                        'available_stock' => $q,
                        'locked_stock' => 0,
                    ];

                    try {
                        $this->db->insert('ticket_types', $ttInsert);
                    } catch (\PDOException $e2) {
                        if ($e2->getCode() === '42S22') {
                            unset($ttInsert['base_price']);
                            $this->db->insert('ticket_types', $ttInsert);
                        } else {
                            throw $e2;
                        }
                    }
                }
            }

            return $eventId;
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                // Fallback for older schemas: drop columns that may not exist
                unset(
                    $insertData['creator_id'],
                    $insertData['status'],
                    $insertData['region'],
                    $insertData['proposal_document'],
                    $insertData['responsible_ktp'],
                    $insertData['sk_document'],
                    $insertData['terms_accepted'],
                    $insertData['terms_version']
                );
                return (int) $this->db->insert('events', $insertData);
            }
            throw $e;
        }
    }

    /**
     * Update event
     */
    public function update(int $id, array $data): bool {
        // IMPORTANT: don’t overwrite creator_id on updates unless explicitly provided
        // (keep normalizeCreatorId only if you truly want to allow reassignment)
        $this->normalizeRegion($data);

        $allowedFields = ['title', 'event_date', 'venue', 'region', 'description', 'banner_image', 'is_active', 'status'];
        $updateData = [];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            return false;
        }

        try {
            return $this->db->update('events', $updateData, 'id = :id', ['id' => $id]) > 0;
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                unset($updateData['status'], $updateData['region']);
                if (empty($updateData)) return false;
                return $this->db->update('events', $updateData, 'id = :id', ['id' => $id]) > 0;
            }
            throw $e;
        }
    }

    /**
     * Delete event (hard delete)
     */
    public function delete(int $id): bool {
        // First delete associated ticket types
        $this->db->delete('ticket_types', 'event_id = :event_id', ['event_id' => $id]);
        // Then delete event
        return $this->db->delete('events', 'id = :id', ['id' => $id]) > 0;
    }

    /**
     * Soft delete event (deactivate)
     */
    public function deactivate(int $id): bool {
        return $this->update($id, ['is_active' => 0]);
    }

    /**
     * Search events
     */
    public function search(string $query, ?string $region = null): array {
        $sql = "SELECT * FROM events 
                WHERE is_active = 1 AND status = 'approved'
                AND (title LIKE :query OR venue LIKE :query OR description LIKE :query)";

        $params = ['query' => '%' . $query . '%'];

        $sql .= " ORDER BY event_date ASC";

        try {
            $rows = $this->db->fetchAll($sql, $params);
            foreach ($rows as &$ev) {
                $ev['region'] = $this->inferRegion($ev['region'] ?? null, $ev['venue'] ?? null) ?? ($ev['region'] ?? null);
            }
            return $region ? $this->filterByInferredRegion($rows, $region) : $rows;
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                $sql = "SELECT * FROM events 
                        WHERE is_active = 1
                        AND (title LIKE :query OR venue LIKE :query OR description LIKE :query)
                        ORDER BY event_date ASC";

                $rows = $this->db->fetchAll($sql, ['query' => '%' . $query . '%']);
                foreach ($rows as &$ev) {
                    $ev['region'] = $this->inferRegion($ev['region'] ?? null, $ev['venue'] ?? null) ?? ($ev['region'] ?? null);
                }
                return $region ? $this->filterByInferredRegion($rows, $region) : $rows;
            }
            throw $e;
        }
    }

    /**
     * Count total events
     */
    public function count(bool $activeOnly = true): int {
        $sql = "SELECT COUNT(*) as total FROM events";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $result = $this->db->fetch($sql);
        return (int) $result['total'];
    }

    /**
     * Get pending events (for admin approval)
     */
    public function getPending(): array {
        $sql = "SELECT e.*, u.full_name as creator_name, u.email as creator_email 
                FROM events e 
                LEFT JOIN users u ON e.creator_id = u.id 
                WHERE e.status = 'pending'
                ORDER BY e.created_at ASC";

        try {
            return $this->db->fetchAll($sql);
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S22') {
                return [];
            }
            throw $e;
        }
    }

    /**
     * Approve event
     */
    public function approve(int $id): bool {
        return $this->update($id, ['status' => 'approved']);
    }

    /**
     * Reject event
     */
    public function reject(int $id): bool {
        return $this->update($id, ['status' => 'rejected']);
    }
}