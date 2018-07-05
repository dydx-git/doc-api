<?php
  include __DIR__ . "/includes/DatabaseConnection.php";
  require __DIR__ . "/classes/DatabaseTable.php";
  $clientsTable = new CRUD($pdo, 'client', 'id');
  $companiesTable = new CRUD($pdo, 'company', 'id');
  $vendorsTable = new CRUD($pdo, 'vendor', 'id');
  $employeesTable = new CRUD($pdo, 'employee', 'id');
  $clients = $clientsTable->findAllByAlphabet([
    'id', 'name', 'paym'
  ]);
  $companies = $companiesTable->findAll(['id', 'name']);
  $vendors = $vendorsTable->findAll(['id', 'name']);
  $employees = $employeesTable->findAll(['id', 'name']);
  
  include __DIR__."/templates/nav.html.php"
?>
<!-- FAB BUTTON -->
<div class="fixed-action-btn">
  <a class="btn-floating btn-large red">
    <i class="large material-icons" onclick="triggerdm()">add</i>
  </a>
</div>

<div class="container">
  <div class="row" id="admin">
    <div class="card material-table #424242 grey darken-3 col s12">
      <div class="table-header">
        <?php if (!isset($_GET['action'])): ?>
          <span class="table-title">Main DOC / Designs</span>
              <div class="actions" style="margin-top: 10px">
                <span class="table-title"><a href="public/views/all-order.php" class="tooltipped" data-position="top" data-tooltip="All Orders"><i class="material-icons" style="font-size: 27px; margin-top: 3px">format_list_numbered_rtl</i></a>
                <a type="button" class="waves-effect btn-flat tooltipped" onclick="findduplicate()" style="margin-bottom: 10px" data-position="top" data-tooltip="Find Duplicates">
                  <i class="material-icons" style="font-size: 26px;">file_copy</i></a></span>
                <a type="button" onclick="triggerdm()" class="modal-trigger waves-effect btn-flat nopadding tooltipped" data-position="top" data-tooltip="Add New Design"><i class="material-icons" style="font-size: 32px; color: white">add</i></a>
                <a href="#" class="search-toggle waves-effect btn-flat nopadding tooltipped" data-position="top" data-tooltip="Search"><i class="material-icons" style="font-size: 32px;">search</i></a>
              </div>
        </div>
            <?php include __DIR__."/templates/design/create.html.php"?>
            <?php include __DIR__."/templates/design/update.html.php"?>
            <?php include __DIR__."/templates/duplicate.html.php"?>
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
            <?php elseif ($_GET['action'] == 'client'): ?>
            <span class="table-title">Clients</span>
            <div class="actions">
              <a type="button" onclick="triggercm()" class="modal-trigger waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px; color: white">person_add</i></a>
              <a href="#" class="search-toggle waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px;">search</i></a>
            </div>
        </div>
            <?php include __DIR__."/templates/client/create.html.php"?>
            <?php include __DIR__."/templates/client/update.html.php"?>
            <?php include __DIR__."/templates/design/create.html.php"?>
            <?php include __DIR__."/templates/duplicate.html.php"?>
            <table id="datatable_c">
            <thead>
              <tr>
                <th>Client</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Employee</th>
                <th>Method</th>
                <th style="text-align: center">Actions</th>
                <th style="text-align: center">Invoice</th>
              </tr>
            </thead>
          </table>
        <?php endif; ?>
    </div>
  </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
<script src='https://cdn.datatables.net/1.10.7/js/jquery.dataTables.min.js'></script>
<script src='https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.17.1/moment-with-locales.min.js'></script>
<script src='https://cdnjs.cloudflare.com/ajax/libs/materialize/0.97.0/js/materialize.min.js'></script>
<script  src="/doc/js/script.js"></script>
<script>
        $( document ).ready(function() {
            $('.dropdown-button').dropdown({
              inDuration: 300,
              outDuration: 225,
              constrain_width: false, // Does not change width of dropdown to that of the activator
              hover: false, // Activate on click
              alignment: 'left', // Aligns dropdown to left or right edge (works with constrain_width)
              gutter: 0, // Spacing from edge
              belowOrigin: false // Displays dropdown below the button
            });
        });
</script>

</body>