<?php

namespace app\utils;

class AuthSession
{
	public static function start(): void
	{
		if (session_status() === PHP_SESSION_ACTIVE) {
			return;
		}

		ini_set('session.use_strict_mode', '1');
		ini_set('session.use_only_cookies', '1');
		session_set_cookie_params([
			'lifetime' => 0,
			'path' => '/',
			'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
			'httponly' => true,
			'samesite' => 'Lax',
		]);
		session_start();
	}

	public static function user(): ?array
	{
		self::start();
		$user = $_SESSION['auth_user'] ?? null;

		return is_array($user) && isset($user['id'], $user['role'])
			? $user
			: null;
	}

	public static function login(array $user): void
	{
		self::start();
		session_regenerate_id(true);
		$_SESSION = [];
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		self::refreshUser($user);
	}

	public static function refreshUser(array $user): void
	{
		self::start();
		$_SESSION['auth_user'] = [
			'id' => (int) $user['id'],
			'nom' => (string) $user['nom'],
			'prenom' => (string) $user['prenom'],
			'email' => (string) $user['email'],
			'email_verified_at' => $user['email_verified_at'] ?? null,
			'email_pending' => $user['email_pending'] ?? null,
			'role' => (string) $user['role'],
		];
	}

	public static function logout(): void
	{
		self::start();
		$_SESSION = [];
		$params = session_get_cookie_params();
		if (ini_get('session.use_cookies')) {
			setcookie(session_name(), '', [
				'expires' => time() - 42000,
				'path' => $params['path'],
				'domain' => $params['domain'],
				'secure' => $params['secure'],
				'httponly' => $params['httponly'],
				'samesite' => $params['samesite'] ?? 'Lax',
			]);
		}
		session_destroy();
	}

	public static function csrfToken(): string
	{
		self::start();
		if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
			$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		}

		return $_SESSION['csrf_token'];
	}

	public static function isCsrfValid($token): bool
	{
		self::start();
		return is_string($token)
			&& isset($_SESSION['csrf_token'])
			&& is_string($_SESSION['csrf_token'])
			&& hash_equals($_SESSION['csrf_token'], $token);
	}
}
