<?php

namespace app\controllers;

use app\models\SecurityModel;
use app\models\UtilisateurModel;
use app\utils\AuthSession;
use flight\Engine;

class SecurityAuthController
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

	public function forgotForm(): void
	{
		$this->app->render('auth/forgot', ['email' => '', 'message' => null, 'errors' => []]);
	}

	public function forgot(): void
	{
		$input = $this->app->request()->data->getData();
		$email = isset($input['email']) && is_string($input['email']) ? strtolower(trim($input['email'])) : '';
		if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			$this->app->response()->status(422);
			$this->app->render('auth/forgot', [
				'email' => $email,
				'message' => null,
				'errors' => ['email' => 'Veuillez saisir une adresse e-mail valide.'],
			]);
			return;
		}

		$user = $this->users->findByEmail($email);
		if ($user !== null) {
			$since = (new \DateTimeImmutable('-15 minutes'))->format('Y-m-d H:i:s');
			if ($this->users->countRecentPasswordResetRequests((int) $user['id'], $since) < 3) {
				$token = bin2hex(random_bytes(32));
				$expireAt = (new \DateTimeImmutable('+30 minutes'))->format('Y-m-d H:i:s');
				$this->users->createPasswordReset((int) $user['id'], hash('sha256', $token), $expireAt);
				$this->writeSimulatedLink('/reinitialiser-mot-de-passe/' . $token);
				$this->security->audit((int) $user['id'], 'password_reset_requested', 'utilisateur', (int) $user['id'], 'Demande enregistrée');
			}
		}
		$this->app->render('auth/forgot', [
			'email' => '',
			'message' => 'Si un compte correspond à cette adresse, un lien de réinitialisation a été envoyé.',
			'errors' => [],
		]);
	}

	public function resetForm(string $token): void
	{
		$reset = $this->users->findPasswordReset(hash('sha256', $token));
		if (!$this->validReset($reset)) {
			$this->app->response()->status(410);
			$this->app->render('auth/reset', [
				'token' => '',
				'errors' => ['token' => 'Ce lien est expiré ou déjà utilisé.'],
				'message' => null,
			]);
			return;
		}
		$this->app->render('auth/reset', ['token' => $token, 'errors' => [], 'message' => null]);
	}

	public function reset(string $token): void
	{
		$reset = $this->users->findPasswordReset(hash('sha256', $token));
		if (!$this->validReset($reset)) {
			$this->app->response()->status(410);
			$this->app->render('auth/reset', [
				'token' => '',
				'errors' => ['token' => 'Ce lien est expiré ou déjà utilisé.'],
				'message' => null,
			]);
			return;
		}
		$input = $this->app->request()->data->getData();
		$password = isset($input['password']) && is_string($input['password']) ? $input['password'] : '';
		$confirmation = isset($input['password_confirmation']) && is_string($input['password_confirmation']) ? $input['password_confirmation'] : '';
		$errors = [];
		if (strlen($password) < 8 || strlen($password) > 255) {
			$errors['password'] = 'Le mot de passe doit contenir entre 8 et 255 caractères.';
		}
		if ($password !== $confirmation) {
			$errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
		}
		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->app->render('auth/reset', ['token' => $token, 'errors' => $errors, 'message' => null]);
			return;
		}
		$this->users->consumePasswordReset((int) $reset['id'], (int) $reset['utilisateur_id'], password_hash($password, PASSWORD_DEFAULT));
		$this->security->audit((int) $reset['utilisateur_id'], 'password_reset_completed', 'utilisateur', (int) $reset['utilisateur_id'], null);
		$this->app->redirect('/connexion?message=reset');
	}

	public function verify(string $token): void
	{
		$verification = $this->users->findEmailVerification(hash('sha256', $token));
		if ($verification === null
			|| $verification['used_at'] !== null
			|| (new \DateTimeImmutable((string) $verification['expire_at'])) < new \DateTimeImmutable()) {
			$this->app->response()->status(410);
			$this->app->render('auth/verification', ['message' => 'Lien de vérification invalide, expiré ou déjà utilisé.', 'success' => false]);
			return;
		}
		$this->users->consumeEmailVerification((int) $verification['id'], (int) $verification['utilisateur_id'], (string) $verification['email']);
		$this->security->audit((int) $verification['utilisateur_id'], 'email_verified', 'utilisateur', (int) $verification['utilisateur_id'], null);
		$this->app->render('auth/verification', ['message' => 'Votre adresse e-mail a été vérifiée.', 'success' => true]);
	}

	public function resendVerification(): void
	{
		$user = AuthSession::user();
		if ($user === null) {
			$this->app->redirect('/connexion');
			return;
		}
		$account = $this->users->findActiveById((int) $user['id']);
		if ($account !== null) {
			$email = (string) ($account['email_pending'] ?? $account['email']);
			$token = bin2hex(random_bytes(32));
			$expireAt = (new \DateTimeImmutable('+24 hours'))->format('Y-m-d H:i:s');
			$this->users->createEmailVerification((int) $account['id'], $email, hash('sha256', $token), $expireAt);
			$this->writeSimulatedLink('/verifier-email/' . $token);
			$this->security->audit((int) $account['id'], 'email_verification_sent', 'utilisateur', (int) $account['id'], null);
		}
		$this->app->redirect('/profil?message=verification_sent');
	}

	private function validReset(?array $reset): bool
	{
		return $reset !== null
			&& $reset['used_at'] === null
			&& (new \DateTimeImmutable((string) $reset['expire_at'])) >= new \DateTimeImmutable();
	}

	private function writeSimulatedLink(string $path): void
	{
		$logDirectory = __DIR__ . '/../../log';
		if (!is_dir($logDirectory)) {
			@mkdir($logDirectory, 0775, true);
		}
		file_put_contents($logDirectory . '/security-links.log', date('c') . ' ' . $path . PHP_EOL, FILE_APPEND | LOCK_EX);
	}
}
