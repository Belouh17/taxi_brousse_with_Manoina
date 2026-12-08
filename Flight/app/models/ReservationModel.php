<?php

namespace app\models;

use flight\database\PdoWrapper;
use flight\util\Collection;

class ReservationModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function all(): array
	{
		$rows = $this->db->fetchAll(
			'SELECT r.reservation_id, r.chauffeur_id, r.voiture_id, r.reservation_date, r.numero_place,
				c.name AS chauffeur_name, v.make AS voiture_make, v.model AS voiture_model
			FROM reservation_place_voiture r
			LEFT JOIN chauffeur c ON c.chauffeur_id = r.chauffeur_id
			LEFT JOIN voiture v ON v.voiture_id = r.voiture_id
			ORDER BY r.reservation_date DESC, r.reservation_id'
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function find(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT r.reservation_id, r.chauffeur_id, r.voiture_id, r.reservation_date, r.numero_place,
				c.name AS chauffeur_name, v.make AS voiture_make, v.model AS voiture_model
			FROM reservation_place_voiture r
			LEFT JOIN chauffeur c ON c.chauffeur_id = r.chauffeur_id
			LEFT JOIN voiture v ON v.voiture_id = r.voiture_id
			WHERE r.reservation_id = ?',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function idExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT reservation_id FROM reservation_place_voiture WHERE reservation_id = ?',
			[$id]
		)) !== [];
	}

	public function hasFees(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT frais_id FROM frais_placement WHERE reservation_id = ? LIMIT 1',
			[$id]
		)) !== [];
	}

	public function create(array $data): void
	{
		$this->db->runQuery(
			'INSERT INTO reservation_place_voiture
				(reservation_id, chauffeur_id, voiture_id, reservation_date, numero_place)
			VALUES (?, ?, ?, ?, ?)',
			[
				$data['reservation_id'],
				$data['chauffeur_id'],
				$data['voiture_id'],
				$data['reservation_date'],
				$data['numero_place'],
			]
		);
	}

	public function update(int $id, array $data): void
	{
		$this->db->runQuery(
			'UPDATE reservation_place_voiture
			SET chauffeur_id = ?, voiture_id = ?, reservation_date = ?, numero_place = ?
			WHERE reservation_id = ?',
			[
				$data['chauffeur_id'],
				$data['voiture_id'],
				$data['reservation_date'],
				$data['numero_place'],
				$id,
			]
		);
	}

	public function delete(int $id): bool
	{
		$statement = $this->db->runQuery(
			'DELETE FROM reservation_place_voiture WHERE reservation_id = ?',
			[$id]
		);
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
