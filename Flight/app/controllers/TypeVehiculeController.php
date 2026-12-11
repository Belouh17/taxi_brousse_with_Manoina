<?php

namespace app\controllers;

use app\models\TypeVehiculeModel;
use flight\Engine;

class TypeVehiculeController
{
	private Engine $app;
	private TypeVehiculeModel $types;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->types = new TypeVehiculeModel($app->db());
	}

	public function index(): void
	{
		$this->app->render('types_vehicules/index', [
			'types' => $this->types->all(),
			'message' => $this->message(),
		]);
	}

	public function create(): void
	{
		$this->app->render('types_vehicules/form', [
			'type' => ['nom' => ''],
			'errors' => [],
			'mode' => 'create',
			'action' => '/types-vehicules',
		]);
	}

	public function store(): void
	{
		$name = $this->name();
		$errors = $this->validate($name);
		if ($errors === []) {
			$this->types->create($name);
			$this->app->redirect('/types-vehicules?message=created');
			return;
		}
		$this->app->response()->status(422);
		$this->app->render('types_vehicules/form', [
			'type' => ['nom' => $name],
			'errors' => $errors,
			'mode' => 'create',
			'action' => '/types-vehicules',
		]);
	}

	public function edit(string $id): void
	{
		$type = $this->types->find((int) $id);
		if ($type === null) {
			$this->notFound();
			return;
		}
		$this->app->render('types_vehicules/form', [
			'type' => $type,
			'errors' => [],
			'mode' => 'edit',
			'action' => '/types-vehicules/' . $id . '/update',
		]);
	}

	public function update(string $id): void
	{
		$typeId = (int) $id;
		$type = $this->types->find($typeId);
		if ($type === null) {
			$this->notFound();
			return;
		}
		$name = $this->name();
		$errors = $this->validate($name, $typeId);
		if ($errors === []) {
			$this->types->update($typeId, $name);
			$this->app->redirect('/types-vehicules?message=updated');
			return;
		}
		$this->app->response()->status(422);
		$this->app->render('types_vehicules/form', [
			'type' => ['nom' => $name],
			'errors' => $errors,
			'mode' => 'edit',
			'action' => '/types-vehicules/' . $id . '/update',
		]);
	}

	public function confirmDelete(string $id): void
	{
		$type = $this->types->find((int) $id);
		if ($type === null) {
			$this->notFound();
			return;
		}
		$this->app->render('types_vehicules/delete', [
			'type' => $type,
			'blocked' => $this->types->hasVehicles((int) $id),
		]);
	}

	public function delete(string $id): void
	{
		$typeId = (int) $id;
		if ($this->types->hasVehicles($typeId) || !$this->types->delete($typeId)) {
			$this->app->redirect('/types-vehicules?message=blocked');
			return;
		}
		$this->app->redirect('/types-vehicules?message=deleted');
	}

	private function name(): string
	{
		$input = $this->app->request()->data->getData();
		return isset($input['nom']) && is_scalar($input['nom']) ? trim((string) $input['nom']) : '';
	}

	private function validate(string $name, ?int $exceptId = null): array
	{
		$length = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
		if ($length < 2 || $length > 100) {
			return ['nom' => 'Le nom doit contenir entre 2 et 100 caractères.'];
		}
		if ($this->types->nameExists($name, $exceptId)) {
			return ['nom' => 'Cette catégorie existe déjà.'];
		}
		return [];
	}

	private function message(): ?string
	{
		$messages = [
			'created' => 'La catégorie a été ajoutée.',
			'updated' => 'La catégorie a été modifiée.',
			'deleted' => 'La catégorie a été supprimée.',
			'blocked' => 'La catégorie ne peut pas être supprimée parce que des véhicules y sont liés.',
		];
		$query = $this->app->request()->query->getData();
		return isset($query['message']) && isset($messages[$query['message']]) ? $messages[$query['message']] : null;
	}

	private function notFound(): void
	{
		$this->app->response()->status(404);
		$this->app->render('types_vehicules/not_found');
	}
}
