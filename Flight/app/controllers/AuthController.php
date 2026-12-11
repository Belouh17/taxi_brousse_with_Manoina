<?php

namespace app\controllers;

use app\models\UtilisateurModel;
use app\models\SecurityModel;
use app\models\UserPreferenceModel;
use app\utils\AuthSession;
use flight\Engine;

class AuthController
{
	private Engine $app;
	private UtilisateurModel $utilisateurs;
	private SecurityModel $security;
	private UserPreferenceModel $preferences;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->utilisateurs = new UtilisateurModel($app->db());
		$this->security = new SecurityModel($app->db());
		$this->preferences = new UserPreferenceModel($app->db());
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
		$token = bin2hex(random_bytes(32));
		$expireAt = (new \DateTimeImmutable('+24 hours'))->format('Y-m-d H:i:s');
		$this->utilisateurs->createEmailVerification($userId, $data['email'], hash('sha256', $token), $expireAt);
		$logDirectory = __DIR__ . '/../../log';
		if (!is_dir($logDirectory)) {
			@mkdir($logDirectory, 0775, true);
		}
		file_put_contents($logDirectory . '/security-links.log', date('c') . ' /verifier-email/' . $token . PHP_EOL, FILE_APPEND | LOCK_EX);
		$this->security->audit($userId, 'account_created', 'utilisateur', $userId, 'Inscription effectuée');

		$this->security->audit((int) $user['id'], 'login_success', 'utilisateur', (int) $user['id'], null);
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
			$this->security->audit($user['id'] ?? null, 'login_failed', 'utilisateur', $user['id'] ?? null, 'E-mail ou mot de passe incorrect');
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
			'language' => $this->stringValue($input, 'language'),
			'notifications_enabled' => $this->stringValue($input, 'notifications_enabled'),
		];

		$errors = [];
		if ($this->length($data['nom']) < 2 || $this->length($data['nom']) > 100) {
			$errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
		}
		if ($this->length($data['prenom']) < 2 || $this->length($data['prenom']) > 100) {
			$errors['prenom'] = 'Le prénom doit contenir entre 2 et 100 caractères.';
		}
		if (!in_array($data['language'], ['fr', 'en'], true)) {
			$errors['language'] = 'Choisissez une langue disponible.';
		}
		if (!in_array($data['notifications_enabled'], ['0', '1'], true)) {
			$errors['notifications_enabled'] = 'Choisissez une valeur valide pour les alertes.';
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
			'email_pending' => strtolower((string) $data['email']) !== strtolower((string) $account['email'])
				? strtolower((string) $data['email'])
				: null,
			'mot_de_passe_hash' => $passwordHash,
		]);
		$this->preferences->save(
			(int) $user['id'],
			(string) $data['language'],
			(int) $data['notifications_enabled']
		);
		if (strtolower((string) $data['email']) !== strtolower((string) $account['email'])) {
			$token = bin2hex(random_bytes(32));
			$expireAt = (new \DateTimeImmutable('+24 hours'))->format('Y-m-d H:i:s');
			$this->utilisateurs->createEmailVerification((int) $user['id'], $data['email'], hash('sha256', $token), $expireAt);
			$logDirectory = __DIR__ . '/../../log';
			if (!is_dir($logDirectory)) {
				@mkdir($logDirectory, 0775, true);
			}
			file_put_contents($logDirectory . '/security-links.log', date('c') . ' /verifier-email/' . $token . PHP_EOL, FILE_APPEND | LOCK_EX);
			$this->security->audit((int) $user['id'], 'email_change_requested', 'utilisateur', (int) $user['id'], null);
		}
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
		if (($query['message'] ?? null) === 'updated') {
			return 'Votre profil a été mis à jour.';
		}
		if (($query['message'] ?? null) === 'verification_sent') {
			return 'Un nouveau lien de vérification a été envoyé.';
		}
		if (($query['message'] ?? null) === 'email_required') {
			return 'Vérifiez votre adresse e-mail avant de créer une réservation.';
		}
		return null;
	}
}
