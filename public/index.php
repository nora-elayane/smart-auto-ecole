<?php
// 1. Charger la configuration et les helpers
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../app/helpers.php';

// 2. Démarrer la session si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mode Debug (à désactiver en production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Base de données et contrôleurs principaux
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Controllers/AuthController.php'; 
require_once __DIR__ . '/../app/Controllers/HomeController.php';
require_once __DIR__ . '/../app/Controllers/StudentsController.php'; 
require_once __DIR__ . '/../app/Controllers/ContratController.php';
require_once __DIR__ . '/../app/Controllers/EmployeController.php'; 
require_once __DIR__ . '/../app/Controllers/VehiculeController.php'; 
require_once __DIR__ . '/../app/Controllers/PayementController.php'; 
require_once __DIR__ . '/../app/Controllers/PlanningController.php'; 
require_once __DIR__ . '/../app/Controllers/ExamenController.php'; 
require_once __DIR__ . '/../app/Controllers/ProfileController.php';
require_once __DIR__ . '/../app/Controllers/FinanceController.php'; 
require_once __DIR__ . '/../app/Controllers/SettingsController.php'; 






// 3. Extraction et nettoyage de l'URI
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$requestUri = rtrim($requestUri, '/');

// Supprimer le BASE_URL pour ne garder que la route relative
$route = str_replace(BASE_URL, '', $requestUri);

if ($route === '' || $route === '/index.php') {
    $route = '/dashboard';
}

$publicRoutes = ['/login', '/login/submit'];
if (!isset($_SESSION['user_id']) && !in_array($route, $publicRoutes)) {
    redirect('/login');
}

// 4. Dispatch Table (Table de Routage Centralisée)
$routes = [
    '/login'                   => [AuthController::class, 'login'],
    '/login/submit'            => [AuthController::class, 'authenticate'],
    '/logout'                  => [AuthController::class, 'logout'],

    // Dashboard & Home
    '/dashboard'               => [HomeController::class, 'index'],

    // Candidates / Students
    '/candidates'              => [StudentController::class, 'index'],
    '/candidates/create'       => [StudentController::class, 'create'],       
    '/candidates/createStudent'=> [StudentController::class, 'create'],
    '/candidates/storeStudent' => [StudentController::class, 'store'],
    '/candidates/edit'         => [StudentController::class, 'edit'],
    '/candidates/store'        => [StudentController::class, 'store'],      
    '/candidates/update'       => [StudentController::class, 'update'],
    '/candidates/archive'      => [StudentController::class, 'archive'],
    '/candidates/activate'     => [StudentController::class, 'activate'],
    '/candidates/delete'       => [StudentController::class, 'delete'],
    '/candidates/show'         => [ContratController::class, 'showContrats'],

    // Contrats (Routes standardisées)
    '/contrats'                => [ContratController::class, 'index'],
    '/contrats/create'         => [ContratController::class, 'create'],
    '/contrats/store'          => [ContratController::class, 'store'],
    '/contrats/edit'           => [ContratController::class, 'edit'],
    '/contrats/update'         => [ContratController::class, 'update'],
    '/contrats/delete'         => [ContratController::class, 'delete'],
    '/contrats/show' => [ContratController::class, 'show'],

    // Contrats (Routes Legacy pour compatibilité)
    '/candidates/contrats/create' => [ContratController::class, 'create'],
    '/candidates/contrats/store'  => [ContratController::class, 'store'],
    '/candidates/contrats/edit'   => [ContratController::class, 'edit'],
    '/candidates/contrats/update' => [ContratController::class, 'update'],
    '/candidates/contrats/delete' => [ContratController::class, 'delete'],
    '/candidates/contrats/print'  => [ContratController::class, 'print'],
    '/candidates/contrats/show' => [ContratController::class, 'show'],

    // Employés
    '/employes'                => [EmployeController::class, 'index'],
    '/employes/create'         => [EmployeController::class, 'create'],
    '/employes/store'          => [EmployeController::class, 'store'],
    '/employes/edit'           => [EmployeController::class, 'edit'],
    '/employes/update'         => [EmployeController::class, 'update'],
    '/employes/archive'        => [EmployeController::class, 'archive'],
    '/employes/active'         => [EmployeController::class, 'activate'],
    '/employes/delete'         => [EmployeController::class, 'delete'],

    // Véhicules
    '/vehicules'               => [VehiculeController::class, 'index'],
    '/vehicules/create'        => [VehiculeController::class, 'create'],
    '/vehicules/store'         => [VehiculeController::class, 'store'],
    '/vehicules/edit'          => [VehiculeController::class, 'edit'],
    '/vehicules/update'        => [VehiculeController::class, 'update'],
    '/vehicules/delete'        => [VehiculeController::class, 'delete'],

    // Paramètres (School)
    '/settings/school'        => ['SchoolController', 'index'],
    '/settings/school/update' => ['SchoolController', 'update'],

    '/payments/store' => [PaymentController::class, 'store'],
    '/payments/print'  => [PaymentController::class, 'print'],
    '/payments/update' => [PaymentController::class, 'update'],
    '/payments/delete' => [PaymentController::class, 'delete'],

    // Planning
    '/planning'         => [PlanningController::class, 'index'],
    '/planning/create' => [PlanningController::class, 'create'],
    '/planning/store'   => [PlanningController::class, 'store'],
    '/planning/delete'  => [PlanningController::class, 'delete'],
    '/planning/addParticipant'    => [PlanningController::class, 'addParticipant'],
    '/planning/removeParticipant' => [PlanningController::class, 'removeParticipant'],
    '/planning/updatePresence'    => [PlanningController::class, 'updatePresence'],
    '/planning/validate'          => [PlanningController::class, 'validate'],
    '/planning/edit'   => [PlanningController::class, 'edit'],
    '/planning/update' => [PlanningController::class, 'update'],

    //Examen 
    '/exams' => [ExamenController::class , 'index'] ,
    '/examens/form' => [ExamenController::class , 'form'] , 
    '/examens/create' => [ExamenController::class , 'create'] , 
    '/examens/store' => [ExamenController::class , 'store'] , 
    '/examens/edit' => [ExamenController::class , 'edit'] , 
    '/examens/update' => [ExamenController::class , 'update'] ,
    '/examens/delete' => [ExamenController::class , 'delete'] , 
    '/examens/resultat' => [ExamenController::class , 'resultat'],

    //Profil
    '/profile'          => [ProfileController::class, 'index'],
    '/profile/update'   => [ProfileController::class, 'update'],
    '/profile/password' => [ProfileController::class, 'password'] ,

    '/finances'                 => [FinanceController::class, 'index'],
'/finances/paiement/store'  => [FinanceController::class, 'storePaiement'],
'/finances/paiement/delete' => [FinanceController::class, 'deletePaiement'],
'/finances/depense/store'   => [FinanceController::class, 'storeDepense'],
'/finances/depense/update'  => [FinanceController::class, 'updateDepense'],
'/finances/depense/delete'  => [FinanceController::class, 'deleteDepense'],
'/finances/recu'            => [FinanceController::class, 'recu'],
'/settings'                   => [SettingsController::class, 'index'],
'/settings/school'            => [SettingsController::class, 'updateSchool'],
'/settings/categorie/store'   => [SettingsController::class, 'storeCategorie'],
'/settings/categorie/update'  => [SettingsController::class, 'updateCategorie'],
'/settings/categorie/delete'  => [SettingsController::class, 'deleteCategorie']

];

// 5. Exécution du Dispatcher
if (array_key_exists($route, $routes)) {
    [$controllerClass, $method] = $routes[$route];

    // Chargement dynamique du contrôleur si non encore inclus
    if ($controllerClass === 'SchoolController') {
        require_once __DIR__ . '/../app/Controllers/SchoolController.php';
    }

    $controller = new $controllerClass();
    $controller->$method();
} else {
    // Page 404 propre
    header("HTTP/1.0 404 Not Found");
    echo "<h1>404 Page Not Found</h1>";
    echo "<p>Route demandée non trouvée : " . htmlspecialchars($route) . "</p>";
}