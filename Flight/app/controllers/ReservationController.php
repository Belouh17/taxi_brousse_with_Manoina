<?php

namespace app\controllers;

use app\models\ChauffeurModel;
use app\models\ReservationModel;
use app\models\VoitureModel;
use flight\Engine;

class ReservationController
{
	private Engine $app;
	private ReservationModel $reservations;
	private ChauffeurModel $chauffeurs;
	private VoitureModel $voitures;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->reservations = new ReservationModel($app->db());
		$this->chauffeurs = new ChauffeurModel($app->db());
		$this->voitures = new VoitureModel($app->db());
	}

	public function index(): void
	{
		$this->app->render('reservations/index', [
			'reservations' => $this->reservations->all(),
			'message' => $this->message(),
		]);
	}

	public function create(): void
	{
		$this->renderForm($this->emptyReservation(), [], 'create');
	}

	public function store(): void
	{
		[$data, $errors] = $this->validate($this->requestData());
		if (!isset($errors['reservation_id']) && $this->reservations->idExists($data['reservation_id'])) {
			$errors['reservation_id'] = 'Cet identifiant est déjà utilisé.';
		}

		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderForm($data, $errors, 'create');
			return;
		}

		$this->reservations->create($data);
		$this->app->redirect('/reservations?message=created');
	}

	public function show(string $id): void
	{
		$reservation = $this->reservations->find((int) $id);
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
		$reservation = $this->reservations->find($reservationId);
		if ($reservation === null) {
			$this->notFound();
			return;
		}

		[$data, $errors] = $this->validate($this->requestData(), false);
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
		$reservation = $this->reservations->find((int) $id);
		if ($reservation === null) {
			$this->notFound();
			return;
		}

		$this->app->render('reservations/delete', [
			'reservation' => $reservation,
			'blocked' => $this->reservations->hasFees((int) $id),
		]);
	}

	public function delete(string $id): void
	{
		if ($this->reservations->hasFees((int) $id)) {
			$this->app->response()->status(409);
			$this->confirmDelete($id);
			return;
		}
		if (!$this->reservations->delete((int) $id)) {
			$this->notFound();
			return;
		}

		$this->app->redirect('/reservations?message=deleted');
	}

	private function validate(array $input, bool $creating = true): array
	{
		$data = $this->emptyReservation();
		foreach ($data as $field => $default) {
			if (isset($input[$field]) && is_scalar($input[$field])) {
				$data[$field] = trim((string) $input[$field]);
			}
		}

		$errors = [];
		if ($creating) {
			$id = filter_var($data['reservation_id'], FILTER_VALIDATE_INT);
			if ($id === false || $id < 1) {
				$errors['reservation_id'] = 'L’identifiant doit être un entier positif.';
			} else {
				$data['reservation_id'] = $id;
			}
		}

		foreach (['chauffeur_id' => $this->chauffeurs, 'voiture_id' => $this->voitures] as $field => $model) {
			$value = $data[$field] === '' ? null : filter_var($data[$field], FILTER_VALIDATE_INT);
			if ($value === false || ($value !== null && ($value < 1 || $model->find($value) === null))) {
				$errors[$field] = 'Veuillez choisir une valeur existante ou laisser ce champ vide.';
			} else {
				$data[$field] = $value;
			}
		}

		$date = \DateTime::createFromFormat('!Y-m-d', $data['reservation_date']);
		if ($date === false || $date->format('Y-m-d') !== $data['reservation_date']) {
			$errors['reservation_date'] = 'La date de réservation est obligatoire et doit être valide.';
		}

		$seat = filter_var($data['numero_place'], FILTER_VALIDATE_INT);
		if ($seat === false || $seat < 1) {
			$errors['numero_place'] = 'Le numéro de place doit être un entier positif.';
		} else {
			$data['numero_place'] = $seat;
		}

		return [$data, $errors];
	}

	private function emptyReservation(): array
	{
		return [
			'reservation_id' => '',
			'chauffeur_id' => '',
			'voiture_id' => '',
			'reservation_date' => '',
			'numero_place' => '',
		];
	}

	private function requestData(): array
	{
		return $this->app->request()->data->getData();
	}

	private function renderForm(array $reservation, array $errors, string $mode, ?int $id = null): void
	{
		$this->app->render('reservations/form', [
			'reservation' => $reservation,
			'chauffeurs' => $this->chauffeurs->all(),
			'voitures' => $this->voitures->all(),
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
			'deleted' => 'La réservation a été supprimée.',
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
}
