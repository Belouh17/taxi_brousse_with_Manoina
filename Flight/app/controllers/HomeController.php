<?php

namespace app\controllers;

use app\utils\AuthSession;
use flight\Engine;

class HomeController
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function index(): void
	{
		$this->app->render('accueil/index', ['user' => AuthSession::user()]);
	}
}
