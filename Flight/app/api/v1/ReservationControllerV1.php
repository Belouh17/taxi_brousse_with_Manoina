<?php

namespace app\api\v1;

use app\models\ReservationModel;
use app\models\UtilisateurModel;
use app\utils\AuthSession;
use flight\Engine;

class ReservationControllerV1
{
	private Engine $app;
	private ReservationModel $reservations;
	private UtilisateurModel $users;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->reservations = new ReservationModel($app->db());
		$this->users = new UtilisateurModel($app->db());
	}

	public function lister(): void
	{
		$user = $this->authenticatedUser();
		if ($user === null) {
			return;
		}

		$ownerId = $user['role'] === 'utilisateur' ? (int) $user['id'] : null;
		$this->app->json($this->reservations->all($ownerId));
	}

	public function lire(string $id): void
	{
		$user = $this->authenticatedUser();
		if ($user === null) {
			return;
		}

		$ownerId = $user['role'] === 'utilisateur' ? (int) $user['id'] : null;
		$reservation = $this->reservations->find((int) $id, $ownerId);
		if ($reservation === null) {
			$this->app->json(['erreur' => 'Réservation introuvable'], 404);
			return;
		}

		$this->app->json($reservation);
	}

	private function authenticatedUser(): ?array
	{
		AuthSession::start();
		$user = AuthSession::user();
		if ($user === null) {
			$this->app->json(['erreur' => 'Authentification requise'], 401);
			return null;
		}

		$currentUser = $this->users->findActiveById((int) $user['id']);
		if ($currentUser === null) {
			AuthSession::logout();
			$this->app->json(['erreur' => 'Authentification requise'], 401);
			return null;
		}

		AuthSession::refreshUser($currentUser);
		return AuthSession::user();
	}
}
