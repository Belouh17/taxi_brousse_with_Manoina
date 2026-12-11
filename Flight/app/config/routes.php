<?php

use app\controllers\AuthController;
use app\controllers\CalendrierController;
use app\controllers\ChauffeurController;
use app\controllers\CorbeilleController;
use app\controllers\FraisPlacementController;
use app\controllers\HomeController;
use app\controllers\PassagerController;
use app\controllers\ReservationController;
use app\controllers\SecurityAuthController;
use app\controllers\AdminJournalController;
use app\controllers\AdminUtilisateurController;
use app\controllers\TypeVehiculeController;
use app\controllers\VoitureController;
use app\middlewares\SecurityHeadersMiddleware;
use app\utils\AuthRoute;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */
$roles = ['utilisateur', 'gestionnaire', 'administrateur'];
$managers = ['gestionnaire', 'administrateur'];
$administrators = ['administrateur'];
$route = static function (string $controller, string $method, ?array $allowedRoles = null) use ($app): callable {
	return AuthRoute::dispatch($app, $controller, $method, $allowedRoles);
};

$router->group('', function (Router $router) use ($route, $roles, $managers, $administrators) {
	$router->get('/', $route(HomeController::class, 'index'));
	$router->get('/accueil', $route(HomeController::class, 'index'));
	$router->get('/calendrier', $route(CalendrierController::class, 'index'));

	$router->get('/inscription', $route(AuthController::class, 'registerForm'));
	$router->post('/inscription', $route(AuthController::class, 'register'));
	$router->get('/connexion', $route(AuthController::class, 'loginForm'));
	$router->post('/connexion', $route(AuthController::class, 'login'));
	$router->post('/deconnexion', $route(AuthController::class, 'logout', $roles));
	$router->get('/profil', $route(AuthController::class, 'profileForm', $roles));
	$router->post('/profil', $route(AuthController::class, 'updateProfile', $roles));
	$router->get('/mot-de-passe-oublie', $route(SecurityAuthController::class, 'forgotForm'));
	$router->post('/mot-de-passe-oublie', $route(SecurityAuthController::class, 'forgot'));
	$router->get('/reinitialiser-mot-de-passe/@token', $route(SecurityAuthController::class, 'resetForm'));
	$router->post('/reinitialiser-mot-de-passe/@token', $route(SecurityAuthController::class, 'reset'));
	$router->get('/verifier-email/@token', $route(SecurityAuthController::class, 'verify'));
	$router->post('/profil/renvoyer-verification', $route(SecurityAuthController::class, 'resendVerification', $roles));
	$router->get('/admin/journal', $route(AdminJournalController::class, 'index', $administrators));
	$router->get('/admin/utilisateurs', $route(AdminUtilisateurController::class, 'index', $administrators));
	$router->post('/admin/utilisateurs/@id:[0-9]+/role', $route(AdminUtilisateurController::class, 'updateRole', $administrators));

	$router->get('/passagers', $route(PassagerController::class, 'index', $roles));
	$router->get('/passagers/create', $route(PassagerController::class, 'create', $roles));
	$router->post('/passagers', $route(PassagerController::class, 'store', $roles));
	$router->get('/passagers/@id:[0-9]+', $route(PassagerController::class, 'show', $roles));
	$router->get('/passagers/@id:[0-9]+/edit', $route(PassagerController::class, 'edit', $roles));
	$router->post('/passagers/@id:[0-9]+/update', $route(PassagerController::class, 'update', $roles));
	$router->get('/passagers/@id:[0-9]+/delete', $route(PassagerController::class, 'confirmDelete', $managers));
	$router->post('/passagers/@id:[0-9]+/delete', $route(PassagerController::class, 'delete', $managers));
	$router->get('/corbeille', $route(CorbeilleController::class, 'index', $roles));
	$router->post('/corbeille/@id:[0-9]+/restaurer', $route(CorbeilleController::class, 'restore', $managers));
	$router->get('/corbeille/@id:[0-9]+/supprimer-definitivement', $route(CorbeilleController::class, 'confirmPermanentlyDelete', $administrators));
	$router->post('/corbeille/@id:[0-9]+/supprimer-definitivement', $route(CorbeilleController::class, 'permanentlyDelete', $administrators));

	$router->get('/chauffeurs', $route(ChauffeurController::class, 'index', $managers));
	$router->get('/chauffeurs/create', $route(ChauffeurController::class, 'create', $managers));
	$router->post('/chauffeurs', $route(ChauffeurController::class, 'store', $managers));
	$router->get('/chauffeurs/@id:[0-9]+', $route(ChauffeurController::class, 'show', $managers));
	$router->get('/chauffeurs/@id:[0-9]+/edit', $route(ChauffeurController::class, 'edit', $managers));
	$router->post('/chauffeurs/@id:[0-9]+/update', $route(ChauffeurController::class, 'update', $managers));
	$router->get('/chauffeurs/@id:[0-9]+/delete', $route(ChauffeurController::class, 'confirmDelete', $administrators));
	$router->post('/chauffeurs/@id:[0-9]+/delete', $route(ChauffeurController::class, 'delete', $administrators));

	$router->get('/voitures', $route(VoitureController::class, 'index', $managers));
	$router->get('/voitures/create', $route(VoitureController::class, 'create', $managers));
	$router->post('/voitures', $route(VoitureController::class, 'store', $managers));
	$router->get('/voitures/@id:[0-9]+', $route(VoitureController::class, 'show', $managers));
	$router->get('/voitures/@id:[0-9]+/edit', $route(VoitureController::class, 'edit', $managers));
	$router->post('/voitures/@id:[0-9]+/update', $route(VoitureController::class, 'update', $managers));
	$router->get('/voitures/@id:[0-9]+/delete', $route(VoitureController::class, 'confirmDelete', $administrators));
	$router->post('/voitures/@id:[0-9]+/delete', $route(VoitureController::class, 'delete', $administrators));

	$router->get('/types-vehicules', $route(TypeVehiculeController::class, 'index', $managers));
	$router->get('/types-vehicules/create', $route(TypeVehiculeController::class, 'create', $managers));
	$router->post('/types-vehicules', $route(TypeVehiculeController::class, 'store', $managers));
	$router->get('/types-vehicules/@id:[0-9]+/edit', $route(TypeVehiculeController::class, 'edit', $managers));
	$router->post('/types-vehicules/@id:[0-9]+/update', $route(TypeVehiculeController::class, 'update', $managers));
	$router->get('/types-vehicules/@id:[0-9]+/delete', $route(TypeVehiculeController::class, 'confirmDelete', $administrators));
	$router->post('/types-vehicules/@id:[0-9]+/delete', $route(TypeVehiculeController::class, 'delete', $administrators));

	$router->get('/reservations', $route(ReservationController::class, 'index', $roles));
	$router->get('/reservations/create', $route(ReservationController::class, 'create', $roles));
	$router->post('/reservations', $route(ReservationController::class, 'store', $roles));
	$router->get('/reservations/@id:[0-9]+', $route(ReservationController::class, 'show', $roles));
	$router->get('/reservations/@id:[0-9]+/edit', $route(ReservationController::class, 'edit', $managers));
	$router->post('/reservations/@id:[0-9]+/update', $route(ReservationController::class, 'update', $managers));
	$router->get('/reservations/@id:[0-9]+/delete', $route(ReservationController::class, 'confirmDelete', $roles));
	$router->post('/reservations/@id:[0-9]+/delete', $route(ReservationController::class, 'delete', $roles));

	$router->get('/frais', $route(FraisPlacementController::class, 'index', $managers));
	$router->get('/frais/create', $route(FraisPlacementController::class, 'create', $managers));
	$router->post('/frais', $route(FraisPlacementController::class, 'store', $managers));
	$router->get('/frais/@id:[0-9]+', $route(FraisPlacementController::class, 'show', $managers));
	$router->get('/frais/@id:[0-9]+/edit', $route(FraisPlacementController::class, 'edit', $managers));
	$router->post('/frais/@id:[0-9]+/update', $route(FraisPlacementController::class, 'update', $managers));
	$router->get('/frais/@id:[0-9]+/delete', $route(FraisPlacementController::class, 'confirmDelete', $administrators));
	$router->post('/frais/@id:[0-9]+/delete', $route(FraisPlacementController::class, 'delete', $administrators));

	$router->get('/hello-world/@name', function ($name) {
		echo '<h1>Hello world! Oh hey ' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '!</h1>';
	});
}, [SecurityHeadersMiddleware::class]);
