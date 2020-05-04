<?php

namespace Controller;

use auth\Login;
use DatabaseConnector;
use Medoo\Medoo;
use Twig;

abstract class Controller
{
    protected $pdo;
    protected $authenticator;
    protected $twig;
    protected Medoo $database;

    public function __construct()
    {
        $this->authenticator = new Login();

        $loader = new Twig\Loader\FilesystemLoader(__DIR__ . '/../../templates');
        $this->twig = new Twig\Environment($loader, ['debug' => true]);
        $this->twig->addExtension(new \Twig\Extension\DebugExtension());

        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    abstract public function readAction();
}
