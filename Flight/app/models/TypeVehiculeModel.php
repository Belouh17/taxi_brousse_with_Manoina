<?php

namespace app\models;

use flight\database\PdoWrapper;
use flight\util\Collection;

class TypeVehiculeModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function all(): array
	{
		$rows = $this->db->fetchAll(
			'SELECT t.id, t.nom, COUNT(v.id) AS nombre_vehicules
			FROM type_vehicule t
			LEFT JOIN vehicule v ON v.type_vehicule_id = t.id
			GROUP BY t.id, t.nom
			ORDER BY t.nom'
		);
		return array_map([$this, 'rowToArray'], $rows);
	}

	public function find(int $id): ?array
	{
		$data = $this->rowToArray($this->db->fetchRow(
			'SELECT id, nom FROM type_vehicule WHERE id = ?',
			[$id]
		));
		return $data === [] ? null : $data;
	}

	public function nameExists(string $name, ?int $exceptId = null): bool
	{
		$sql = 'SELECT id FROM type_vehicule WHERE lower(nom) = lower(?)';
		$params = [$name];
		if ($exceptId !== null) {
			$sql .= ' AND id <> ?';
			$params[] = $exceptId;
		}
		return $this->rowToArray($this->db->fetchRow($sql, $params)) !== [];
	}

	public function create(string $name): int
	{
		$this->db->runQuery('INSERT INTO type_vehicule (nom) VALUES (?)', [$name]);
		return (int) $this->db->lastInsertId();
	}

	public function update(int $id, string $name): void
	{
		$this->db->runQuery('UPDATE type_vehicule SET nom = ? WHERE id = ?', [$name, $id]);
	}

	public function hasVehicles(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM vehicule WHERE type_vehicule_id = ? LIMIT 1',
			[$id]
		)) !== [];
	}

	public function delete(int $id): bool
	{
		$statement = $this->db->runQuery('DELETE FROM type_vehicule WHERE id = ?', [$id]);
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
