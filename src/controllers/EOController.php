<?php
/**
 * Tick'n Go - Event Organizer Controller (Full CRUD)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/TicketType.php';
require_once __DIR__ . '/../models/Order.php';

class EOController {
    private Event $eventModel;
    private TicketType $ticketModel;
    private Order $orderModel;

    public function __construct() {
        $this->eventModel = new Event();
        $this->ticketModel = new TicketType();
        $this->orderModel = new Order();
    }

    /**
     * Check EO access
     */
    private function requireEO(): bool {
        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please login']);
            return false;
        }
        
        $user = Auth::getUser();
        if ($user['role'] !== 'eo') {
            http_response_code(403);
            echo json_encode(['error' => 'Event Organizer access required']);
            return false;
        }
        
        return true;
    }

    /**
     * Check if EO owns event
     */
    private function ownsEvent(int $eventId): bool {
        $event = $this->eventModel->findById($eventId);
        if (!$event) return false;
        return $event['creator_id'] == Auth::getUserId();
    }

    /**
     * GET /api/eo/events - Get EO's own events
     */
    public function events(): void {
        header('Content-Type: application/json');
        
        if (!$this->requireEO()) return;

        try {
            $userId = Auth::getUserId();
            $events = $this->eventModel->getByCreatorId($userId);
            
            echo json_encode([
                'success' => true,
                'data' => $events
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch events: ' . $e->getMessage()]);
        }
    }

    /**
     * POST /api/eo/events - Create new event (pending approval)
     */
    public function createEvent(): void {
        header('Content-Type: application/json');
        
        if (!$this->requireEO()) return;

        //Check EO account verification status
        $user = Auth::getUser();
         if (isset($user['verification_status']) && $user['verification_status'] !== 'approved') {
            http_response_code(403);
            echo json_encode(['error' => 'Your EO account must be approved before creating events']);
            return;
        }

        // Check if multipart form data (file uploads)
        $isMultipart = !empty($_FILES);
        
        if ($isMultipart) {
            $data = $_POST;
        } else {
            $data = json_decode(file_get_contents('php://input'), true);
        }


        // Validate required fields
        $required = ['title', 'event_date', 'venue'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Field '{$field}' is required"]);
                return;
            }
        }

        //Validate terms & conditions acceptance
            if (empty($data['terms_accepted']) || $data['terms_accepted'] !== 'true') {
            http_response_code(400);
            echo json_encode(['error' => 'You must accept the Terms and Conditions']);
            return;
        }

        // Validate required documents
        if (empty($_FILES['sk_document']) || empty($_FILES['proposal_document']) || empty($_FILES['responsible_ktp'])) {
            http_response_code(400);
            echo json_encode(['error' => 'SK document, Event Proposal, and Responsible Person KTP are required']);
            return;
        }

        try {
            require_once __DIR__ . '/../config/FileUpload.php';
            
            // Upload SK document
            $skDocPath = FileUpload::upload($_FILES['sk_document'], 'event_documents');
            if (!$skDocPath) {
                throw new Exception('Failed to upload SK document');
            }

            // Upload Proposal document
            $proposalPath = FileUpload::upload($_FILES['proposal_document'], 'event_documents');
            if (!$proposalPath) {
                FileUpload::delete($skDocPath);
                throw new Exception('Failed to upload event proposal');
            }

            // Upload Responsible KTP
            $ktpPath = FileUpload::upload($_FILES['responsible_ktp'], 'event_documents');
            if (!$ktpPath) {
                FileUpload::delete($skDocPath);
                FileUpload::delete($proposalPath);
                throw new Exception('Failed to upload KTP document');
            }

            // Save event data
            $userId = Auth::getUserId();
            
            $data['creator_id'] = $userId;
            $data['status'] = 'pending'; // Requires admin approval
            $data['region'] = $data['region'] ?? 'Jakarta';
            $data['terms_accepted'] = true;
            $data['terms_version'] = 'v1.0';
            $data['sk_document'] = $skDocPath;
            $data['proposal_document'] = $proposalPath;
            $data['responsible_ktp'] = $ktpPath;
            
            $eventId = $this->eventModel->create($data);
            
            // Create ticket types if provided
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
                'message' => 'Event submitted for approval',
                'data' => $event
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * GET /api/eo/events/{id} - Get single event details
     */
    public function showEvent(int $id): void {
        header('Content-Type: application/json');
        
        if (!$this->requireEO()) return;

        if (!$this->ownsEvent($id)) {
            http_response_code(403);
            echo json_encode(['error' => 'You can only view your own events']);
            return;
        }

        try {
            $event = $this->eventModel->getWithTickets($id);
            
            if (!$event) {
                http_response_code(404);
                echo json_encode(['error' => 'Event not found']);
                return;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $event
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch event']);
        }
    }

    /**
     * PATCH /api/eo/events/{id} - Update own event
     */
    public function updateEvent(int $id): void {
        header('Content-Type: application/json');
        
        if (!$this->requireEO()) return;

        if (!$this->ownsEvent($id)) {
            http_response_code(403);
            echo json_encode(['error' => 'You can only edit your own events']);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        
        try {
            // Don't allow changing status
            unset($data['status'], $data['creator_id']);
            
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
     * DELETE /api/eo/events/{id} - Delete own event
     */
    public function deleteEvent(int $id): void {
        header('Content-Type: application/json');
        
        if (!$this->requireEO()) return;

        if (!$this->ownsEvent($id)) {
            http_response_code(403);
            echo json_encode(['error' => 'You can only delete your own events']);
            return;
        }

        try {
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
     * GET /api/eo/orders - Get orders for EO's events
     */
    public function orders(): void {
        header('Content-Type: application/json');
        
        if (!$this->requireEO()) return;

        try {
            $userId = Auth::getUserId();
            $orders = $this->orderModel->getByCreatorId($userId);
            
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
     * POST /api/eo/events/{id}/tickets - Add ticket type to event
     */
    public function createTicketType(int $eventId): void {
        header('Content-Type: application/json');
        
        if (!$this->requireEO()) return;

        if (!$this->ownsEvent($eventId)) {
            http_response_code(403);
            echo json_encode(['error' => 'You can only add tickets to your own events']);
            return;
        }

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
     * PATCH /api/eo/tickets/{id} - Update ticket type
     */
    public function updateTicketType(int $id): void {
        header('Content-Type: application/json');
        
        if (!$this->requireEO()) return;

        $ticket = $this->ticketModel->findById($id);
        if (!$ticket) {
            http_response_code(404);
            echo json_encode(['error' => 'Ticket type not found']);
            return;
        }

        if (!$this->ownsEvent($ticket['event_id'])) {
            http_response_code(403);
            echo json_encode(['error' => 'You can only edit tickets for your own events']);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);

        try {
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
     * DELETE /api/eo/tickets/{id} - Delete ticket type
     */
    public function deleteTicketType(int $id): void {
        header('Content-Type: application/json');
        
        if (!$this->requireEO()) return;

        $ticket = $this->ticketModel->findById($id);
        if (!$ticket) {
            http_response_code(404);
            echo json_encode(['error' => 'Ticket type not found']);
            return;
        }

        if (!$this->ownsEvent($ticket['event_id'])) {
            http_response_code(403);
            echo json_encode(['error' => 'You can only delete tickets for your own events']);
            return;
        }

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
     * GET /api/eo/analytics/events
     */
    public function analyticsByEvent(): void {
        header('Content-Type: application/json');

        if (!Auth::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please login']);
            return;
        }
        if (!Auth::isEO()) {
            http_response_code(403);
            echo json_encode(['error' => 'EO access required']);
            return;
        }

        try {
            $creatorId = (int) Auth::getUserId();
            $orderModel = new Order();
            $rows = $orderModel->getEOAnalyticsByEvent($creatorId);

            echo json_encode([
                'success' => true,
                'data' => $rows
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch EO analytics']);
        }
    }
}
