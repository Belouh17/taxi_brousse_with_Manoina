<?php

namespace app\controllers;

use app\models\SecurityModel;
use flight\Engine;

class AdminJournalController
{
	private Engine $app;
	private SecurityModel $security;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->security = new SecurityModel($app->db());
	}

	public function index(): void
	{
		$query = $this->app->request()->query->getData();
		$filters = [
			'action' => isset($query['action']) && is_string($query['action']) ? trim(substr($query['action'], 0, 100)) : '',
			'utilisateur' => isset($query['utilisateur']) && is_string($query['utilisateur']) ? trim(substr($query['utilisateur'], 0, 100)) : '',
			'date' => isset($query['date']) && is_string($query['date']) ? $query['date'] : '',
		];
		$page = isset($query['page']) && ctype_digit((string) $query['page']) ? max(1, (int) $query['page']) : 1;
		$perPage = 25;
		$total = $this->security->countFiltered($filters);
		$pageCount = max(1, (int) ceil($total / $perPage));
		$page = min($page, $pageCount);
		$this->app->render('admin/journal', [
			'entries' => $this->security->all($filters, $perPage, ($page - 1) * $perPage),
			'filters' => $filters,
			'page' => $page,
			'pageCount' => $pageCount,
			'total' => $total,
		]);
	}
}
