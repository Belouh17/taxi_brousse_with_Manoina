<?php

namespace app\controllers;

use app\models\UtilisateurModel;
use app\utils\AuthSession;
use flight\Engine;

class AuthController
{
	private Engine $app;
	private UtilisateurModel $utilisateurs;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->utilisateurs = new UtilisateurModel($app->db());
	}

	public function registerForm(): void
	{
		if (AuthSession::user() !== null) {
			$this->app->redirect('/accueil');
			return;
		}

		$this->app->render('auth/register', [
			'data' => ['nom' => '', 'prenom' => '', 'email' => ''],
			'errors' => [],
		]);
	}

	public function register(): void
	{
		if (AuthSession::user() !== null) {
			$this->app->redirect('/accueil');
			return;
		}

		$input = $this->requestData();
		$data = [
			'nom' => $this->stringValue($input, 'nom'),
			'prenom' => $this->stringValue($input, 'prenom'),
			'email' => strtolower($this->stringValue($input, 'email')),
			'password' => $this->rawStringValue($input, 'password'),
			'password_confirmation' => $this->rawStringValue($input, 'password_confirmation'),
		];

		$errors = [];
		if ($this->length($data['nom']) < 2 || $this->length($data['nom']) > 100) {
			$errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
		}
		if ($this->length($data['prenom']) < 2 || $this->length($data['prenom']) > 100) {
			$errors['prenom'] = 'Le prénom doit contenir entre 2 et 100 caractères.';
		}
		if ($this->length($data['email']) > 254 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
			$errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
		} elseif ($this->utilisateurs->emailExists($data['email'])) {
			$errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
		}
		if ($this->length($data['password']) < 8 || $this->length($data['password']) > 255) {
			$errors['password'] = 'Le mot de passe doit contenir entre 8 et 255 caractères.';
		}
		if ($data['password'] !== $data['password_confirmation']) {
			$errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
		}

		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->app->render('auth/register', ['data' => $data, 'errors' => $errors]);
			return;
		}

		$userId = $this->utilisateurs->create([
			'nom' => $data['nom'],
			'prenom' => $data['prenom'],
			'email' => $data['email'],
			'mot_de_passe_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
		]);
		$user = $this->utilisateurs->findActiveById($userId);
		if ($user === null) {
			throw new \RuntimeException('Le compte créé ne peut pas être chargé.');
		}

		AuthSession::login($user);
		$this->app->redirect('/accueil');
	}

	public function loginForm(): void
	{
		if (AuthSession::user() !== null) {
			$this->app->redirect('/accueil');
			return;
		}

		$this->app->render('auth/login', ['email' => '', 'error' => null]);
	}

	public function login(): void
	{
		if (AuthSession::user() !== null) {
			$this->app->redirect('/accueil');
			return;
		}

		$input = $this->requestData();
		$email = strtolower($this->stringValue($input, 'email'));
		$password = $this->rawStringValue($input, 'password');
		$user = $this->utilisateurs->findByEmail($email);

		if ($user === null || (int) $user['actif'] !== 1 || !password_verify($password, $user['mot_de_passe_hash'])) {
			$this->app->response()->status(422);
			$this->app->render('auth/login', [
				'email' => $email,
				'error' => 'Adresse e-mail ou mot de passe incorrect.',
			]);
			return;
		}

		AuthSession::login($user);
		$this->app->redirect('/accueil');
	}

	public function logout(): void
	{
		AuthSession::logout();
		$this->app->redirect('/');
	}

	public function profileForm(): void
	{
		$user = AuthSession::user();
		$this->app->render('auth/profile', [
			'data' => $user,
			'errors' => [],
			'message' => $this->profileMessage(),
		]);
	}

	public function updateProfile(): void
	{
		$user = AuthSession::user();
		$account = $this->utilisateurs->findActiveWithPassword((int) $user['id']);
		if ($account === null) {
			AuthSession::logout();
			$this->app->redirect('/connexion');
			return;
		}
		$input = $this->requestData();
		$data = [
			'nom' => $this->stringValue($input, 'nom'),
			'prenom' => $this->stringValue($input, 'prenom'),
			'email' => strtolower($this->stringValue($input, 'email')),
			'current_password' => $this->rawStringValue($input, 'current_password'),
			'new_password' => $this->rawStringValue($input, 'new_password'),
			'password_confirmation' => $this->rawStringValue($input, 'password_confirmation'),
		];

		$errors = [];
		if ($this->length($data['nom']) < 2 || $this->length($data['nom']) > 100) {
			$errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
		}
		if ($this->length($data['prenom']) < 2 || $this->length($data['prenom']) > 100) {
			$errors['prenom'] = 'Le prénom doit contenir entre 2 et 100 caractères.';
		}
		if ($this->length($data['email']) > 254 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
			$errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
		} elseif ($this->utilisateurs->emailExists($data['email'], (int) $user['id'])) {
			$errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
		}

		$passwordHash = $account['mot_de_passe_hash'];
		if ($data['new_password'] !== '') {
			if (!password_verify($data['current_password'], $passwordHash)) {
				$errors['current_password'] = 'Le mot de passe actuel est incorrect.';
			}
			if ($this->length($data['new_password']) < 8 || $this->length($data['new_password']) > 255) {
				$errors['new_password'] = 'Le nouveau mot de passe doit contenir entre 8 et 255 caractères.';
			}
			if ($data['new_password'] !== $data['password_confirmation']) {
				$errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
			}
			if (!isset($errors['current_password']) && !isset($errors['new_password']) && !isset($errors['password_confirmation'])) {
				$passwordHash = password_hash($data['new_password'], PASSWORD_DEFAULT);
			}
		}

		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->app->render('auth/profile', [
				'data' => $data,
				'errors' => $errors,
				'message' => null,
			]);
			return;
		}

		$this->utilisateurs->updateProfile((int) $user['id'], [
			'nom' => $data['nom'],
			'prenom' => $data['prenom'],
			'email' => $data['email'],
			'mot_de_passe_hash' => $passwordHash,
		]);
		$updatedUser = $this->utilisateurs->findActiveById((int) $user['id']);
		if ($updatedUser === null) {
			throw new \RuntimeException('Le compte modifié ne peut pas être chargé.');
		}
		AuthSession::refreshUser($updatedUser);
		$this->app->redirect('/profil?message=updated');
	}

	private function requestData(): array
	{
		return $this->app->request()->data->getData();
	}

	private function stringValue(array $input, string $key): string
	{
		return isset($input[$key]) && is_scalar($input[$key])
			? trim((string) $input[$key])
			: '';
	}

	private function rawStringValue(array $input, string $key): string
	{
		return isset($input[$key]) && is_string($input[$key])
			? $input[$key]
			: '';
	}

	private function length(string $value): int
	{
		return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
	}

	private function profileMessage(): ?string
	{
		$query = $this->app->request()->query->getData();
		return isset($query['message']) && $query['message'] === 'updated'
			? 'Votre profil a été mis à jour.'
			: null;
	}
}
