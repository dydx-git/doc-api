<?php

namespace Controller;
use DatabaseConnector;
use auth\Login;
use Twig;

abstract class Controller
{
    protected $pdo;
    protected $authenticator;
    protected $twig;

    public function __construct() {
        $dbConnector = new DatabaseConnector();
        $this->pdo = $dbConnector->getPdo();
        $this->authenticator = new Login($this->pdo);

        $loader = new Twig\Loader\FilesystemLoader(__DIR__.'/../../templates');
        $this->twig = new Twig\Environment($loader, ['debug' => true]);
        $this->twig->addExtension(new \Twig\Extension\DebugExtension());
    }

    abstract public function readAction();
}