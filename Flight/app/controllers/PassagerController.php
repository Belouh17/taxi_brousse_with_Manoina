<?php

namespace app\controllers;

use app\models\PassagerModel;
use flight\Engine;

class PassagerController
{
	private Engine $app;
	private PassagerModel $passagers;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->passagers = new PassagerModel($app->db());
	}

	public function index(): void
	{
		$perPage = 10;
		$total = $this->passagers->count();
		$pageCount = max(1, (int) ceil($total / $perPage));
		$query = $this->app->request()->query->getData();
		$page = isset($query['page']) && is_scalar($query['page'])
			? filter_var($query['page'], FILTER_VALIDATE_INT)
			: 1;
		$page = $page === false || $page < 1 ? 1 : min($page, $pageCount);

		$this->app->render('passagers/index', [
			'passagers' => $this->passagers->all($perPage, ($page - 1) * $perPage),
			'page' => $page,
			'pageCount' => $pageCount,
			'message' => $this->message(),
		]);
	}

	public function create(): void
	{
		$this->renderForm($this->emptyPassager(), [], 'create');
	}

	public function store(): void
	{
		[$data, $errors] = $this->validate($this->requestData());
		if (!isset($errors['telephone']) && $this->passagers->phoneExists($data['telephone'])) {
			$errors['telephone'] = 'Ce numéro de téléphone est déjà utilisé.';
		}

		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderForm($data, $errors, 'create');
			return;
		}

		$this->passagers->create($data);
		$this->app->redirect('/passagers?message=created');
	}

	public function show(string $id): void
	{
		$passager = $this->passagers->find((int) $id);
		if ($passager === null) {
			$this->notFound();
			return;
		}

		$this->app->render('passagers/show', ['passager' => $passager]);
	}

	public function edit(string $id): void
	{
		$passager = $this->passagers->find((int) $id);
		if ($passager === null) {
			$this->notFound();
			return;
		}

		$this->renderForm($passager, [], 'edit', (int) $id);
	}

	public function update(string $id): void
	{
		$passagerId = (int) $id;
		if ($this->passagers->find($passagerId) === null) {
			$this->notFound();
			return;
		}

		[$data, $errors] = $this->validate($this->requestData());
		if (!isset($errors['telephone']) && $this->passagers->phoneExists($data['telephone'], $passagerId)) {
			$errors['telephone'] = 'Ce numéro de téléphone est déjà utilisé.';
		}

		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderForm($data, $errors, 'edit', $passagerId);
			return;
		}

		$this->passagers->update($passagerId, $data);
		$this->app->redirect('/passagers?message=updated');
	}

	public function confirmDelete(string $id): void
	{
		$passager = $this->passagers->find((int) $id);
		if ($passager === null) {
			$this->notFound();
			return;
		}

		$this->app->render('passagers/delete', ['passager' => $passager]);
	}

	public function delete(string $id): void
	{
		if (!$this->passagers->delete((int) $id)) {
			$this->notFound();
			return;
		}
		$user = \app\utils\AuthSession::user();
		(new \app\models\SecurityModel($this->app->db()))->audit(
			$user === null ? null : (int) $user['id'],
			'passager_soft_deleted',
			'passager',
			(int) $id,
			null
		);

		$this->app->redirect('/passagers?message=deleted');
	}

	private function validate(array $input): array
	{
		$data = $this->emptyPassager();
		foreach ($data as $field => $default) {
			if (isset($input[$field]) && is_scalar($input[$field])) {
				$data[$field] = trim((string) $input[$field]);
			}
		}

		$errors = [];
		$nameLength = $this->length($data['nom']);
		if ($nameLength < 2 || $nameLength > 100) {
			$errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
		}
		if ($data['telephone'] === '' || $this->length($data['telephone']) > 30) {
			$errors['telephone'] = 'Le téléphone est obligatoire (30 caractères maximum).';
		}
		if ($this->length($data['cin']) > 50) {
			$errors['cin'] = 'Le CIN ne doit pas dépasser 50 caractères.';
		}

		$data['cin'] = $data['cin'] === '' ? null : $data['cin'];
		return [$data, $errors];
	}

	private function emptyPassager(): array
	{
		return ['nom' => '', 'telephone' => '', 'cin' => ''];
	}

	private function requestData(): array
	{
		return $this->app->request()->data->getData();
	}

	private function renderForm(array $passager, array $errors, string $mode, ?int $id = null): void
	{
		$this->app->render('passagers/form', [
			'passager' => $passager,
			'errors' => $errors,
			'mode' => $mode,
			'action' => $mode === 'create' ? '/passagers' : '/passagers/' . $id . '/update',
		]);
	}

	private function message(): ?string
	{
		$messages = [
			'created' => 'Le passager a été ajouté.',
			'updated' => 'Le passager a été modifié.',
			'deleted' => 'Le passager a été supprimé.',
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
		$this->app->render('passagers/not_found');
	}
}
