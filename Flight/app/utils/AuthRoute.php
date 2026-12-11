<?php

namespace app\utils;

use app\models\UtilisateurModel;
use flight\Engine;

class AuthRoute
{
	public static function dispatch(Engine $app, string $controllerClass, string $method, ?array $roles = null): callable
	{
		return static function (...$params) use ($app, $controllerClass, $method, $roles): bool {
			AuthSession::start();

			if ($app->request()->method === 'POST') {
				$input = $app->request()->data->getData();
				if (!AuthSession::isCsrfValid($input['_csrf'] ?? null)) {
					$app->response()->status(419);
					$app->render('errors/csrf');
					return false;
				}
			}

			$user = AuthSession::user();
			if ($user !== null) {
				$currentUser = (new UtilisateurModel($app->db()))->findActiveById((int) $user['id']);
				if ($currentUser === null) {
					AuthSession::logout();
					$user = null;
				} else {
					AuthSession::refreshUser($currentUser);
					$user = AuthSession::user();
				}
			}

			if ($roles !== null && $user === null) {
				$app->redirect('/connexion');
				return false;
			}
			if ($roles !== null && !in_array($user['role'], $roles, true)) {
				$app->response()->status(403);
				$app->render('errors/forbidden');
				return false;
			}

			$controller = new $controllerClass($app);
			$controller->{$method}(...$params);
			return false;
		};
	}
}
