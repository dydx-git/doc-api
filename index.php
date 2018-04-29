<?php
include __DIR__ . "/includes/DatabaseConnection.php";
require __DIR__ . "/classes/DatabaseTable.php";
$clientsTable = new CRUD($pdo, 'client', 'id');
$companiesTable = new CRUD($pdo, 'company', 'id');
$vendorsTable = new CRUD($pdo, 'vendor', 'id');
$employeesTable = new CRUD($pdo, 'employee', 'id');
$clients = $clientsTable->findAll([
'id', 'name', 'paym'
]);
$companies = $companiesTable->findAll(['id', 'name']);
$vendors = $vendorsTable->findAll(['id', 'name']);
$employees = $employeesTable->findAll(['id', 'name']);

include __DIR__."/templates/nav.html.php"?>
<div class="fixed-action-btn">
  <a class="btn-floating btn-large red">
    <i class="large material-icons" onclick="triggerdm(add_new_record_modal)">add</i>
  </a>
</div>
<div class="container">
  <div class="row">
    <div id="admin" class="col s12">
      <div class="card material-table #424242 grey darken-3">
        <div class="table-header">
          <?php if (!isset($_GET['action'])): ?>
          <div class="actions">
            <a type="button" onclick="triggerdm(add_new_record_modal)" class="modal-trigger waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px; color: white">add</i></a>
            <a href="#" class="search-toggle waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px;">search</i></a>
          </div>
        </div>
        <table id="datatable">
          <thead>
            <tr>
              <th>Name</th>
              <th>Price</th>
              <th>Client</th>
              <th>Vendor</th>
              <th>Time</th>
              <th>Date</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
        </table>
      </div>
      <?php include __DIR__."/templates/design/create.html.php"?>
      <?php include __DIR__."/templates/design/update.html.php"?>
      <?php elseif ($_GET['action'] == 'client'): ?>
      <div class="actions">
        <a type="button" onclick="triggercm()" class="modal-trigger waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px; color: white">person_add</i></a>
        <a href="#" class="search-toggle waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px;">search</i></a>
      </div>
    </div>
    <table id="datatable_c">
      <thead>
        <tr>
          <th>Client</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Method</th>
          <th style="text-align: center">Actions</th>
          <th style="text-align: center">Invoice</th>
        </tr>
      </thead>
    </table>
  </div>
  
  <?php include __DIR__."/templates/client/update.html.php"?>
  <?php include __DIR__."/templates/client/create.html.php"?>
  <?php endif; ?>
</div>
</div>
</div>
<?php include __DIR__."/templates/design/create.html.php"?>
<?php include __DIR__."/templates/design/update.html.php"?>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
<script src='https://cdn.datatables.net/1.10.7/js/jquery.dataTables.min.js'></script>
<script src='https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.17.1/moment-with-locales.min.js'></script>
<script src='https://cdnjs.cloudflare.com/ajax/libs/materialize/0.97.0/js/materialize.min.js'></script>
<script  src="/doc/js/script.js"></script>

</body>