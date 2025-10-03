<?php

require __DIR__ . '/vendor/autoload.php';

session_start(); 


$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();


require_once __DIR__ . '/database.php';
require_once __DIR__ . '/utils.php';
require_once __DIR__ . '/handlers.php'; 





// -----------------------------------------------------
// --- ROUTING DISPATCHER ---
// -----------------------------------------------------

$requestUri = $_SERVER['REQUEST_URI']; 
$uri = trim(strtok($requestUri, '?'), '/'); 
$requestMethod = $_SERVER['REQUEST_METHOD'];

$routes = [
    'GET' => [
        ''                      => 'handleHomepage',
        'login'                 => 'handleLoginForm',    
        'logout'                => 'handleLogout',       
        'admin/users'           => 'handleUserList',         
        'admin/user/create'     => 'handleUserCreateForm',   
        'admin/user'            => 'handleUserShowOrEditForm', 
    ],
    'POST' => [
        'login'                 => 'handleLoginStore',   
        'admin/user/save'       => 'handleUserSaveStore',    
    ],
    'DELETE' => [
        'admin/user'            => 'handleUserDelete',       
    ],
];

// Dispatch Logic
if (isset($routes[$requestMethod])) {
    $methodRoutes = $routes[$requestMethod];

    if (isset($methodRoutes[$uri])) {
        $isAdminRoute = strpos($uri, 'admin/') === 0;

        if ($isAdminRoute) {
            // Check for Authentication and Authorization
            if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? 'user') !== 'admin') {
                header('Location: /login');
                exit;
            }
        }
        
        // Diagnostics that will help if the function is not found
        $handlerFunction = $methodRoutes[$uri];
        if (!function_exists($handlerFunction)) {
            http_response_code(500); 
            die("FATAL ERROR (500): Handler function '$handlerFunction' not loaded. Check your 'require_once' paths in index.php.");
        }
        
        call_user_func($handlerFunction);
        exit; 
    }
} 

http_response_code(404);
echo "404 Not Found. Requested URI: " . htmlspecialchars($requestUri);
exit;



