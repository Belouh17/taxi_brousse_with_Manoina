<?php

namespace app\controllers;

use app\models\ChauffeurModel;
use flight\Engine;

class ChauffeurController
{
	private Engine $app;
	private ChauffeurModel $chauffeurs;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->chauffeurs = new ChauffeurModel($app->db());
	}

	public function index(): void
	{
		$messages = [
			'created' => 'Le chauffeur a été ajouté.',
			'updated' => 'Les informations du chauffeur ont été modifiées.',
			'deleted' => 'Le chauffeur a été supprimé.',
		];
		$query = $this->app->request()->query->getData();
		$message = isset($query['message']) && is_string($query['message']) && isset($messages[$query['message']])
			? $messages[$query['message']]
			: null;

		$this->app->render('chauffeurs/index', [
			'chauffeurs' => $this->chauffeurs->all(),
			'message' => $message,
		]);
	}

	public function create(): void
	{
		$this->renderForm($this->emptyChauffeur(), [], 'create');
	}

	public function store(): void
	{
		[$data, $errors] = $this->validate($this->requestData());
		if ($errors === [] && $this->chauffeurs->licenseNumberExists($data['license_number'])) {
			$errors['license_number'] = 'Ce numéro de permis est déjà utilisé.';
		}

		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderForm($data, $errors, 'create');
			return;
		}

		$this->chauffeurs->create($this->databaseData($data));
		$this->app->redirect('/chauffeurs?message=created');
	}

	public function show(string $id): void
	{
		$chauffeur = $this->chauffeurs->find((int) $id);
		if ($chauffeur === null) {
			$this->notFound();
			return;
		}

		$this->app->render('chauffeurs/show', ['chauffeur' => $chauffeur]);
	}

	public function edit(string $id): void
	{
		$chauffeur = $this->chauffeurs->find((int) $id);
		if ($chauffeur === null) {
			$this->notFound();
			return;
		}

		$this->renderForm($chauffeur, [], 'edit', (int) $id);
	}

	public function update(string $id): void
	{
		$chauffeurId = (int) $id;
		$chauffeur = $this->chauffeurs->find($chauffeurId);
		if ($chauffeur === null) {
			$this->notFound();
			return;
		}

		[$data, $errors] = $this->validate($this->requestData());
		if ($errors === [] && $this->chauffeurs->licenseNumberExists($data['license_number'], $chauffeurId)) {
			$errors['license_number'] = 'Ce numéro de permis est déjà utilisé.';
		}

		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderForm($data, $errors, 'edit', $chauffeurId);
			return;
		}

		$this->chauffeurs->update($chauffeurId, $this->databaseData($data));
		$this->app->redirect('/chauffeurs?message=updated');
	}

	public function confirmDelete(string $id): void
	{
		$chauffeur = $this->chauffeurs->find((int) $id);
		if ($chauffeur === null) {
			$this->notFound();
			return;
		}

		$this->app->render('chauffeurs/delete', [
			'chauffeur' => $chauffeur,
			'blocked' => $this->chauffeurs->hasRelatedRecords((int) $id),
		]);
	}

	public function delete(string $id): void
	{
		if ($this->chauffeurs->hasRelatedRecords((int) $id)) {
			$this->app->response()->status(409);
			$this->confirmDelete($id);
			return;
		}
		if (!$this->chauffeurs->delete((int) $id)) {
			$this->notFound();
			return;
		}
		$user = \app\utils\AuthSession::user();
		(new \app\models\SecurityModel($this->app->db()))->audit(
			$user === null ? null : (int) $user['id'],
			'chauffeur_deleted',
			'chauffeur',
			(int) $id,
			null
		);

		$this->app->redirect('/chauffeurs?message=deleted');
	}

	private function requestData(): array
	{
		return $this->app->request()->data->getData();
	}

	private function emptyChauffeur(): array
	{
		return [
			'name' => '',
			'license_number' => '',
			'phone_number' => '',
			'email' => '',
			'hire_date' => '',
			'status' => 'actif',
		];
	}

	private function validate(array $input): array
	{
		$data = $this->emptyChauffeur();
		foreach ($data as $field => $default) {
			if (isset($input[$field]) && is_scalar($input[$field])) {
				$data[$field] = trim((string) $input[$field]);
			}
		}

		$errors = [];
		if ($this->length($data['name']) < 2 || $this->length($data['name']) > 100) {
			$errors['name'] = 'Le nom doit contenir entre 2 et 100 caractères.';
		}
		if ($data['license_number'] === '' || $this->length($data['license_number']) > 50) {
			$errors['license_number'] = 'Le numéro de permis est obligatoire (50 caractères maximum).';
		}
		if ($this->length($data['phone_number']) > 15) {
			$errors['phone_number'] = 'Le téléphone ne doit pas dépasser 15 caractères.';
		}
		if ($this->length($data['email']) > 100 || ($data['email'] !== '' && filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false)) {
			$errors['email'] = 'Veuillez saisir une adresse e-mail valide (100 caractères maximum).';
		}

		$date = \DateTime::createFromFormat('!Y-m-d', $data['hire_date']);
		if ($date === false || $date->format('Y-m-d') !== $data['hire_date']) {
			$errors['hire_date'] = 'La date d’embauche est obligatoire et doit être valide.';
		}
		if (!in_array($data['status'], ['actif', 'en_conge', 'suspendu', 'parti'], true)) {
			$errors['status'] = 'Veuillez choisir un statut valide.';
		}

		return [$data, $errors];
	}

	private function length(string $value): int
	{
		return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
	}

	private function databaseData(array $data): array
	{
		$data['phone_number'] = $data['phone_number'] === '' ? null : $data['phone_number'];
		$data['email'] = $data['email'] === '' ? null : $data['email'];
		return $data;
	}

	private function renderForm(array $chauffeur, array $errors, string $mode, ?int $id = null): void
	{
		$this->app->render('chauffeurs/form', [
			'chauffeur' => $chauffeur,
			'errors' => $errors,
			'mode' => $mode,
			'action' => $mode === 'create' ? '/chauffeurs' : '/chauffeurs/' . $id . '/update',
		]);
	}

	private function notFound(): void
	{
		$this->app->response()->status(404);
		$this->app->render('chauffeurs/not_found');
	}
}
