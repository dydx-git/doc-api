<?php
include __DIR__ . "/../../includes/DatabaseConnection.php";
require __DIR__ . "/../../classes/DatabaseTable.php";
$now = new DateTime();
$now->modify('-1 month');
$clientsTable = new CRUD($pdo, 'client', 'id');
$clients = $clientsTable->findAll([
'id', 'name',
]);
include __DIR__ . "/../../templates/nav.html.php"?>
<div class="container">
  <div class="row">
    <div id="admin" class="col s12">
      <div class="card material-table #424242 grey darken-3">
        <div class="table-header">
          <?php if ($_GET['action'] == 'itec'): ?>
            <span class="table-title">iTec's Collection of <?=$now->format('M Y')?></span>
          <?php elseif ($_GET['action'] == 'bww'): ?>
            <span class="table-title">Buffalo's Collection of <?=$now->format('M Y')?></span>
          <?php elseif ($_GET['action'] == 'thread'): ?>
            <span class="table-title">Thread's Collection of <?=$now->format('M Y')?></span>
          <?php endif; ?>
          <div class="actions">
            <a href="#" class="search-toggle waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px;">search</i></a>
          </div>
        </div>
        <table id="datatable_l">
          <thead>
            <tr>
              <th>Clients</th>
              <th>Amount Due</th>
              <th>Status</th>
              <th>Inv. Number</th>
              <th>Method</th>
              <th >W/o S. Ch.</th>
              <th>S. Charges</th>
            </tr>
          </thead>
        </table>
      </div>
      <div class="card material-table #424242 grey darken-3">
        <div class="table-header">
          <span class="table-title">Pending Payments/Bad Debt.</span>
          <div class="actions">
            <a href="#" class="search-toggle waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px;">search</i></a>
          </div>
        </div>
        <table id="datatable_p">
          <thead>
            <tr>
              <th>Clients</th>
              <th>Amount Due</th>
              <th>Status</th>
              <th>Inv. Number</th>
              <th>Month</th>
              <th>Method</th>
              <th>Company</th>
            </tr>
          </thead>
        </table>
      </div>
    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
    <script src='https://cdnjs.cloudflare.com/ajax/libs/materialize/0.97.0/js/materialize.min.js'></script>
    <script src="https://code.jquery.com/jquery-3.3.1.js"></script>
    <script src='https://cdn.datatables.net/1.10.7/js/jquery.dataTables.min.js'></script>
    <script src='https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.17.1/moment-with-locales.min.js'></script>
    <script  src="/../doc/js/script.js"></script>
    <script  src="https://cdn.datatables.net/buttons/1.5.2/js/dataTables.buttons.min.js"></script>
    <script  src="https://cdn.datatables.net/buttons/1.5.2/js/buttons.flash.min.js"></script>
    <script  src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script  src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/pdfmake.min.js"></script>
    <script  src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/vfs_fonts.js"></script>
    <script  src="https://cdn.datatables.net/buttons/1.5.2/js/buttons.print.min.js"></script>
    <script  src="https://cdn.datatables.net/buttons/1.5.2/js/buttons.html5.min.js"></script>
  </body>