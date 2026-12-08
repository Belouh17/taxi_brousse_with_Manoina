<?php

namespace app\models;

use flight\database\PdoWrapper;
use flight\util\Collection;

class ChauffeurModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function all(): array
	{
		$rows = $this->db->fetchAll(
			'SELECT id AS chauffeur_id, nom AS name, numero_permis AS license_number,
				telephone AS phone_number, email, date_embauche AS hire_date, statut AS status
			FROM chauffeur ORDER BY nom, id'
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function find(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT id AS chauffeur_id, nom AS name, numero_permis AS license_number,
				telephone AS phone_number, email, date_embauche AS hire_date, statut AS status
			FROM chauffeur WHERE id = ?',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function licenseNumberExists(string $licenseNumber, ?int $exceptId = null): bool
	{
		$sql = 'SELECT id FROM chauffeur WHERE numero_permis = ?';
		$params = [$licenseNumber];
		if ($exceptId !== null) {
			$sql .= ' AND id <> ?';
			$params[] = $exceptId;
		}

		return $this->rowToArray($this->db->fetchRow($sql, $params)) !== [];
	}

	public function create(array $data): int
	{
		$this->db->runQuery(
			'INSERT INTO chauffeur (nom, numero_permis, telephone, email, date_embauche, statut)
			VALUES (?, ?, ?, ?, ?, ?)',
			[
				$data['name'],
				$data['license_number'],
				$data['phone_number'],
				$data['email'],
				$data['hire_date'],
				$data['status'],
			]
		);

		return (int) $this->db->lastInsertId();
	}

	public function update(int $id, array $data): void
	{
		$this->db->runQuery(
			'UPDATE chauffeur
			SET nom = ?, numero_permis = ?, telephone = ?, email = ?, date_embauche = ?, statut = ?
			WHERE id = ?',
			[
				$data['name'],
				$data['license_number'],
				$data['phone_number'],
				$data['email'],
				$data['hire_date'],
				$data['status'],
				$id,
			]
		);
	}

	public function delete(int $id): bool
	{
		$statement = $this->db->runQuery('DELETE FROM chauffeur WHERE id = ?', [$id]);
		return $statement->rowCount() > 0;
	}

	public function hasRelatedRecords(int $id): bool
	{
		$departure = $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM depart WHERE chauffeur_id = ? LIMIT 1',
			[$id]
		));

		return $departure !== [];
	}

	private function rowToArray($row): array
	{
		if ($row instanceof Collection) {
			return $row->getData();
		}

		return is_array($row) ? $row : [];
	}
}
