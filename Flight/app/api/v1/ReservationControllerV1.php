<?php

namespace app\api\v1;

use app\api\Reponse;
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
		Reponse::ok($this->app, $this->reservations->all($ownerId));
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
			Reponse::erreur($this->app, 'Réservation introuvable', 404);
			return;
		}

		Reponse::ok($this->app, $reservation);
	}

	private function authenticatedUser(): ?array
	{
		AuthSession::start();
		$user = AuthSession::user();
		if ($user === null) {
			Reponse::erreur($this->app, 'Authentification requise', 401);
			return null;
		}

		$currentUser = $this->users->findActiveById((int) $user['id']);
		if ($currentUser === null) {
			AuthSession::logout();
			Reponse::erreur($this->app, 'Authentification requise', 401);
			return null;
		}

		AuthSession::refreshUser($currentUser);
		return AuthSession::user();
	}
}
