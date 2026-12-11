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
			'SELECT f.id AS frais_id, f.reservation_id, f.type_frais_id, f.montant, f.date_frais,
				tf.libelle AS type_frais, r.passager_id, p.nom AS passager_name
			FROM frais f
			JOIN type_frais tf ON tf.id = f.type_frais_id
			JOIN reservation r ON r.id = f.reservation_id
			JOIN passager p ON p.id = r.passager_id
			ORDER BY f.date_frais DESC, f.id'
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function find(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT f.id AS frais_id, f.reservation_id, f.type_frais_id, f.montant, f.date_frais,
				tf.libelle AS type_frais, r.passager_id, p.nom AS passager_name
			FROM frais f
			JOIN type_frais tf ON tf.id = f.type_frais_id
			JOIN reservation r ON r.id = f.reservation_id
			JOIN passager p ON p.id = r.passager_id
			WHERE f.id = ?',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function idExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM frais WHERE id = ?',
			[$id]
		)) !== [];
	}

	public function types(): array
	{
		$rows = $this->db->fetchAll('SELECT id, libelle FROM type_frais ORDER BY libelle');
		return array_map([$this, 'rowToArray'], $rows);
	}

	public function typeExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM type_frais WHERE id = ?',
			[$id]
		)) !== [];
	}

	public function create(array $data): int
	{
		$this->db->runQuery(
			'INSERT INTO frais (reservation_id, type_frais_id, montant, date_frais)
			VALUES (?, ?, ?, ?)',
			[$data['reservation_id'], $data['type_frais_id'], $data['montant'], $data['date_frais']]
		);

		return (int) $this->db->lastInsertId();
	}

	public function update(int $id, array $data): void
	{
		$this->db->runQuery(
			'UPDATE frais SET reservation_id = ?, type_frais_id = ?, montant = ?, date_frais = ?
			WHERE id = ?',
			[$data['reservation_id'], $data['type_frais_id'], $data['montant'], $data['date_frais'], $id]
		);
	}

	public function delete(int $id): bool
	{
		$statement = $this->db->runQuery('DELETE FROM frais WHERE id = ?', [$id]);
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
