<?php
/**
 * Tick'n Go - Event Controller (Updated with region filter)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/TicketType.php';

class EventController {
    private Event $eventModel;
    private TicketType $ticketModel;

    public function __construct() {
        $this->eventModel = new Event();
        $this->ticketModel = new TicketType();
    }

    /**
     * GET /api/events
     */
    public function index(): void {
        header('Content-Type: application/json');
        
        $region = $_GET['region'] ?? null;
        
        try {
            // Get ALL approved events (no date filter)
            $events = $this->eventModel->getAll(true, $region);
            
            // Add ticket types for each event
            foreach ($events as &$event) {
                $event['ticket_types'] = $this->ticketModel->getByEventId($event['id']);
            }
            
            echo json_encode([
                'success' => true,
                'data' => $events
            ]);
        } catch (Exception $e) {
            error_log('EventController::index error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'error' => 'Failed to fetch events',
                'debug' => $e->getMessage()
            ]);
        }
    }

    /**
     * GET /api/events/regions
     */
    public function regions(): void {
        header('Content-Type: application/json');
        
        try {
            $regions = $this->eventModel->getRegions();
            
            echo json_encode([
                'success' => true,
                'data' => $regions
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch regions']);
        }
    }

    /**
     * GET /api/events/{id}
     */
    public function show(int $id): void {
        header('Content-Type: application/json');
        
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
            error_log('EventController::show error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'error' => 'Failed to fetch event',
                'debug' => $e->getMessage()
            ]);
        }
    }

    /**
     * GET /api/events/{id}/tickets
     */
    public function tickets(int $id): void {
        header('Content-Type: application/json');
        
        try {
            $event = $this->eventModel->findById($id);
            
            if (!$event) {
                http_response_code(404);
                echo json_encode(['error' => 'Event not found']);
                return;
            }
            
            $tickets = $this->ticketModel->getByEventId($id);
            
            echo json_encode([
                'success' => true,
                'data' => $tickets
            ]);
        } catch (Exception $e) {
            error_log('EventController::tickets error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch tickets']);
        }
    }

    /**
     * GET /api/events/search?q=query&region=region
     */
    public function search(): void {
        header('Content-Type: application/json');
        
        $query = $_GET['q'] ?? '';
        $region = $_GET['region'] ?? null;
        
        if (strlen($query) < 2) {
            http_response_code(400);
            echo json_encode(['error' => 'Search query must be at least 2 characters']);
            return;
        }

        try {
            $events = $this->eventModel->search($query, $region);
            
            foreach ($events as &$event) {
                $event['ticket_types'] = $this->ticketModel->getByEventId($event['id']);
            }
            
            echo json_encode([
                'success' => true,
                'data' => $events
            ]);
        } catch (Exception $e) {
            error_log('EventController::search error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Search failed']);
        }
    }
}
