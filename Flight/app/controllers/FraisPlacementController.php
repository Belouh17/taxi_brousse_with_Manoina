<?php

namespace app\controllers;

use app\models\FraisPlacementModel;
use app\models\ReservationModel;
use flight\Engine;

class FraisPlacementController
{
	private Engine $app;
	private FraisPlacementModel $frais;
	private ReservationModel $reservations;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->frais = new FraisPlacementModel($app->db());
		$this->reservations = new ReservationModel($app->db());
	}

	public function index(): void
	{
		$this->app->render('frais/index', [
			'frais' => $this->frais->all(),
			'message' => $this->message(),
		]);
	}

	public function create(): void
	{
		$this->renderForm($this->emptyFrais(), [], 'create');
	}

	public function store(): void
	{
		[$data, $errors] = $this->validate($this->requestData());
		if (!isset($errors['frais_id']) && $this->frais->idExists($data['frais_id'])) {
			$errors['frais_id'] = 'Cet identifiant est déjà utilisé.';
		}

		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderForm($data, $errors, 'create');
			return;
		}

		$this->frais->create($data);
		$this->app->redirect('/frais?message=created');
	}

	public function show(string $id): void
	{
		$frais = $this->frais->find((int) $id);
		if ($frais === null) {
			$this->notFound();
			return;
		}

		$this->app->render('frais/show', ['frais' => $frais]);
	}

	public function edit(string $id): void
	{
		$frais = $this->frais->find((int) $id);
		if ($frais === null) {
			$this->notFound();
			return;
		}

		$this->renderForm($frais, [], 'edit', (int) $id);
	}

	public function update(string $id): void
	{
		$fraisId = (int) $id;
		$frais = $this->frais->find($fraisId);
		if ($frais === null) {
			$this->notFound();
			return;
		}

		[$data, $errors] = $this->validate($this->requestData(), false);
		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderForm($data, $errors, 'edit', $fraisId);
			return;
		}

		$this->frais->update($fraisId, $data);
		$this->app->redirect('/frais?message=updated');
	}

	public function confirmDelete(string $id): void
	{
		$frais = $this->frais->find((int) $id);
		if ($frais === null) {
			$this->notFound();
			return;
		}

		$this->app->render('frais/delete', ['frais' => $frais]);
	}

	public function delete(string $id): void
	{
		if (!$this->frais->delete((int) $id)) {
			$this->notFound();
			return;
		}

		$this->app->redirect('/frais?message=deleted');
	}

	private function validate(array $input, bool $creating = true): array
	{
		$data = $this->emptyFrais();
		foreach ($data as $field => $default) {
			if (isset($input[$field]) && is_scalar($input[$field])) {
				$data[$field] = trim((string) $input[$field]);
			}
		}

		$errors = [];
		if ($creating) {
			$id = filter_var($data['frais_id'], FILTER_VALIDATE_INT);
			if ($id === false || $id < 1) {
				$errors['frais_id'] = 'L’identifiant doit être un entier positif.';
			} else {
				$data['frais_id'] = $id;
			}
		}

		$reservationId = $data['reservation_id'] === '' ? null : filter_var($data['reservation_id'], FILTER_VALIDATE_INT);
		if ($reservationId === false || ($reservationId !== null && ($reservationId < 1 || $this->reservations->find($reservationId) === null))) {
			$errors['reservation_id'] = 'Veuillez choisir une réservation existante ou laisser ce champ vide.';
		} else {
			$data['reservation_id'] = $reservationId;
		}

		if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $data['montant'])) {
			$errors['montant'] = 'Le montant doit être positif et respecter le format DECIMAL(10, 2).';
		} else {
			$data['montant'] = number_format((float) $data['montant'], 2, '.', '');
		}

		$date = \DateTime::createFromFormat('!Y-m-d', $data['date_frais']);
		if ($date === false || $date->format('Y-m-d') !== $data['date_frais']) {
			$errors['date_frais'] = 'La date des frais est obligatoire et doit être valide.';
		}

		return [$data, $errors];
	}

	private function emptyFrais(): array
	{
		return [
			'frais_id' => '',
			'reservation_id' => '',
			'montant' => '',
			'date_frais' => '',
		];
	}

	private function requestData(): array
	{
		return $this->app->request()->data->getData();
	}

	private function renderForm(array $frais, array $errors, string $mode, ?int $id = null): void
	{
		$this->app->render('frais/form', [
			'frais' => $frais,
			'reservations' => $this->reservations->all(),
			'errors' => $errors,
			'mode' => $mode,
			'action' => $mode === 'create' ? '/frais' : '/frais/' . $id . '/update',
		]);
	}

	private function message(): ?string
	{
		$messages = [
			'created' => 'Les frais ont été ajoutés.',
			'updated' => 'Les frais ont été modifiés.',
			'deleted' => 'Les frais ont été supprimés.',
		];
		$query = $this->app->request()->query->getData();
		return isset($query['message']) && is_string($query['message']) && isset($messages[$query['message']])
			? $messages[$query['message']]
			: null;
	}

	private function notFound(): void
	{
		$this->app->response()->status(404);
		$this->app->render('frais/not_found');
	}
}
