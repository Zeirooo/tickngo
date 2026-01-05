<?php
/**
 * Tick'n Go - Ticket Controller
 * Handles ticket type queries
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/TicketType.php';

class TicketController {
    private TicketType $ticketModel;

    public function __construct() {
        $this->ticketModel = new TicketType();
    }

    /**
     * GET /api/tickets/{id}
     */
    public function show(int $id): void {
        header('Content-Type: application/json');
        
        try {
            $ticket = $this->ticketModel->findById($id);
            
            if (!$ticket) {
                http_response_code(404);
                echo json_encode(['error' => 'Ticket type not found']);
                return;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $ticket
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch ticket type']);
        }
    }

    /**
     * GET /api/tickets/{id}/availability
     */
    public function checkAvailability(int $id): void {
        header('Content-Type: application/json');
        
        $quantity = (int) ($_GET['quantity'] ?? 1);
        
        try {
            $ticket = $this->ticketModel->findById($id);
            
            if (!$ticket) {
                http_response_code(404);
                echo json_encode(['error' => 'Ticket type not found']);
                return;
            }
            
            $available = $this->ticketModel->checkAvailability($id, $quantity);
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'ticket_id' => $id,
                    'requested_quantity' => $quantity,
                    'available_stock' => (int) $ticket['available_stock'],
                    'is_available' => $available
                ]
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to check availability']);
        }
    }
}
