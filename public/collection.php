<?php
include __DIR__ . "/../includes/DatabaseConnection.php";
require __DIR__ . "/../classes/DatabaseTable.php";

$now = new DateTime();
$now->modify('-1 month');
$clientsTable = new CRUD($pdo, 'client', 'id');
$clients = $clientsTable->findAll([
    'id', 'name',
]);
include __DIR__ . "/../templates/nav.html.php"?>

<div class="container">
<div class="row #212121 grey darken-4">
  <div id="admin" class="col s12">
    <div class="card material-table #424242 grey darken-3">
      <div class="table-header">
          <span class="table-title">Collection of <?=$now->format('M Y')?></span>
        <div class="actions">
          <a type="button" onclick="triggerdm(add_new_record_modal)" class="modal-trigger waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px; color: white">add</i></a>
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
        <span class="table-title">Pending Payments</span>
        <div class="actions">
          <a type="button" onclick="triggerdm(add_new_record_modal)" class="modal-trigger waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px; color: white">add</i></a>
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
<script src='https://cdn.datatables.net/1.10.7/js/jquery.dataTables.min.js'></script>
<script src='https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.17.1/moment-with-locales.min.js'></script>
<script  src="/../doc/js/script.js"></script>
</body>