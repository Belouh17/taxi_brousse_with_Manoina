<?php

namespace app\models;

use flight\database\PdoWrapper;

class DashboardModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function summary(string $start, string $end, ?int $ownerId): array
	{
		$ownerFilter = $ownerId === null ? '' : ' AND utilisateur_id = ?';
		$reservationParams = [$start, $end];
		$pendingParams = [$start, $end];
		$paymentParams = [$start, $end];
		if ($ownerId !== null) {
			$reservationParams[] = $ownerId;
			$pendingParams[] = $ownerId;
			$paymentParams[] = $ownerId;
		}

		return [
			'reservations' => (int) $this->db->fetchField(
				'SELECT COUNT(*) FROM reservation
				WHERE date_reservation >= ? AND date_reservation < ?' . $ownerFilter,
				$reservationParams
			),
			'pending_reservations' => (int) $this->db->fetchField(
				'SELECT COUNT(*) FROM reservation
				WHERE statut = \'en_attente\' AND date_reservation >= ? AND date_reservation < ?' . $ownerFilter,
				$pendingParams
			),
			'revenue' => (int) $this->db->fetchField(
				'SELECT COALESCE(SUM(p.montant), 0)
				FROM paiement p
				JOIN reservation r ON r.id = p.reservation_id
				WHERE p.date_paiement >= ? AND p.date_paiement < ?'
					. ($ownerId === null ? '' : ' AND r.utilisateur_id = ?'),
				$paymentParams
			),
			'departures' => (int) $this->db->fetchField(
				'SELECT COUNT(*) FROM depart
				WHERE statut = \'planifie\' AND date_depart >= ? AND date_depart < ?',
				[$start, $end]
			),
		];
	}

	public function revenueByDay(string $start, string $end, ?int $ownerId): array
	{
		$sql = 'SELECT date(p.date_paiement) AS day, COALESCE(SUM(p.montant), 0) AS revenue
			FROM paiement p
			JOIN reservation r ON r.id = p.reservation_id
			WHERE p.date_paiement >= ? AND p.date_paiement < ?';
		$params = [$start, $end];
		if ($ownerId !== null) {
			$sql .= ' AND r.utilisateur_id = ?';
			$params[] = $ownerId;
		}
		$sql .= ' GROUP BY date(p.date_paiement) ORDER BY day';

		$rows = $this->db->fetchAll($sql, $params);
		$revenue = [];
		foreach ($rows as $row) {
			$data = is_object($row) && method_exists($row, 'getData')
				? $row->getData()
				: (is_array($row) ? $row : []);
			if (isset($data['day'], $data['revenue'])) {
				$revenue[$data['day']] = (int) $data['revenue'];
			}
		}

		return $revenue;
	}

	public function alerts(string $now, string $departureEnd, string $overdueBefore, ?int $ownerId): array
	{
		$departures = $this->db->fetchAll(
			'SELECT depart_id, date_depart, trajet, places_libres
			FROM v_calendrier_departs
			WHERE statut = \'planifie\'
				AND datetime(date_depart) >= datetime(?)
				AND datetime(date_depart) < datetime(?)
				AND places_libres BETWEEN 1 AND 3
			ORDER BY date_depart, depart_id',
			[$now, $departureEnd]
		);
		$overdueSql = 'SELECT COUNT(*) FROM reservation
			WHERE statut = \'en_attente\' AND datetime(date_reservation) <= datetime(?)';
		$params = [$overdueBefore];
		if ($ownerId !== null) {
			$overdueSql .= ' AND utilisateur_id = ?';
			$params[] = $ownerId;
		}

		return [
			'low_capacity_departures' => array_map([$this, 'rowToArray'], $departures),
			'overdue_reservations' => (int) $this->db->fetchField($overdueSql, $params),
		];
	}

	private function rowToArray($row): array
	{
		if ($row instanceof \flight\util\Collection) {
			return $row->getData();
		}

		return is_array($row) ? $row : [];
	}
}
