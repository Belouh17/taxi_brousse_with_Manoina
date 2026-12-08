<?php

namespace app\controllers;

use app\models\ChauffeurModel;
use app\models\VoitureModel;
use flight\Engine;

class VoitureController
{
	private Engine $app;
	private VoitureModel $voitures;
	private ChauffeurModel $chauffeurs;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->voitures = new VoitureModel($app->db());
		$this->chauffeurs = new ChauffeurModel($app->db());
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
		if (!isset($errors['voiture_id']) && $this->voitures->idExists($data['voiture_id'])) {
			$errors['voiture_id'] = 'Cet identifiant est déjà utilisé.';
		}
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

		[$data, $errors] = $this->validate($this->requestData(), false);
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

		$this->app->redirect('/voitures?message=deleted');
	}

	private function validate(array $input, bool $creating = true): array
	{
		$data = $this->emptyVoiture();
		foreach ($data as $field => $default) {
			if (isset($input[$field]) && is_scalar($input[$field])) {
				$data[$field] = trim((string) $input[$field]);
			}
		}

		$errors = [];
		if ($creating) {
			$id = filter_var($data['voiture_id'], FILTER_VALIDATE_INT);
			if ($id === false || $id < 1) {
				$errors['voiture_id'] = 'L’identifiant doit être un entier positif.';
			} else {
				$data['voiture_id'] = $id;
			}
		}
		foreach (['make' => 50, 'model' => 50] as $field => $maxLength) {
			if ($data[$field] === '' || $this->length($data[$field]) > $maxLength) {
				$errors[$field] = 'Ce champ est obligatoire (' . $maxLength . ' caractères maximum).';
			}
		}

		$year = filter_var($data['year'], FILTER_VALIDATE_INT);
		if ($year === false || $year < 1) {
			$errors['year'] = 'L’année doit être un entier positif.';
		} else {
			$data['year'] = $year;
		}
		if ($data['license_plate'] === '' || $this->length($data['license_plate']) > 20) {
			$errors['license_plate'] = 'La plaque est obligatoire (20 caractères maximum).';
		}
		if ($data['status'] === '' || $this->length($data['status']) > 20) {
			$errors['status'] = 'Le statut est obligatoire (20 caractères maximum).';
		}

		$chauffeurId = $data['chauffeur_id'] === '' ? null : filter_var($data['chauffeur_id'], FILTER_VALIDATE_INT);
		if ($chauffeurId === false || ($chauffeurId !== null && ($chauffeurId < 1 || $this->chauffeurs->find($chauffeurId) === null))) {
			$errors['chauffeur_id'] = 'Veuillez choisir un chauffeur existant.';
		} else {
			$data['chauffeur_id'] = $chauffeurId;
		}

		return [$data, $errors];
	}

	private function emptyVoiture(): array
	{
		return [
			'voiture_id' => '',
			'chauffeur_id' => '',
			'make' => '',
			'model' => '',
			'year' => '',
			'license_plate' => '',
			'status' => 'available',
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
			'chauffeurs' => $this->chauffeurs->all(),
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
