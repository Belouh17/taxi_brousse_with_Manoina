<?php

namespace app\controllers;

use app\models\ReservationModel;
use app\utils\AuthSession;
use flight\Engine;

class ReservationController
{
	private Engine $app;
	private ReservationModel $reservations;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->reservations = new ReservationModel($app->db());
	}

	public function index(): void
	{
		$user = AuthSession::user();
		$ownerId = $user['role'] === 'utilisateur' ? (int) $user['id'] : null;
		$query = $this->app->request()->query->getData();
		$filters = [
			'q' => isset($query['q']) && is_string($query['q']) ? trim(substr($query['q'], 0, 100)) : '',
			'statut' => isset($query['statut']) && is_string($query['statut']) ? $query['statut'] : '',
			'date_debut' => isset($query['date_debut']) && is_string($query['date_debut']) ? $query['date_debut'] : '',
			'date_fin' => isset($query['date_fin']) && is_string($query['date_fin']) ? $query['date_fin'] : '',
		];
		$errors = [];
		if ($filters['statut'] !== '' && !in_array($filters['statut'], ['en_attente', 'payee', 'annulee'], true)) {
			$errors[] = 'Le statut sélectionné est invalide.';
			$filters['statut'] = '';
		}
		foreach (['date_debut', 'date_fin'] as $dateField) {
			if ($filters[$dateField] !== '' && !$this->isValidDate($filters[$dateField])) {
				$errors[] = 'Les dates de filtre doivent être valides.';
				$filters[$dateField] = '';
			}
		}
		if (
			$filters['date_debut'] !== ''
			&& $filters['date_fin'] !== ''
			&& $filters['date_debut'] > $filters['date_fin']
		) {
			$errors[] = 'La date de début doit précéder la date de fin.';
			$filters['date_debut'] = '';
			$filters['date_fin'] = '';
		}
		if ($errors !== []) {
			$this->app->response()->status(400);
		}

		$sort = isset($query['tri']) && is_string($query['tri'])
			&& in_array($query['tri'], ['date_reservation', 'date_depart', 'passager', 'statut', 'prix'], true)
			? $query['tri']
			: 'date_depart';
		$direction = isset($query['sens']) && is_string($query['sens']) && strtolower($query['sens']) === 'asc'
			? 'asc'
			: 'desc';
		$perPage = 25;
		$total = $this->reservations->countFiltered($ownerId, $filters);
		$pageCount = max(1, (int) ceil($total / $perPage));
		$page = isset($query['page']) && is_scalar($query['page'])
			? filter_var($query['page'], FILTER_VALIDATE_INT)
			: 1;
		$page = $page === false || $page < 1 ? 1 : min($page, $pageCount);
		$this->app->render('reservations/index', [
			'reservations' => $this->reservations->all(
				$ownerId,
				$filters,
				$sort,
				$direction,
				$perPage,
				($page - 1) * $perPage
			),
			'message' => $this->message(),
			'filters' => $filters,
			'sort' => $sort,
			'direction' => $direction,
			'page' => $page,
			'pageCount' => $pageCount,
			'total' => $total,
			'errors' => $errors,
			'queryParams' => array_filter([
				'q' => $filters['q'],
				'statut' => $filters['statut'],
				'date_debut' => $filters['date_debut'],
				'date_fin' => $filters['date_fin'],
				'tri' => $sort,
				'sens' => $direction,
			], static function ($value): bool {
				return $value !== '';
			}),
		]);
	}

	public function create(): void
	{
		$this->renderForm($this->emptyReservation(), [], 'create');
	}

	public function store(): void
	{
		[$data, $errors] = $this->validate($this->requestData());
		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderForm($data, $errors, 'create');
			return;
		}

		$data['utilisateur_id'] = (int) AuthSession::user()['id'];
		$this->reservations->create($data);
		$this->app->redirect('/reservations?message=created');
	}

	public function show(string $id): void
	{
		$reservation = $this->reservations->find((int) $id, $this->ownerId());
		if ($reservation === null) {
			$this->notFound();
			return;
		}

		$this->app->render('reservations/show', ['reservation' => $reservation]);
	}

	public function edit(string $id): void
	{
		$reservation = $this->reservations->find((int) $id);
		if ($reservation === null) {
			$this->notFound();
			return;
		}

		$this->renderForm($reservation, [], 'edit', (int) $id);
	}

	public function update(string $id): void
	{
		$reservationId = (int) $id;
		$current = $this->reservations->find($reservationId);
		if ($current === null) {
			$this->notFound();
			return;
		}

		[$data, $errors] = $this->validate($this->requestData(), $current);
		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderForm($data, $errors, 'edit', $reservationId);
			return;
		}

		$this->reservations->update($reservationId, $data);
		$this->app->redirect('/reservations?message=updated');
	}

	public function confirmDelete(string $id): void
	{
		$reservation = $this->reservations->find((int) $id, $this->ownerId());
		if ($reservation === null) {
			$this->notFound();
			return;
		}

		$this->app->render('reservations/delete', [
			'reservation' => $reservation,
			'blocked' => $this->reservations->hasPayments((int) $id),
		]);
	}

	public function delete(string $id): void
	{
		if ($this->reservations->find((int) $id, $this->ownerId()) === null) {
			$this->notFound();
			return;
		}
		if ($this->reservations->hasPayments((int) $id)) {
			$this->app->response()->status(409);
			$this->confirmDelete($id);
			return;
		}
		if (!$this->reservations->cancel((int) $id)) {
			$this->app->redirect('/reservations?message=already_cancelled');
			return;
		}

		$this->app->redirect('/reservations?message=cancelled');
	}

	private function validate(array $input, ?array $current = null): array
	{
		$data = $this->emptyReservation();
		foreach ($data as $field => $default) {
			if (isset($input[$field]) && is_scalar($input[$field])) {
				$data[$field] = trim((string) $input[$field]);
			}
		}
		$errors = [];
		$passagerId = filter_var($data['passager_id'], FILTER_VALIDATE_INT);
		if ($passagerId === false || $passagerId < 1 || !$this->reservations->passagerExists($passagerId)) {
			$errors['passager_id'] = 'Veuillez choisir un passager existant.';
		} else {
			$data['passager_id'] = $passagerId;
		}

		if (!in_array($data['statut'], ['en_attente', 'payee', 'annulee'], true)) {
			$errors['statut'] = 'Veuillez choisir un statut valide.';
		}

		$departureId = filter_var($data['depart_id'], FILTER_VALIDATE_INT);
		$departure = $departureId !== false && $departureId > 0
			? $this->reservations->departInfo($departureId)
			: null;
		if ($departure === null || ($departure['statut'] !== 'planifie' && (int) ($current['depart_id'] ?? 0) !== $departureId)) {
			$errors['depart_id'] = 'Veuillez choisir un départ planifié existant.';
		} else {
			$data['depart_id'] = $departureId;
		}

		$seat = filter_var($data['numero_place'], FILTER_VALIDATE_INT);
		if ($seat === false || $seat < 1 || ($departure !== null && $seat > (int) $departure['nb_places'])) {
			$errors['numero_place'] = 'Le numéro de place dépasse la capacité du véhicule.';
		} else {
			$data['numero_place'] = $seat;
		}

		$baggage = filter_var($data['poids_bagage_kg'], FILTER_VALIDATE_INT);
		if ($baggage === false || $baggage < 0) {
			$errors['poids_bagage_kg'] = 'Le poids du bagage doit être un entier positif ou nul.';
		} else {
			$data['poids_bagage_kg'] = $baggage;
		}

		if ($departure !== null && $seat !== false && $data['statut'] !== 'annulee') {
			$placeId = $current['reservation_place_id'] ?? null;
			$exceptPlaceId = $placeId === null ? null : (int) $placeId;
			if (!$this->reservations->seatIsAvailable($departureId, $seat, $exceptPlaceId)) {
				$errors['numero_place'] = 'Cette place est déjà réservée pour ce départ.';
			}
		}

		return [$data, $errors];
	}

	private function emptyReservation(): array
	{
		return [
			'passager_id' => '',
			'statut' => 'en_attente',
			'depart_id' => '',
			'numero_place' => '',
			'poids_bagage_kg' => '0',
		];
	}

	private function requestData(): array
	{
		return $this->app->request()->data->getData();
	}

	private function isValidDate(string $value): bool
	{
		if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
			return false;
		}
		$date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
		$errors = \DateTimeImmutable::getLastErrors();
		return $date !== false
			&& ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
			&& $date->format('Y-m-d') === $value;
	}

	private function renderForm(array $reservation, array $errors, string $mode, ?int $id = null): void
	{
		$currentDeparture = isset($reservation['depart_id']) && is_numeric($reservation['depart_id'])
			? (int) $reservation['depart_id']
			: null;
		$this->app->render('reservations/form', [
			'reservation' => $reservation,
			'passagers' => $this->reservations->passagers(),
			'departs' => $this->reservations->departs($currentDeparture),
			'errors' => $errors,
			'mode' => $mode,
			'action' => $mode === 'create' ? '/reservations' : '/reservations/' . $id . '/update',
		]);
	}

	private function message(): ?string
	{
		$messages = [
			'created' => 'La réservation a été ajoutée.',
			'updated' => 'La réservation a été modifiée.',
			'cancelled' => 'La réservation a été annulée; son historique est conservé.',
			'already_cancelled' => 'Cette réservation est déjà annulée.',
		];
		$query = $this->app->request()->query->getData();
		return isset($query['message']) && is_string($query['message']) && isset($messages[$query['message']])
			? $messages[$query['message']]
			: null;
	}

	private function notFound(): void
	{
		$this->app->response()->status(404);
		$this->app->render('reservations/not_found');
	}

	private function ownerId(): ?int
	{
		$user = AuthSession::user();
		return $user !== null && $user['role'] === 'utilisateur'
			? (int) $user['id']
			: null;
	}
}
