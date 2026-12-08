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
			'SELECT chauffeur_id, name, license_number, phone_number, email, hire_date, status
			FROM chauffeur ORDER BY name'
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function find(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT chauffeur_id, name, license_number, phone_number, email, hire_date, status
			FROM chauffeur WHERE chauffeur_id = ?',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function licenseNumberExists(string $licenseNumber, ?int $exceptId = null): bool
	{
		$sql = 'SELECT chauffeur_id FROM chauffeur WHERE license_number = ?';
		$params = [$licenseNumber];
		if ($exceptId !== null) {
			$sql .= ' AND chauffeur_id <> ?';
			$params[] = $exceptId;
		}

		return $this->rowToArray($this->db->fetchRow($sql, $params)) !== [];
	}

	public function create(array $data): int
	{
		$this->db->runQuery(
			'INSERT INTO chauffeur (name, license_number, phone_number, email, hire_date, status)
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
			SET name = ?, license_number = ?, phone_number = ?, email = ?, hire_date = ?, status = ?
			WHERE chauffeur_id = ?',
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
		$statement = $this->db->runQuery('DELETE FROM chauffeur WHERE chauffeur_id = ?', [$id]);
		return $statement->rowCount() > 0;
	}

	public function hasRelatedRecords(int $id): bool
	{
		$vehicle = $this->rowToArray($this->db->fetchRow(
			'SELECT voiture_id FROM voiture WHERE chauffeur_id = ? LIMIT 1',
			[$id]
		));
		$reservation = $this->rowToArray($this->db->fetchRow(
			'SELECT reservation_id FROM reservation_place_voiture WHERE chauffeur_id = ? LIMIT 1',
			[$id]
		));

		return $vehicle !== [] || $reservation !== [];
	}

	private function rowToArray($row): array
	{
		if ($row instanceof Collection) {
			return $row->getData();
		}

		return is_array($row) ? $row : [];
	}
}
