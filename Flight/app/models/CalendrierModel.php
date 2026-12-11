<?php

namespace app\models;

use flight\database\PdoWrapper;
use flight\util\Collection;

class CalendrierModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function upcomingBetween(string $start, string $end): array
	{
		$rows = $this->db->fetchAll(
			'SELECT depart_id, date_jour, heure, date_depart, vehicule, type_vehicule,
				chauffeur, telephone_chauffeur, trajet, ville_depart, ville_arrivee,
				distance_km, prix_place, statut, nb_places, places_reservees, places_libres
			FROM v_calendrier_departs
			WHERE statut = \'planifie\'
				AND datetime(date_depart) >= datetime(?)
				AND datetime(date_depart) < datetime(?)
			ORDER BY date_depart, depart_id',
			[$start, $end]
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	private function rowToArray($row): array
	{
		if ($row instanceof Collection) {
			return $row->getData();
		}

		return is_array($row) ? $row : [];
	}
}
