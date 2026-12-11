<?php

namespace app\controllers;

use app\models\VoitureModel;
use flight\Engine;

class VoitureController
{
	private Engine $app;
	private VoitureModel $voitures;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->voitures = new VoitureModel($app->db());
	}

	public function index(): void
	{
		$this->app->render('voitures/index', [
			'voitures' => $this->voitures->all(),
			'message' => $this->message(),
		]);
	}

	public function create(): void
	{
		$this->renderForm($this->emptyVoiture(), [], 'create');
	}

	public function store(): void
	{
		[$data, $errors] = $this->validate($this->requestData());
		if (!isset($errors['license_plate']) && $this->voitures->licensePlateExists($data['license_plate'])) {
			$errors['license_plate'] = 'Cette plaque est déjà utilisée.';
		}

		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderForm($data, $errors, 'create');
			return;
		}

		$this->voitures->create($data);
		$this->app->redirect('/voitures?message=created');
	}

	public function show(string $id): void
	{
		$voiture = $this->voitures->find((int) $id);
		if ($voiture === null) {
			$this->notFound();
			return;
		}

		$this->app->render('voitures/show', ['voiture' => $voiture]);
	}

	public function edit(string $id): void
	{
		$voiture = $this->voitures->find((int) $id);
		if ($voiture === null) {
			$this->notFound();
			return;
		}

		$this->renderForm($voiture, [], 'edit', (int) $id);
	}

	public function update(string $id): void
	{
		$voitureId = (int) $id;
		$voiture = $this->voitures->find($voitureId);
		if ($voiture === null) {
			$this->notFound();
			return;
		}

		[$data, $errors] = $this->validate($this->requestData());
		if (!isset($errors['license_plate']) && $this->voitures->licensePlateExists($data['license_plate'], $voitureId)) {
			$errors['license_plate'] = 'Cette plaque est déjà utilisée.';
		}

		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderForm($data, $errors, 'edit', $voitureId);
			return;
		}

		$this->voitures->update($voitureId, $data);
		$this->app->redirect('/voitures?message=updated');
	}

	public function confirmDelete(string $id): void
	{
		$voiture = $this->voitures->find((int) $id);
		if ($voiture === null) {
			$this->notFound();
			return;
		}

		$this->app->render('voitures/delete', [
			'voiture' => $voiture,
			'blocked' => $this->voitures->hasReservations((int) $id),
		]);
	}

	public function delete(string $id): void
	{
		if ($this->voitures->hasReservations((int) $id)) {
			$this->app->response()->status(409);
			$this->confirmDelete($id);
			return;
		}
		if (!$this->voitures->delete((int) $id)) {
			$this->notFound();
			return;
		}
		$user = \app\utils\AuthSession::user();
		(new \app\models\SecurityModel($this->app->db()))->audit(
			$user === null ? null : (int) $user['id'],
			'vehicule_deleted',
			'vehicule',
			(int) $id,
			null
		);

		$this->app->redirect('/voitures?message=deleted');
	}

	private function validate(array $input): array
	{
		$data = $this->emptyVoiture();
		foreach ($data as $field => $default) {
			if (isset($input[$field]) && is_scalar($input[$field])) {
				$data[$field] = trim((string) $input[$field]);
			}
		}

		$errors = [];
		foreach (['make' => 50, 'model' => 50] as $field => $maxLength) {
			if ($data[$field] === '' || $this->length($data[$field]) > $maxLength) {
				$errors[$field] = 'Ce champ est obligatoire (' . $maxLength . ' caractères maximum).';
			}
		}

		$year = filter_var($data['year'], FILTER_VALIDATE_INT);
		if ($year === false || $year < 1980 || $year > 2100) {
			$errors['year'] = 'L’année doit être comprise entre 1980 et 2100.';
		} else {
			$data['year'] = $year;
		}
		$seats = filter_var($data['nb_places'], FILTER_VALIDATE_INT);
		if ($seats === false || $seats < 1 || $seats > 60) {
			$errors['nb_places'] = 'La capacité doit être comprise entre 1 et 60 places.';
		} else {
			$data['nb_places'] = $seats;
		}
		if ($data['license_plate'] === '') {
			$errors['license_plate'] = 'L’immatriculation est obligatoire.';
		}
		if (!in_array($data['status'], ['disponible', 'en_service', 'en_panne', 'retire'], true)) {
			$errors['status'] = 'Veuillez choisir un statut valide.';
		}

		$typeId = filter_var($data['type_vehicule_id'], FILTER_VALIDATE_INT);
		if ($typeId === false || $typeId < 1 || !$this->voitures->typeExists($typeId)) {
			$errors['type_vehicule_id'] = 'Veuillez choisir un type de véhicule existant.';
		} else {
			$data['type_vehicule_id'] = $typeId;
		}

		return [$data, $errors];
	}

	private function emptyVoiture(): array
	{
		return [
			'type_vehicule_id' => '',
			'make' => '',
			'model' => '',
			'year' => '',
			'nb_places' => '',
			'license_plate' => '',
			'status' => 'disponible',
		];
	}

	private function requestData(): array
	{
		return $this->app->request()->data->getData();
	}

	private function renderForm(array $voiture, array $errors, string $mode, ?int $id = null): void
	{
		$this->app->render('voitures/form', [
			'voiture' => $voiture,
			'types' => $this->voitures->types(),
			'errors' => $errors,
			'mode' => $mode,
			'action' => $mode === 'create' ? '/voitures' : '/voitures/' . $id . '/update',
		]);
	}

	private function message(): ?string
	{
		$messages = [
			'created' => 'La voiture a été ajoutée.',
			'updated' => 'La voiture a été modifiée.',
			'deleted' => 'La voiture a été supprimée.',
		];
		$query = $this->app->request()->query->getData();
		return isset($query['message']) && is_string($query['message']) && isset($messages[$query['message']])
			? $messages[$query['message']]
			: null;
	}

	private function length(string $value): int
	{
		return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
	}

	private function notFound(): void
	{
		$this->app->response()->status(404);
		$this->app->render('voitures/not_found');
	}
}
