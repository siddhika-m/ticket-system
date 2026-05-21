<?php

use PDO;
use PDOException;
class Database
{
  public $pdo;
  public $status;

  public function __construct()
  {
    try {

      $this->pdo = new PDO(
        'mysql:host=localhost;dbname=ticket_system',
        "siddhika",
        "Siddhik@9012"
      );

      $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

      $this->status = "Success";

    } catch (PDOException $e) {

      $this->status = "Database Connection Failed: " . $e->getMessage();
    }
  }
}
?>