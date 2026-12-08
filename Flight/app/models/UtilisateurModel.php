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
			'SELECT id, nom, prenom, email, mot_de_passe_hash, role, actif
			FROM utilisateur WHERE lower(email) = lower(?)',
			[$email]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function findActiveById(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT id, nom, prenom, email, role, actif
			FROM utilisateur WHERE id = ? AND actif = 1',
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
			SET nom = ?, prenom = ?, email = ?, mot_de_passe_hash = ?
			WHERE id = ? AND actif = 1',
			[$data['nom'], $data['prenom'], $data['email'], $data['mot_de_passe_hash'], $id]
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
