<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\ReservationModel;
use app\models\SecurityModel;
use app\models\StatusHistoryModel;
use app\models\UtilisateurModel;
use app\utils\AuthSession;
use flight\Engine;

class ReservationControllerV1
{
	private Engine $app;
	private ReservationModel $reservations;
	private SecurityModel $security;
	private StatusHistoryModel $statusHistory;
	private UtilisateurModel $users;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->reservations = new ReservationModel($app->db());
		$this->security = new SecurityModel($app->db());
		$this->statusHistory = new StatusHistoryModel($app->db());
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
		$data = $this->donneesReservation($input);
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
		$data = $this->donneesReservation($input, $current);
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

	private function donneesReservation(array $input, ?array $current = null): ?array
	{
		$passagerId = $this->entier($input['passager_id'] ?? null);
		if ($passagerId === null || $passagerId < 1 || !$this->reservations->passagerExists($passagerId)) {
			return $this->erreurDonnees('passager_id : passager existant attendu');
		}

		$statut = $input['statut'] ?? null;
		if (!is_string($statut) || !in_array($statut, ['en_attente', 'payee', 'annulee'], true)) {
			return $this->erreurDonnees('statut : valeur invalide');
		}
		if (
			$current !== null
			&& $statut !== (string) $current['status']
			&& !$this->statusHistory->allowedTransition((string) $current['status'], $statut)
		) {
			return $this->erreurDonnees('statut : transition non autorisée');
		}

		$lines = $input['lines'] ?? null;
		if (!is_array($lines) || $lines === []) {
			return $this->erreurDonnees('lines : au moins une ligne est requise');
		}

		$normalizedLines = [];
		$selectedSeats = [];
		foreach ($lines as $line) {
			if (!is_array($line)) {
				return $this->erreurDonnees('lines : format invalide');
			}
			$departureId = $this->entier($line['depart_id'] ?? null);
			$seatNumber = $this->entier($line['numero_place'] ?? null);
			$baggageWeight = $this->entier($line['poids_bagage_kg'] ?? 0);
			if ($departureId === null || $departureId < 1 || $seatNumber === null || $seatNumber < 1
				|| $baggageWeight === null || $baggageWeight < 0) {
				return $this->erreurDonnees('lines : départ, place ou poids invalide');
			}

			$departure = $this->reservations->departInfo($departureId);
			if ($departure === null || ($current === null && $departure['statut'] !== 'planifie')) {
				return $this->erreurDonnees('lines : départ planifié inexistant');
			}
			if ($seatNumber > (int) $departure['nb_places']) {
				return $this->erreurDonnees('lines : numéro de place supérieur à la capacité');
			}

			$seatKey = $departureId . ':' . $seatNumber;
			if (isset($selectedSeats[$seatKey])) {
				return $this->erreurDonnees('lines : place répétée dans la réservation');
			}
			$selectedSeats[$seatKey] = true;

			$exceptPlaceId = null;
			foreach ($current['lines'] ?? [] as $currentLine) {
				if ((int) $currentLine['depart_id'] === $departureId
					&& (int) $currentLine['numero_place'] === $seatNumber) {
					$exceptPlaceId = (int) $currentLine['reservation_place_id'];
					break;
				}
			}
			if (
				$statut !== 'annulee'
				&& !$this->reservations->seatIsAvailable($departureId, $seatNumber, $exceptPlaceId)
			) {
				return $this->erreurDonnees('lines : place déjà réservée');
			}

			$normalizedLines[] = [
				'depart_id' => $departureId,
				'numero_place' => $seatNumber,
				'poids_bagage_kg' => $baggageWeight,
			];
		}

		return [
			'passager_id' => $passagerId,
			'statut' => $statut,
			'lines' => $normalizedLines,
		];
	}

	private function entier($value): ?int
	{
		if (!is_int($value) && !is_string($value)) {
			return null;
		}
		$integer = filter_var($value, FILTER_VALIDATE_INT);
		return $integer === false ? null : (int) $integer;
	}

	private function erreurDonnees(string $message): ?array
	{
		Reponse::erreur($this->app, $message, 400);
		return null;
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
