<?php

namespace Controller;

use auth\Login;
use DatabaseConnector;
use Medoo\Medoo;

abstract class Controller
{
    protected $authenticator;
    protected $twig;
    protected Medoo $database;

    public function __construct()
    {
        $this->authenticator = new Login();

        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    abstract public function readAction();
}
