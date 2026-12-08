<?php

namespace app\models;

use flight\database\PdoWrapper;
use flight\util\Collection;

class FraisPlacementModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function all(): array
	{
		$rows = $this->db->fetchAll(
			'SELECT f.frais_id, f.reservation_id, f.montant, f.date_frais,
				r.reservation_date, r.numero_place
			FROM frais_placement f
			LEFT JOIN reservation_place_voiture r ON r.reservation_id = f.reservation_id
			ORDER BY f.date_frais DESC, f.frais_id'
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function find(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT f.frais_id, f.reservation_id, f.montant, f.date_frais,
				r.reservation_date, r.numero_place
			FROM frais_placement f
			LEFT JOIN reservation_place_voiture r ON r.reservation_id = f.reservation_id
			WHERE f.frais_id = ?',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function idExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT frais_id FROM frais_placement WHERE frais_id = ?',
			[$id]
		)) !== [];
	}

	public function create(array $data): void
	{
		$this->db->runQuery(
			'INSERT INTO frais_placement (frais_id, reservation_id, montant, date_frais)
			VALUES (?, ?, ?, ?)',
			[
				$data['frais_id'],
				$data['reservation_id'],
				$data['montant'],
				$data['date_frais'],
			]
		);
	}

	public function update(int $id, array $data): void
	{
		$this->db->runQuery(
			'UPDATE frais_placement
			SET reservation_id = ?, montant = ?, date_frais = ?
			WHERE frais_id = ?',
			[
				$data['reservation_id'],
				$data['montant'],
				$data['date_frais'],
				$id,
			]
		);
	}

	public function delete(int $id): bool
	{
		$statement = $this->db->runQuery('DELETE FROM frais_placement WHERE frais_id = ?', [$id]);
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
