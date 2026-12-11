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
			'SELECT v.id AS voiture_id, v.type_vehicule_id, v.marque AS make, v.modele AS model,
				v.annee AS year, v.nb_places, v.immatriculation AS license_plate, v.statut AS status,
				t.nom AS type_vehicule_name
			FROM vehicule v
			JOIN type_vehicule t ON t.id = v.type_vehicule_id
			ORDER BY v.immatriculation'
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function find(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT v.id AS voiture_id, v.type_vehicule_id, v.marque AS make, v.modele AS model,
				v.annee AS year, v.nb_places, v.immatriculation AS license_plate, v.statut AS status,
				t.nom AS type_vehicule_name
			FROM vehicule v
			JOIN type_vehicule t ON t.id = v.type_vehicule_id
			WHERE v.id = ?',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function idExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM vehicule WHERE id = ?',
			[$id]
		)) !== [];
	}

	public function licensePlateExists(string $plate, ?int $exceptId = null): bool
	{
		$sql = 'SELECT id FROM vehicule WHERE immatriculation = ?';
		$params = [$plate];
		if ($exceptId !== null) {
			$sql .= ' AND id <> ?';
			$params[] = $exceptId;
		}

		return $this->rowToArray($this->db->fetchRow($sql, $params)) !== [];
	}

	public function hasReservations(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM depart WHERE vehicule_id = ? LIMIT 1',
			[$id]
		)) !== [];
	}

	public function types(): array
	{
		$rows = $this->db->fetchAll('SELECT id, nom FROM type_vehicule ORDER BY nom');
		return array_map([$this, 'rowToArray'], $rows);
	}

	public function typeExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow('SELECT id FROM type_vehicule WHERE id = ?', [$id])) !== [];
	}

	public function create(array $data): int
	{
		$this->db->runQuery(
			'INSERT INTO vehicule (type_vehicule_id, immatriculation, marque, modele, annee, nb_places, statut)
			VALUES (?, ?, ?, ?, ?, ?, ?)',
			[
				$data['type_vehicule_id'],
				$data['license_plate'],
				$data['make'],
				$data['model'],
				$data['year'],
				$data['nb_places'],
				$data['status'],
			]
		);

		return (int) $this->db->lastInsertId();
	}

	public function update(int $id, array $data): void
	{
		$this->db->runQuery(
			'UPDATE vehicule
			SET type_vehicule_id = ?, immatriculation = ?, marque = ?, modele = ?, annee = ?, nb_places = ?, statut = ?
			WHERE id = ?',
			[
				$data['type_vehicule_id'],
				$data['license_plate'],
				$data['make'],
				$data['model'],
				$data['year'],
				$data['nb_places'],
				$data['status'],
				$id,
			]
		);
	}

	public function delete(int $id): bool
	{
		$statement = $this->db->runQuery('DELETE FROM vehicule WHERE id = ?', [$id]);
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
