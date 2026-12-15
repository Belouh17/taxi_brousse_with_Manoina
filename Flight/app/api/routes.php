<?php

use app\api\Reponse;
use app\api\v1\ReservationControllerV1;
use flight\net\Router;

/**
 * @var Router $router
 * @var \flight\Engine $app
 */
$router->group('/api/v1', static function (Router $router) use ($app): void {
	$router->post('/reservations', static function () use ($app): bool {
		(new ReservationControllerV1($app))->creer();
		return false;
	});

	$router->get('/reservations', static function () use ($app): bool {
		(new ReservationControllerV1($app))->lister();
		return false;
	});

	$router->get('/reservations/@id:[0-9]+', static function (string $id) use ($app): bool {
		(new ReservationControllerV1($app))->lire($id);
		return false;
	});

	$router->put('/reservations/@id:[0-9]+', static function (string $id) use ($app): bool {
		(new ReservationControllerV1($app))->modifier($id);
		return false;
	});

	$router->delete('/reservations/@id:[0-9]+', static function (string $id) use ($app): bool {
		(new ReservationControllerV1($app))->supprimer($id);
		return false;
	});
});

$app->map('notFound', static function () use ($app): void {
	if (str_starts_with($app->request()->url, '/api')) {
		Reponse::erreur($app, 'Route introuvable', 404);
		return;
	}

	$app->_notFound();
});
