<?php

namespace app\controllers;

use app\models\PassagerModel;
use app\models\SecurityModel;
use app\utils\AuthSession;
use flight\Engine;

class CorbeilleController
{
	private Engine $app;
	private PassagerModel $passagers;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->passagers = new PassagerModel($app->db());
	}

	public function index(): void
	{
		$query = $this->app->request()->query->getData();
		$messages = [
			'restored' => 'Le passager a été restauré.',
			'deleted' => 'Le passager a été supprimé définitivement.',
			'blocked' => 'Ce passager est lié à des réservations et ne peut pas être supprimé définitivement.',
		];
		$messageCode = $query['message'] ?? null;
		$this->app->render('corbeille/index', [
			'passagers' => $this->passagers->deleted(),
			'message' => is_string($messageCode) ? ($messages[$messageCode] ?? null) : null,
			'user' => AuthSession::user(),
		]);
	}

	public function restore(string $id): void
	{
		$passagerId = (int) $id;
		if (!$this->passagers->restore($passagerId)) {
			$this->app->response()->status(404);
			$this->app->render('passagers/not_found');
			return;
		}

		$user = AuthSession::user();
		(new SecurityModel($this->app->db()))->audit(
			$user === null ? null : (int) $user['id'],
			'passager_restored',
			'passager',
			$passagerId,
			null
		);
		$this->app->redirect('/corbeille?message=restored');
	}

	public function confirmPermanentlyDelete(string $id): void
	{
		$passager = $this->passagers->findDeleted((int) $id);
		if ($passager === null) {
			$this->app->response()->status(404);
			$this->app->render('passagers/not_found');
			return;
		}

		$this->app->render('corbeille/delete', [
			'passager' => $passager,
			'blocked' => !$this->passagers->canPermanentlyDelete((int) $id),
		]);
	}

	public function permanentlyDelete(string $id): void
	{
		$passagerId = (int) $id;
		if (!$this->passagers->canPermanentlyDelete($passagerId)) {
			$this->app->response()->status(409);
			$this->app->redirect('/corbeille?message=blocked');
			return;
		}
		if (!$this->passagers->permanentlyDelete($passagerId)) {
			$this->app->response()->status(404);
			$this->app->render('passagers/not_found');
			return;
		}

		$user = AuthSession::user();
		(new SecurityModel($this->app->db()))->audit(
			$user === null ? null : (int) $user['id'],
			'passager_permanently_deleted',
			'passager',
			$passagerId,
			null
		);
		$this->app->redirect('/corbeille?message=deleted');
	}
}
