<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\ReservationModel;
use app\models\SecurityModel;
use app\models\UtilisateurModel;
use app\utils\AuthSession;
use flight\Engine;

class ReservationControllerV1
{
	private Engine $app;
	private ReservationModel $reservations;
	private SecurityModel $security;
	private UtilisateurModel $users;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->reservations = new ReservationModel($app->db());
		$this->security = new SecurityModel($app->db());
		$this->users = new UtilisateurModel($app->db());
	}

	public function creer(): void
	{
		$user = $this->authenticatedUser();
		if ($user === null || !$this->csrfValide()) {
			return;
		}
		if ($user['role'] === 'utilisateur' && empty($user['email_verified_at'])) {
			Reponse::erreur($this->app, 'Vérification de l’adresse e-mail requise', 403);
			return;
		}

		$input = $this->corpsJson();
		if ($input === null) {
			return;
		}
		$data = $this->validerDonneesApi($input);
		if ($data === null) {
			return;
		}

		$data['utilisateur_id'] = (int) $user['id'];
		$data['submission_key'] = bin2hex(random_bytes(32));
		$id = $this->reservations->create($data);
		$this->app->response()->header('Location', '/api/v1/reservations/' . $id);
		Reponse::ok($this->app, $this->reservationCreee($id, $user), 201);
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

	public function modifier(string $id): void
	{
		$user = $this->authenticatedUser();
		if ($user === null || !$this->csrfValide()) {
			return;
		}

		$reservationId = (int) $id;
		$current = $this->reservations->find($reservationId, $this->ownerId($user));
		if ($current === null) {
			Reponse::erreur($this->app, 'Réservation introuvable', 404);
			return;
		}

		$input = $this->corpsJson();
		if ($input === null) {
			return;
		}
		$data = $this->validerDonneesApi($input, $current);
		if ($data === null) {
			return;
		}

		$this->reservations->update($reservationId, $data, (int) $user['id']);
		$updated = $this->reservations->find($reservationId, $this->ownerId($user));
		if ($updated === null) {
			throw new \RuntimeException('The updated reservation could not be loaded.');
		}
		Reponse::ok($this->app, $updated);
	}

	public function supprimer(string $id): void
	{
		$user = $this->authenticatedUser();
		if ($user === null || !$this->csrfValide()) {
			return;
		}

		$reservationId = (int) $id;
		$current = $this->reservations->find($reservationId, $this->ownerId($user));
		if ($current === null) {
			Reponse::erreur($this->app, 'Réservation introuvable', 404);
			return;
		}
		if ($this->reservations->hasPayments($reservationId)) {
			Reponse::erreur($this->app, 'Une réservation avec paiement ne peut pas être annulée', 409);
			return;
		}
		if ($current['status'] !== 'annulee') {
			if (!$this->reservations->cancel($reservationId, (int) $user['id'])) {
				Reponse::erreur($this->app, 'Réservation introuvable', 404);
				return;
			}
			$this->security->audit(
				(int) $user['id'],
				'reservation_cancelled',
				'reservation',
				$reservationId,
				null
			);
		}

		$this->app->response()->clearBody();
		$this->app->response()->status(204);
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

	private function csrfValide(): bool
	{
		if (AuthSession::isCsrfValid($this->app->request()->getHeader('X-CSRF-Token'))) {
			return true;
		}

		Reponse::erreur($this->app, 'Jeton CSRF invalide', 403);
		return false;
	}

	private function corpsJson(): ?array
	{
		$body = $this->app->request()->getBody();
		$object = json_decode($body);
		$data = json_decode($body, true);
		if (!$object instanceof \stdClass || !is_array($data)) {
			Reponse::erreur($this->app, 'Corps JSON invalide', 400);
			return null;
		}

		return $data;
	}

	private function validerDonneesApi(array $input, ?array $current = null): ?array
	{
		[$data, $errors] = $this->reservations->valider($input, $current);
		if ($errors !== []) {
			$field = (string) array_key_first($errors);
			Reponse::erreur($this->app, $field . ' : ' . $errors[$field], 400);
			return null;
		}

		return $data;
	}

	private function reservationCreee(int $id, array $user): array
	{
		$reservation = $this->reservations->find($id, $this->ownerId($user));
		if ($reservation === null) {
			throw new \RuntimeException('The created reservation could not be loaded.');
		}

		return $reservation;
	}

	private function ownerId(array $user): ?int
	{
		return $user['role'] === 'utilisateur' ? (int) $user['id'] : null;
	}
}
