<?php
/**
 * Tick'n Go - API Router v3.0
 * Complete REST API routing with User, EO, and Admin endpoints
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Auth.php';

Auth::startSession();

$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];
$uri = parse_url($uri, PHP_URL_PATH);
$uri = preg_replace('#^/api#', '', $uri);

// Route definitions
$routes = [
    // Auth routes
    'POST /auth/register' => ['AuthController', 'register'],
    'POST /auth/login' => ['AuthController', 'login'],
    'POST /auth/logout' => ['AuthController', 'logout'],
    'GET /auth/me' => ['AuthController', 'me'],
    'POST /auth/reset-demo' => ['AuthController', 'resetDemo'],
    
    // User routes (payment methods, stats)
    'GET /user/payment-method' => ['UserController', 'getPaymentMethod'],
    'POST /user/payment-method' => ['UserController', 'savePaymentMethod'],
    'DELETE /user/payment-method/{id}' => ['UserController', 'deletePaymentMethod'],
    'GET /user/stats' => ['UserController', 'getStats'],
    
    // Event routes (public)
    'GET /events' => ['EventController', 'index'],
    'GET /events/regions' => ['EventController', 'regions'],
    'GET /events/search' => ['EventController', 'search'],
    'GET /events/{id}' => ['EventController', 'show'],
    'GET /events/{id}/tickets' => ['EventController', 'tickets'],
    
    // Ticket routes
    'GET /tickets/{id}' => ['TicketController', 'show'],
    'GET /tickets/{id}/availability' => ['TicketController', 'checkAvailability'],
    
    // Order routes (authenticated users)
    'POST /orders/checkout' => ['OrderController', 'checkout'],
    'GET /orders' => ['OrderController', 'myOrders'],
    'GET /orders/{id}' => ['OrderController', 'show'],
    'POST /orders/{id}/cancel' => ['OrderController', 'cancel'],
    
    // Payment routes
    'POST /payment/confirm/{id}' => ['OrderController', 'confirmPayment'],
    
    // QR validation
    'GET /qr/validate/{token}' => ['OrderController', 'validateQR'],
    
    // EO (Event Organizer) routes - Full CRUD
    'GET /eo/events' => ['EOController', 'events'],
    'POST /eo/events' => ['EOController', 'createEvent'],
    'GET /eo/events/{id}' => ['EOController', 'showEvent'],
    'PATCH /eo/events/{id}' => ['EOController', 'updateEvent'],
    'DELETE /eo/events/{id}' => ['EOController', 'deleteEvent'],
    'POST /eo/events/{id}/tickets' => ['EOController', 'createTicketType'],
    'PATCH /eo/tickets/{id}' => ['EOController', 'updateTicketType'],
    'DELETE /eo/tickets/{id}' => ['EOController', 'deleteTicketType'],
    'GET /eo/orders' => ['EOController', 'orders'],

    // NEW: EO analytics
    'GET /eo/analytics/events' => ['EOController', 'analyticsByEvent'],

    // Admin routes
    'GET /admin/dashboard' => ['AdminController', 'dashboard'],
    'GET /admin/events' => ['AdminController', 'events'],
    'GET /admin/events/pending' => ['AdminController', 'pendingEvents'],
    'POST /admin/events' => ['AdminController', 'createEvent'],
    'PATCH /admin/events/{id}' => ['AdminController', 'updateEvent'],
    'DELETE /admin/events/{id}' => ['AdminController', 'deleteEvent'],
    'POST /admin/events/{id}/approve' => ['AdminController', 'approveEvent'],
    'POST /admin/events/{id}/reject' => ['AdminController', 'rejectEvent'],
    'POST /admin/events/{id}/tickets' => ['AdminController', 'createTicketType'],
    'PATCH /admin/tickets/{id}' => ['AdminController', 'updateTicketType'],
    'DELETE /admin/tickets/{id}' => ['AdminController', 'deleteTicketType'],
    'GET /admin/orders' => ['AdminController', 'orders'],
    'GET /admin/users' => ['AdminController', 'users'],
    'GET /admin/revenue/events' => ['AdminController', 'revenueByEvent'], // NEW

    // NEW: EO approval queue
    'GET /admin/eo/pending' => ['AdminController', 'pendingEOs'],
    'POST /admin/eo/{id}/approve' => ['AdminController', 'approveEO'],
    'POST /admin/eo/{id}/reject' => ['AdminController', 'rejectEO'],
];

function matchRoute(string $method, string $uri, array $routes): ?array {
    foreach ($routes as $pattern => $handler) {
        $parts = explode(' ', $pattern);
        $routeMethod = $parts[0];
        $routePath = $parts[1];
        
        if ($method !== $routeMethod) {
            continue;
        }
        
        $regex = preg_replace('/\{([^}]+)\}/', '(?P<$1>[^/]+)', $routePath);
        $regex = '#^' . $regex . '$#';
        
        if (preg_match($regex, $uri, $matches)) {
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            return [
                'controller' => $handler[0],
                'method' => $handler[1],
                'params' => $params
            ];
        }
    }
    
    return null;
}

$match = matchRoute($method, $uri, $routes);

if (!$match) {
    header('Content-Type: application/json');
    http_response_code(404);
    echo json_encode([
        'error' => 'Endpoint not found',
        'method' => $method,
        'uri' => $uri
    ]);
    exit;
}

$controllerName = $match['controller'];
$methodName = $match['method'];
$params = array_values($match['params']);

$controllerFile = __DIR__ . '/../controllers/' . $controllerName . '.php';

if (!file_exists($controllerFile)) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['error' => 'Controller not found: ' . $controllerName]);
    exit;
}

require_once $controllerFile;

$controller = new $controllerName();

if (!method_exists($controller, $methodName)) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['error' => 'Method not found: ' . $methodName]);
    exit;
}

call_user_func_array([$controller, $methodName], $params);
