<?php
/**
 * Tick'n Go - Admin Controller (Updated)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/TicketType.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/User.php';

class AdminController {
    private Event $eventModel;
    private TicketType $ticketModel;
    private Order $orderModel;
    private User $userModel;

    public function __construct() {
        $this->eventModel = new Event();
        $this->ticketModel = new TicketType();
        $this->orderModel = new Order();
        $this->userModel = new User();
    }

    private function requireAdmin(): bool {
        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please login']);
            return false;
        }
        
        if (!Auth::isAdmin()) {
            http_response_code(403);
            echo json_encode(['error' => 'Admin access required']);
            return false;
        }
        
        return true;
    }

    /**
     * GET /api/admin/dashboard
     */
    public function dashboard(): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        try {
            $stats = $this->orderModel->getStatistics();
            $eventCount = $this->eventModel->count(false);
            $userCount = $this->userModel->count();
            $pendingEvents = count($this->eventModel->getPending());
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'total_events' => $eventCount,
                    'pending_events' => $pendingEvents,
                    'total_users' => $userCount,
                    'orders' => $stats
                ]
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch dashboard data']);
        }
    }

    /**
     * GET /api/admin/events
     */
    public function events(): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        try {
            $events = $this->eventModel->getAll(false); // Include inactive
            
            foreach ($events as &$event) {
                $event['ticket_types'] = $this->ticketModel->getByEventId($event['id']);
            }
            
            echo json_encode([
                'success' => true,
                'data' => $events
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch events']);
        }
    }

    /**
     * GET /api/admin/events/pending
     */
    public function pendingEvents(): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        try {
            $events = $this->eventModel->getPending();
            
            foreach ($events as &$event) {
                $event['ticket_types'] = $this->ticketModel->getByEventId($event['id']);
            }
            
            echo json_encode([
                'success' => true,
                'data' => $events
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch pending events']);
        }
    }

    /**
     * POST /api/admin/events
     */
    public function createEvent(): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        $data = json_decode(file_get_contents('php://input'), true);
        
        $required = ['title', 'event_date', 'venue'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Field '{$field}' is required"]);
                return;
            }
        }

        try {
            $data['status'] = 'approved'; // Admin-created events are auto-approved
            $data['region'] = $data['region'] ?? 'Jakarta';
            
            $eventId = $this->eventModel->create($data);
            
            if (!empty($data['ticket_types']) && is_array($data['ticket_types'])) {
                foreach ($data['ticket_types'] as $ticketData) {
                    $ticketData['event_id'] = $eventId;
                    $this->ticketModel->create($ticketData);
                }
            }
            
            $event = $this->eventModel->getWithTickets($eventId);
            
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Event created successfully',
                'data' => $event
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * PATCH /api/admin/events/{id}
     */
    public function updateEvent(int $id): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        $data = json_decode(file_get_contents('php://input'), true);
        
        try {
            $event = $this->eventModel->findById($id);
            
            if (!$event) {
                http_response_code(404);
                echo json_encode(['error' => 'Event not found']);
                return;
            }
            
            $this->eventModel->update($id, $data);
            $updatedEvent = $this->eventModel->getWithTickets($id);
            
            echo json_encode([
                'success' => true,
                'message' => 'Event updated successfully',
                'data' => $updatedEvent
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * DELETE /api/admin/events/{id}
     */
    public function deleteEvent(int $id): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        try {
            $event = $this->eventModel->findById($id);
            
            if (!$event) {
                http_response_code(404);
                echo json_encode(['error' => 'Event not found']);
                return;
            }
            
            $this->eventModel->delete($id);
            
            echo json_encode([
                'success' => true,
                'message' => 'Event deleted successfully'
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * POST /api/admin/events/{id}/approve
     */
    public function approveEvent(int $id): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        try {
            $event = $this->eventModel->findById($id);
            
            if (!$event) {
                http_response_code(404);
                echo json_encode(['error' => 'Event not found']);
                return;
            }
            
            $this->eventModel->approve($id);
            
            echo json_encode([
                'success' => true,
                'message' => 'Event approved successfully'
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * POST /api/admin/events/{id}/reject
     */
    public function rejectEvent(int $id): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        try {
            $this->eventModel->reject($id);
            
            echo json_encode([
                'success' => true,
                'message' => 'Event rejected'
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * POST /api/admin/events/{id}/tickets
     */
    public function createTicketType(int $eventId): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        $data = json_decode(file_get_contents('php://input'), true);
        
        $required = ['name', 'price', 'total_quota'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Field '{$field}' is required"]);
                return;
            }
        }

        try {
            $data['event_id'] = $eventId;
            $ticketId = $this->ticketModel->create($data);
            $ticket = $this->ticketModel->findById($ticketId);
            
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Ticket type created successfully',
                'data' => $ticket
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * PATCH /api/admin/tickets/{id}
     */
    public function updateTicketType(int $id): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        $data = json_decode(file_get_contents('php://input'), true);
        
        try {
            $ticket = $this->ticketModel->findById($id);
            
            if (!$ticket) {
                http_response_code(404);
                echo json_encode(['error' => 'Ticket type not found']);
                return;
            }
            
            $this->ticketModel->update($id, $data);
            $updatedTicket = $this->ticketModel->findById($id);
            
            echo json_encode([
                'success' => true,
                'message' => 'Ticket type updated successfully',
                'data' => $updatedTicket
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * DELETE /api/admin/tickets/{id}
     */
    public function deleteTicketType(int $id): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        try {
            $this->ticketModel->delete($id);
            
            echo json_encode([
                'success' => true,
                'message' => 'Ticket type deleted successfully'
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * GET /api/admin/orders
     */
    public function orders(): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        $status = $_GET['status'] ?? null;
        $limit = (int) ($_GET['limit'] ?? 100);
        $offset = (int) ($_GET['offset'] ?? 0);

        try {
            $orders = $this->orderModel->getAll($limit, $offset, $status);
            $total = $this->orderModel->count($status);
            
            echo json_encode([
                'success' => true,
                'data' => $orders,
                'pagination' => [
                    'total' => $total,
                    'limit' => $limit,
                    'offset' => $offset
                ]
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch orders']);
        }
    }

    /**
     * GET /api/admin/users - No role column per requirement #10
     */
    public function users(): void {
        header('Content-Type: application/json');
        
        if (!$this->requireAdmin()) return;

        $limit = (int) ($_GET['limit'] ?? 100);
        $offset = (int) ($_GET['offset'] ?? 0);

        try {
            $users = $this->userModel->getAll($limit, $offset);
            $total = $this->userModel->count();
            
            echo json_encode([
                'success' => true,
                'data' => $users,
                'pagination' => [
                    'total' => $total,
                    'limit' => $limit,
                    'offset' => $offset
                ]
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch users']);
        }
    }

    /**
     * GET /api/admin/revenue/events
     */
    public function revenueByEvent(): void {
        header('Content-Type: application/json');

        if (!$this->requireAdmin()) return;

        try {
            $rows = $this->orderModel->getRevenueByEvent();

            echo json_encode([
                'success' => true,
                'data' => $rows
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch revenue by event']);
        }
    }

    /**
     * GET /api/admin/eo/pending
     */
    public function pendingEOs(): void {
        header('Content-Type: application/json');

        if (!$this->requireAdmin()) return;

        $limit = (int) ($_GET['limit'] ?? 100);
        $offset = (int) ($_GET['offset'] ?? 0);

        try {
            $rows = $this->userModel->getPendingEO($limit, $offset);
            echo json_encode([
                'success' => true,
                'data' => $rows,
                'pagination' => [
                    'limit' => $limit,
                    'offset' => $offset
                ]
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch pending EO accounts']);
        }
    }

    /**
     * POST /api/admin/eo/{id}/approve
     */
    public function approveEO(int $id): void {
        header('Content-Type: application/json');

        if (!$this->requireAdmin()) return;

        try {
            $ok = $this->userModel->setEOVerificationStatus($id, 'approved');
            if (!$ok) {
                http_response_code(404);
                echo json_encode(['error' => 'EO user not found or already processed']);
                return;
            }
            echo json_encode(['success' => true, 'message' => 'EO account approved']);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * POST /api/admin/eo/{id}/reject
     */
    public function rejectEO(int $id): void {
        header('Content-Type: application/json');

        if (!$this->requireAdmin()) return;

        try {
            $ok = $this->userModel->setEOVerificationStatus($id, 'rejected');
            if (!$ok) {
                http_response_code(404);
                echo json_encode(['error' => 'EO user not found or already processed']);
                return;
            }
            echo json_encode(['success' => true, 'message' => 'EO account rejected']);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
}
