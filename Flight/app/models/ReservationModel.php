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

	public function all(?int $ownerId = null): array
	{
		$sql = $this->selectSql();
		$params = [];
		if ($ownerId !== null) {
			$sql .= ' WHERE r.utilisateur_id = ?';
			$params[] = $ownerId;
		}
		$rows = $this->db->fetchAll($sql . ' ORDER BY r.date_reservation DESC, r.id', $params);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function find(int $id, ?int $ownerId = null): ?array
	{
		$sql = $this->selectSql() . ' WHERE r.id = ?';
		$params = [$id];
		if ($ownerId !== null) {
			$sql .= ' AND r.utilisateur_id = ?';
			$params[] = $ownerId;
		}
		$row = $this->db->fetchRow(
			$sql,
			$params
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function idExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM reservation WHERE id = ?',
			[$id]
		)) !== [];
	}

	public function hasPayments(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM paiement WHERE reservation_id = ? LIMIT 1',
			[$id]
		)) !== [];
	}

	public function passagers(): array
	{
		$rows = $this->db->fetchAll(
			'SELECT id, nom, telephone FROM passager
			WHERE date_suppression IS NULL ORDER BY nom, id'
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function passagerExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM passager WHERE id = ? AND date_suppression IS NULL',
			[$id]
		)) !== [];
	}

	public function utilisateurs(): array
	{
		$rows = $this->db->fetchAll(
			'SELECT id, nom, prenom FROM utilisateur
			WHERE actif = 1 ORDER BY nom, prenom, id'
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function utilisateurExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM utilisateur WHERE id = ? AND actif = 1',
			[$id]
		)) !== [];
	}

	public function departs(?int $selectedId = null): array
	{
		$sql = 'SELECT d.id, d.date_depart, d.prix_place, l.ville_depart, l.ville_arrivee,
				v.immatriculation, v.nb_places,
				(SELECT COUNT(*) FROM reservation_place rp
					WHERE rp.depart_id = d.id AND rp.statut = \'reservee\') AS places_reservees
			FROM depart d
			JOIN ligne l ON l.id = d.ligne_id
			JOIN vehicule v ON v.id = d.vehicule_id
			WHERE d.statut = \'planifie\'';
		$params = [];
		if ($selectedId !== null) {
			$sql .= ' OR d.id = ?';
			$params[] = $selectedId;
		}
		$sql .= ' ORDER BY d.date_depart, d.id';

		$rows = $this->db->fetchAll($sql, $params);
		return array_map([$this, 'rowToArray'], $rows);
	}

	public function departInfo(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT d.id, d.date_depart, d.prix_place, d.statut, v.nb_places,
				l.ville_depart, l.ville_arrivee
			FROM depart d
			JOIN ligne l ON l.id = d.ligne_id
			JOIN vehicule v ON v.id = d.vehicule_id
			WHERE d.id = ?',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function seatIsAvailable(int $departureId, int $seatNumber, ?int $exceptPlaceId = null): bool
	{
		$sql = 'SELECT id FROM reservation_place
			WHERE depart_id = ? AND numero_place = ? AND statut = \'reservee\'';
		$params = [$departureId, $seatNumber];
		if ($exceptPlaceId !== null) {
			$sql .= ' AND id <> ?';
			$params[] = $exceptPlaceId;
		}

		return $this->rowToArray($this->db->fetchRow($sql, $params)) === [];
	}

	public function create(array $data): int
	{
		$departure = $this->departInfo($data['depart_id']);
		$this->db->beginTransaction();
		try {
			$this->db->runQuery(
				'INSERT INTO reservation (passager_id, utilisateur_id, statut)
				VALUES (?, ?, ?)',
				[$data['passager_id'], $data['utilisateur_id'], $data['statut']]
			);
			$reservationId = (int) $this->db->lastInsertId();
			$this->db->runQuery(
				'INSERT INTO reservation_place
					(reservation_id, depart_id, numero_place, prix_place, poids_bagage_kg, statut)
				VALUES (?, ?, ?, ?, ?, ?)',
				[
					$reservationId,
					$data['depart_id'],
					$data['numero_place'],
					$departure['prix_place'],
					$data['poids_bagage_kg'],
					$data['statut'] === 'annulee' ? 'annulee' : 'reservee',
				]
			);
			$this->db->commit();
		} finally {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
		}

		return $reservationId;
	}

	public function update(int $id, array $data): void
	{
		$current = $this->find($id);
		$departure = $this->departInfo($data['depart_id']);
		$this->db->beginTransaction();
		try {
			$this->db->runQuery(
				'UPDATE reservation SET passager_id = ?, statut = ?
				WHERE id = ?',
				[$data['passager_id'], $data['statut'], $id]
			);
			if ($current['reservation_place_id'] === null) {
				$this->db->runQuery(
					'INSERT INTO reservation_place
						(reservation_id, depart_id, numero_place, prix_place, poids_bagage_kg, statut)
					VALUES (?, ?, ?, ?, ?, ?)',
					[
						$id,
						$data['depart_id'],
						$data['numero_place'],
						$departure['prix_place'],
						$data['poids_bagage_kg'],
						$data['statut'] === 'annulee' ? 'annulee' : 'reservee',
					]
				);
			} else {
				$this->db->runQuery(
					'UPDATE reservation_place
					SET depart_id = ?, numero_place = ?, prix_place = ?, poids_bagage_kg = ?, statut = ?
					WHERE id = ?',
					[
						$data['depart_id'],
						$data['numero_place'],
						$departure['prix_place'],
						$data['poids_bagage_kg'],
						$data['statut'] === 'annulee' ? 'annulee' : 'reservee',
						$current['reservation_place_id'],
					]
				);
			}
			$this->db->commit();
		} finally {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
		}
	}

	public function delete(int $id): bool
	{
		$statement = $this->db->runQuery('DELETE FROM reservation WHERE id = ?', [$id]);
		return $statement->rowCount() > 0;
	}

	private function selectSql(): string
	{
		return 'SELECT r.id AS reservation_id, r.passager_id, r.utilisateur_id,
				r.statut AS status, r.date_reservation,
				p.nom AS passager_name, p.telephone AS passager_telephone,
				u.nom || \' \' || u.prenom AS utilisateur_name,
				rp.id AS reservation_place_id, rp.depart_id, rp.numero_place,
				rp.prix_place, rp.poids_bagage_kg, rp.statut AS place_status,
				d.date_depart, l.ville_depart, l.ville_arrivee,
				v.immatriculation
			FROM reservation r
			JOIN passager p ON p.id = r.passager_id
			JOIN utilisateur u ON u.id = r.utilisateur_id
			LEFT JOIN reservation_place rp ON rp.id = (
				SELECT MIN(rp2.id) FROM reservation_place rp2
				WHERE rp2.reservation_id = r.id
			)
			LEFT JOIN depart d ON d.id = rp.depart_id
			LEFT JOIN ligne l ON l.id = d.ligne_id
			LEFT JOIN vehicule v ON v.id = d.vehicule_id';
	}

	private function rowToArray($row): array
	{
		if ($row instanceof Collection) {
			return $row->getData();
		}

		return is_array($row) ? $row : [];
	}
}
