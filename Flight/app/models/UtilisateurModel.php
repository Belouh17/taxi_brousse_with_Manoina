<?php

namespace app\models;

use flight\database\PdoWrapper;
use flight\util\Collection;

class UtilisateurModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function findByEmail(string $email): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT u.id, u.nom, u.prenom, u.email, u.mot_de_passe_hash, u.role, u.actif,
				u.email_verified_at, u.email_pending,
				COALESCE(p.language, \'fr\') AS language,
				COALESCE(p.notifications_enabled, 1) AS notifications_enabled
			FROM utilisateur u
			LEFT JOIN user_preference p ON p.utilisateur_id = u.id
			WHERE lower(u.email) = lower(?)',
			[$email]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function findActiveById(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT u.id, u.nom, u.prenom, u.email, u.role, u.actif,
				u.email_verified_at, u.email_pending,
				COALESCE(p.language, \'fr\') AS language,
				COALESCE(p.notifications_enabled, 1) AS notifications_enabled
			FROM utilisateur u
			LEFT JOIN user_preference p ON p.utilisateur_id = u.id
			WHERE u.id = ? AND u.actif = 1',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function emailExists(string $email, ?int $exceptId = null): bool
	{
		$sql = 'SELECT id FROM utilisateur WHERE lower(email) = lower(?)';
		$params = [$email];
		if ($exceptId !== null) {
			$sql .= ' AND id <> ?';
			$params[] = $exceptId;
		}

		return $this->rowToArray($this->db->fetchRow($sql, $params)) !== [];
	}

	public function create(array $data): int
	{
		$this->db->runQuery(
			'INSERT INTO utilisateur (nom, prenom, email, mot_de_passe_hash)
			VALUES (?, ?, ?, ?)',
			[$data['nom'], $data['prenom'], $data['email'], $data['mot_de_passe_hash']]
		);

		return (int) $this->db->lastInsertId();
	}

	public function findActiveWithPassword(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT id, nom, prenom, email, mot_de_passe_hash, role, actif
			FROM utilisateur WHERE id = ? AND actif = 1',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function updateProfile(int $id, array $data): void
	{
		$this->db->runQuery(
			'UPDATE utilisateur
			SET nom = ?, prenom = ?, mot_de_passe_hash = ?, email_pending = ?
			WHERE id = ? AND actif = 1',
			[$data['nom'], $data['prenom'], $data['mot_de_passe_hash'], $data['email_pending'] ?? null, $id]
		);
	}

	public function createPasswordReset(int $id, string $tokenHash, string $expireAt): int
	{
		$this->db->runQuery(
			'INSERT INTO reinitialisation_mot_de_passe (utilisateur_id, token_hash, expire_at)
			VALUES (?, ?, ?)',
			[$id, $tokenHash, $expireAt]
		);
		return (int) $this->db->lastInsertId();
	}

	public function countRecentPasswordResetRequests(int $id, string $since): int
	{
		return (int) $this->db->fetchField(
			'SELECT COUNT(*) FROM reinitialisation_mot_de_passe
			WHERE utilisateur_id = ? AND created_at >= ?',
			[$id, $since]
		);
	}

	public function findPasswordReset(string $tokenHash): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT id, utilisateur_id, expire_at, used_at
			FROM reinitialisation_mot_de_passe
			WHERE token_hash = ?',
			[$tokenHash]
		);
		$data = $this->rowToArray($row);
		return $data === [] ? null : $data;
	}

	public function consumePasswordReset(int $id, int $userId, string $passwordHash): void
	{
		$this->db->beginTransaction();
		try {
			$this->db->runQuery(
				'UPDATE reinitialisation_mot_de_passe
				SET used_at = datetime(\'now\')
				WHERE id = ? AND utilisateur_id = ? AND used_at IS NULL',
				[$id, $userId]
			);
			$this->db->runQuery(
				'UPDATE utilisateur SET mot_de_passe_hash = ? WHERE id = ?',
				[$passwordHash, $userId]
			);
			$this->db->commit();
		} finally {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
		}
	}

	public function createEmailVerification(int $id, string $email, string $tokenHash, string $expireAt): int
	{
		$this->db->runQuery(
			'INSERT INTO verification_email (utilisateur_id, email, token_hash, expire_at)
			VALUES (?, ?, ?, ?)',
			[$id, $email, $tokenHash, $expireAt]
		);
		return (int) $this->db->lastInsertId();
	}

	public function findEmailVerification(string $tokenHash): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT id, utilisateur_id, email, expire_at, used_at
			FROM verification_email WHERE token_hash = ?',
			[$tokenHash]
		);
		$data = $this->rowToArray($row);
		return $data === [] ? null : $data;
	}

	public function consumeEmailVerification(int $id, int $userId, string $email): void
	{
		$this->db->beginTransaction();
		try {
			$this->db->runQuery(
				'UPDATE verification_email SET used_at = datetime(\'now\')
				WHERE id = ? AND utilisateur_id = ? AND used_at IS NULL',
				[$id, $userId]
			);
			$account = $this->findActiveById($userId);
			if ($account !== null && strtolower((string) ($account['email_pending'] ?? '')) === strtolower($email)) {
				$this->db->runQuery(
					'UPDATE utilisateur SET email = ?, email_pending = NULL, email_verified_at = datetime(\'now\')
					WHERE id = ?',
					[$email, $userId]
				);
			} else {
				$this->db->runQuery(
					'UPDATE utilisateur SET email_verified_at = datetime(\'now\')
					WHERE id = ? AND lower(email) = lower(?)',
					[$userId, $email]
				);
			}
			$this->db->commit();
		} finally {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
		}
	}

	public function allAccounts(): array
	{
		$rows = $this->db->fetchAll(
			'SELECT id, nom, prenom, email, role, actif, email_verified_at
			FROM utilisateur ORDER BY nom, prenom, id'
		);
		return array_map([$this, 'rowToArray'], $rows);
	}

	public function updateRole(int $id, string $role): void
	{
		$this->db->runQuery(
			'UPDATE utilisateur SET role = ? WHERE id = ?',
			[$role, $id]
		);
	}

	private function rowToArray($row): array
	{
		if ($row instanceof Collection) {
			return $row->getData();
		}

		return is_array($row) ? $row : [];
	}
}
