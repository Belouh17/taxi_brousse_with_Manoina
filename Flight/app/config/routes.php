<?php

use app\controllers\ChauffeurController;
use app\controllers\FraisPlacementController;
use app\controllers\ReservationController;
use app\controllers\VoitureController;
use app\controllers\ApiExampleController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {

	$router->get('/', function() use ($app) {
		$app->render('welcome', [ 'message' => 'You are gonna do great things!' ]);
	});

	$router->get('/hello-world/@name', function($name) {
		echo '<h1>Hello world! Oh hey '.$name.'!</h1>';
	});

	$router->get('/chauffeurs', [ ChauffeurController::class, 'index' ]);
	$router->get('/chauffeurs/create', [ ChauffeurController::class, 'create' ]);
	$router->post('/chauffeurs', [ ChauffeurController::class, 'store' ]);
	$router->get('/chauffeurs/@id:[0-9]+', [ ChauffeurController::class, 'show' ]);
	$router->get('/chauffeurs/@id:[0-9]+/edit', [ ChauffeurController::class, 'edit' ]);
	$router->post('/chauffeurs/@id:[0-9]+/update', [ ChauffeurController::class, 'update' ]);
	$router->get('/chauffeurs/@id:[0-9]+/delete', [ ChauffeurController::class, 'confirmDelete' ]);
	$router->post('/chauffeurs/@id:[0-9]+/delete', [ ChauffeurController::class, 'delete' ]);

	$router->get('/voitures', [ VoitureController::class, 'index' ]);
	$router->get('/voitures/create', [ VoitureController::class, 'create' ]);
	$router->post('/voitures', [ VoitureController::class, 'store' ]);
	$router->get('/voitures/@id:[0-9]+', [ VoitureController::class, 'show' ]);
	$router->get('/voitures/@id:[0-9]+/edit', [ VoitureController::class, 'edit' ]);
	$router->post('/voitures/@id:[0-9]+/update', [ VoitureController::class, 'update' ]);
	$router->get('/voitures/@id:[0-9]+/delete', [ VoitureController::class, 'confirmDelete' ]);
	$router->post('/voitures/@id:[0-9]+/delete', [ VoitureController::class, 'delete' ]);

	$router->get('/reservations', [ ReservationController::class, 'index' ]);
	$router->get('/reservations/create', [ ReservationController::class, 'create' ]);
	$router->post('/reservations', [ ReservationController::class, 'store' ]);
	$router->get('/reservations/@id:[0-9]+', [ ReservationController::class, 'show' ]);
	$router->get('/reservations/@id:[0-9]+/edit', [ ReservationController::class, 'edit' ]);
	$router->post('/reservations/@id:[0-9]+/update', [ ReservationController::class, 'update' ]);
	$router->get('/reservations/@id:[0-9]+/delete', [ ReservationController::class, 'confirmDelete' ]);
	$router->post('/reservations/@id:[0-9]+/delete', [ ReservationController::class, 'delete' ]);

	$router->get('/frais', [ FraisPlacementController::class, 'index' ]);
	$router->get('/frais/create', [ FraisPlacementController::class, 'create' ]);
	$router->post('/frais', [ FraisPlacementController::class, 'store' ]);
	$router->get('/frais/@id:[0-9]+', [ FraisPlacementController::class, 'show' ]);
	$router->get('/frais/@id:[0-9]+/edit', [ FraisPlacementController::class, 'edit' ]);
	$router->post('/frais/@id:[0-9]+/update', [ FraisPlacementController::class, 'update' ]);
	$router->get('/frais/@id:[0-9]+/delete', [ FraisPlacementController::class, 'confirmDelete' ]);
	$router->post('/frais/@id:[0-9]+/delete', [ FraisPlacementController::class, 'delete' ]);

	$router->group('/api', function() use ($router) {
		$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
		$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
		$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);
	});
	
}, [ SecurityHeadersMiddleware::class ]);
