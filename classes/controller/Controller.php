<?php

namespace Controller;
use DatabaseConnector;
use auth\Login;

abstract class Controller
{
    protected $pdo;
    protected $authenticator;

    public function __construct() {
        $dbConnector = new DatabaseConnector();
        $this->pdo = $dbConnector->getPdo();
        $this->authenticator = new Login($this->pdo);
    }

    abstract public function readAction();
}