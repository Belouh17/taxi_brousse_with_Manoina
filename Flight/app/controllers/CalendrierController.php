<?php

namespace app\controllers;

use app\models\CalendrierModel;
use flight\Engine;

class CalendrierController
{
	private Engine $app;
	private CalendrierModel $calendrier;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->calendrier = new CalendrierModel($app->db());
	}

	public function index(): void
	{
		$now = new \DateTimeImmutable();
		$currentMonth = $now->modify('first day of this month')->setTime(0, 0);
		$monthStart = $currentMonth;
		$error = null;
		$query = $this->app->request()->query->getData();
		$placesMax = null;
		if (isset($query['places_max'])) {
			$placesMax = filter_var($query['places_max'], FILTER_VALIDATE_INT);
			if ($placesMax === false || $placesMax < 1 || $placesMax > 3) {
				$placesMax = null;
				$error = 'Le seuil de places disponibles est invalide.';
			}
		}

		if (array_key_exists('mois', $query)) {
			$month = $query['mois'];
			if (!is_string($month) || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) !== 1) {
				$error = 'Le mois demandé est invalide.';
			} else {
				$parsedMonth = \DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
				$parseErrors = \DateTimeImmutable::getLastErrors();
				if (
					$parsedMonth === false
					|| ($parseErrors !== false && ($parseErrors['warning_count'] > 0 || $parseErrors['error_count'] > 0))
					|| $parsedMonth->format('Y-m') !== $month
				) {
					$error = 'Le mois demandé est invalide.';
				} elseif ($parsedMonth < $currentMonth) {
					$error = 'Le calendrier affiche uniquement le mois en cours et les mois à venir.';
				} else {
					$monthStart = $parsedMonth;
				}
			}
		}

		if ($error !== null) {
			$this->app->response()->status(400);
			$monthStart = $currentMonth;
		}

		$nextMonth = $monthStart->modify('+1 month');
		$rangeStart = $monthStart > $now ? $monthStart : $now;
		$departures = $this->calendrier->upcomingBetween(
			$rangeStart->format('Y-m-d H:i:s'),
			$nextMonth->format('Y-m-d H:i:s')
		);
		if ($placesMax !== null) {
			$departures = array_values(array_filter(
				$departures,
				static function (array $departure) use ($placesMax): bool {
					return (int) $departure['places_libres'] <= $placesMax;
				}
			));
		}

		$departuresByDate = [];
		foreach ($departures as &$departure) {
			$departure['display_date'] = (new \DateTimeImmutable($departure['date_depart']))->format('d/m/Y H:i');
			$departuresByDate[$departure['date_jour']][] = $departure;
		}
		unset($departure);

		$cells = array_fill(0, (int) $monthStart->format('N') - 1, null);
		$daysInMonth = (int) $monthStart->format('t');
		for ($day = 1; $day <= $daysInMonth; $day++) {
			$date = $monthStart->format('Y-m-') . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
			$cells[] = [
				'day' => $day,
				'date' => $date,
				'is_today' => $date === $now->format('Y-m-d'),
				'departures' => $departuresByDate[$date] ?? [],
			];
		}
		while (count($cells) % 7 !== 0) {
			$cells[] = null;
		}

		$monthNames = [
			'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
			'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
		];
		$monthNumber = (int) $monthStart->format('n');
		$this->app->render('calendrier/index', [
			'title' => 'Calendrier des trajets',
			'month' => $monthStart->format('Y-m'),
			'monthLabel' => ucfirst($monthNames[$monthNumber - 1]) . ' ' . $monthStart->format('Y'),
			'previousMonth' => $monthStart > $currentMonth ? $monthStart->modify('-1 month')->format('Y-m') : null,
			'nextMonth' => $nextMonth->format('Y-m'),
			'weekdays' => ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
			'cells' => $cells,
			'departures' => $departures,
			'error' => $error,
			'placesMax' => $placesMax,
		]);
	}
}
