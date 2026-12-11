<?php

namespace app\controllers;

use app\models\SecurityModel;
use app\models\UtilisateurModel;
use app\utils\AuthSession;
use flight\Engine;

class AdminUtilisateurController
{
	private Engine $app;
	private UtilisateurModel $users;
	private SecurityModel $security;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->users = new UtilisateurModel($app->db());
		$this->security = new SecurityModel($app->db());
	}

	public function index(): void
	{
		$this->app->render('admin/utilisateurs', [
			'users' => $this->users->allAccounts(),
			'message' => $this->message(),
		]);
	}

	public function updateRole(string $id): void
	{
		$input = $this->app->request()->data->getData();
		$role = isset($input['role']) && is_string($input['role']) ? $input['role'] : '';
		if (!in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)) {
			$this->app->response()->status(422);
			$this->app->render('admin/utilisateurs', [
				'users' => $this->users->allAccounts(),
				'message' => 'Rôle invalide.',
			]);
			return;
		}
		$userId = (int) $id;
		$account = $this->users->findActiveById($userId);
		if ($account === null) {
			$this->app->response()->status(404);
			$this->app->render('admin/utilisateurs', [
				'users' => $this->users->allAccounts(),
				'message' => 'Utilisateur introuvable.',
			]);
			return;
		}
		$oldRole = (string) $account['role'];
		if ($oldRole !== $role) {
			$this->users->updateRole($userId, $role);
			$admin = AuthSession::user();
			$this->security->audit(
				$admin === null ? null : (int) $admin['id'],
				'user_role_changed',
				'utilisateur',
				$userId,
				$oldRole . ' -> ' . $role
			);
		}
		$this->app->redirect('/admin/utilisateurs?message=role_updated');
	}

	private function message(): ?string
	{
		$query = $this->app->request()->query->getData();
		return ($query['message'] ?? null) === 'role_updated'
			? 'Le rôle a été mis à jour.'
			: null;
	}
}
