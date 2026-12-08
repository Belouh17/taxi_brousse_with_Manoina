<?php

namespace app\models;

use flight\database\PdoWrapper;
use flight\util\Collection;

class VoitureModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function all(): array
	{
		$rows = $this->db->fetchAll(
			'SELECT v.voiture_id, v.chauffeur_id, v.make, v.model, v.year, v.license_plate, v.status,
				c.name AS chauffeur_name
			FROM voiture v
			LEFT JOIN chauffeur c ON c.chauffeur_id = v.chauffeur_id
			ORDER BY v.voiture_id'
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function find(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT v.voiture_id, v.chauffeur_id, v.make, v.model, v.year, v.license_plate, v.status,
				c.name AS chauffeur_name
			FROM voiture v
			LEFT JOIN chauffeur c ON c.chauffeur_id = v.chauffeur_id
			WHERE v.voiture_id = ?',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function idExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT voiture_id FROM voiture WHERE voiture_id = ?',
			[$id]
		)) !== [];
	}

	public function licensePlateExists(string $plate, ?int $exceptId = null): bool
	{
		$sql = 'SELECT voiture_id FROM voiture WHERE license_plate = ?';
		$params = [$plate];
		if ($exceptId !== null) {
			$sql .= ' AND voiture_id <> ?';
			$params[] = $exceptId;
		}

		return $this->rowToArray($this->db->fetchRow($sql, $params)) !== [];
	}

	public function hasReservations(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT reservation_id FROM reservation_place_voiture WHERE voiture_id = ? LIMIT 1',
			[$id]
		)) !== [];
	}

	public function create(array $data): void
	{
		$this->db->runQuery(
			'INSERT INTO voiture (voiture_id, chauffeur_id, make, model, year, license_plate, status)
			VALUES (?, ?, ?, ?, ?, ?, ?)',
			[
				$data['voiture_id'],
				$data['chauffeur_id'],
				$data['make'],
				$data['model'],
				$data['year'],
				$data['license_plate'],
				$data['status'],
			]
		);
	}

	public function update(int $id, array $data): void
	{
		$this->db->runQuery(
			'UPDATE voiture
			SET chauffeur_id = ?, make = ?, model = ?, year = ?, license_plate = ?, status = ?
			WHERE voiture_id = ?',
			[
				$data['chauffeur_id'],
				$data['make'],
				$data['model'],
				$data['year'],
				$data['license_plate'],
				$data['status'],
				$id,
			]
		);
	}

	public function delete(int $id): bool
	{
		$statement = $this->db->runQuery('DELETE FROM voiture WHERE voiture_id = ?', [$id]);
		return $statement->rowCount() > 0;
	}

	private function rowToArray($row): array
	{
		if ($row instanceof Collection) {
			return $row->getData();
		}

		return is_array($row) ? $row : [];
	}
}
