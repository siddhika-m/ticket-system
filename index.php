<?php

/*
 * This file handles the UI of the Ticket Generation System.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

use PDO;

require_once __DIR__ . '/vendor/autoload.php';
require_once 'classes/Database.php';

/*
 * Get query parameter.
 */
      $q = isset($_GET["q"]) ? $_GET["q"] : "generate";

/*
 * Main class for handling ticket booking operations.
 */
class TicketBookingSystem {

  /**
   * Database connection object.
   *
   * @var \PDO
   */
  protected \PDO $pdo;

  /**
   * Available slots for 2-wheelers.
   *
   * @var int
   */
  protected int $available_2 = 0;

  /**
   * Available slots for 4-wheelers.
   *
   * @var int
   */
  protected int $available_4 = 0;

  /**
   * Stores fetched tickets.
   *
   * @var array
   */
  protected array $tickets = [];

  /*
   * Constructor for database connection.
   */
  public function __construct() {
    $db = new Database();
    $this->pdo = $db->pdo;
  }

  /**
   * Checks available parking slots based on vehicle type.
   *
   * @param string $v_type
   *   Vehicle type.
   *
   * @return int
   *   Available slot count.
   */
  public function checkAvailable($v_type): int {

    $sql = "SELECT COUNT(v_id) AS total
            FROM Ticket_details
            WHERE v_type = :type";

    $stmt = $this->pdo->prepare($sql);

    $stmt->execute([
      ':type' => $v_type,
    ]);

    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?: 0;

    /*
     * Calculate available slots.
     */
    if ($v_type === "Two") {
      $this->available_2 = 100 - $total;
      return $this->available_2;
    }
    else {
      $this->available_4 = 100 - $total;
      return $this->available_4;
    }
  }

  /**
   * Fetch all booked tickets.
   *
   * @return array
   *   Array of booked tickets.
   */
  public function fetchAll(): array {

    $sql = "SELECT *
            FROM Ticket_details
            WHERE status = :status";

    $stmt = $this->pdo->prepare($sql);

    $stmt->execute([
      ':status' => "booked",
    ]);

    $this->tickets = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    return $this->tickets;
  }

  /**
   * Generates a new parking ticket.
   */
  public function generateTicket() {

    /*
     * Execute only for POST requests.
     */
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {

      /*
       * Fetch form data.
       */
      $Vno = htmlspecialchars($_POST['Vno']);
      $v_type = $_POST['VType'];

      /*
       * Insert new ticket into database.
       */
      $sql = "INSERT INTO Ticket_details (v_no, v_type)
              VALUES (:vno, :vtype)";

      $stmt = $this->pdo->prepare($sql);

      $stmt->execute([
        ':vno' => $Vno,
        ':vtype' => $v_type,
      ]);
    }
  }
}

/*
 * Handle routing based on query parameter.
 */
switch ($q) {

  case 'refresh2':

    $controller = new TicketBookingSystem();
    $available_2 = $controller->checkAvailable("Two");

    break;

  case 'refresh4':

    $controller = new TicketBookingSystem();
    $available_4 = $controller->checkAvailable("Four");

    break;

  case 'fetch':

    $controller = new TicketBookingSystem();
    $tickets = $controller->fetchAll();

    break;

  case 'generate':

    $controller = new TicketBookingSystem();
    $controller->generateTicket();

    break;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

  <meta charset="UTF-8">

  <meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
  >

  <title>Ticket System</title>

  <link rel="stylesheet" href="css/style.css">

</head>

<body>

  <header>
    <h1>Ticket Booking System</h1>
  </header>

  <main class="container">

    <!-- Availability Section -->
    <div class="availability-section">

      <h2>Available Slots</h2>

      <form action="index.php?q=refresh4" method="post">

        <h3>
          2 Wheeler:
          <?php echo $available_2 ?? 0; ?>
        </h3>

        <button
          type="submit"
          formaction="index.php?q=refresh2"
        >
          Refresh
        </button>

        <h3>
          4 Wheeler:
          <?php echo $available_4 ?? 0; ?>
        </h3>

        <button type="submit">
          Refresh
        </button>

      </form>

    </div>

    <!-- Ticket Display Section -->
    <div class="ticket-section">

      <h2>Ticket Section</h2>

      <a href="index.php?q=fetch">
        <h3>Click to load all the tickets.</h3>
      </a>

      <?php if (!empty($tickets)): ?>

        <?php foreach ($tickets as $ticket): ?>

          <h3>
            Slot Number:
            <?php echo $ticket['slot_no']; ?>
          </h3>

          <h3>
            Vehicle Number:
            <?php echo $ticket['v_no']; ?>
          </h3>

          <h4>
            Time of Entry:
            <?php echo $ticket['entry_time']; ?>
          </h4>

          <h4>
            Status:
            <?php echo $ticket['status']; ?>
          </h4>

        <?php endforeach; ?>

      <?php endif; ?>

    </div>

    <!-- Ticket Generation Section -->
    <div class="generate-ticket">

      <h2>Generate New Ticket</h2>

      <form action="index.php?q=generate" method="post">

        <input
          type="text"
          placeholder="Enter vehicle number"
          name="Vno"
          required
        >

        <select name="VType" id="Vtype">

          <option
            value="Select Vehicle Type"
            disabled
            selected
          >
            Select Vehicle Type
          </option>

          <option value="Two-wheeler">
            Two Wheeler
          </option>

          <option value="Four-wheeler">
            Four Wheeler
          </option>

        </select>

        <button type="submit">
          Submit
        </button>

      </form>

    </div>

    <!-- Vehicle Release Section -->
    <div class="release-slot">

      <h2>Vehicle Release Slot</h2>

      <form action="/releaseV">

        <input
          type="text"
          placeholder="Enter release Vehicle no."
          name="Vno"
          required
        >

        <button type="submit">
          Submit
        </button>

      </form>

    </div>

  </main>

</body>
</html>