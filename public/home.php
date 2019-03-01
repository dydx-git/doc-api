<?php
$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . "/../classes/DatabaseTable.php";
    $clientsTable = new CRUD($pdo, 'client', 'id');
    $companiesTable = new CRUD($pdo, 'company', 'id');
    $vendorsTable = new CRUD($pdo, 'vendor', 'id');
    $employeesTable = new CRUD($pdo, 'employee', 'id');
    $clients = $clientsTable->findAll(['id', 'name', 'paym'], 'alphabet');
    $companies = $companiesTable->findAll(['id', 'name']);
    $vendors = $vendorsTable->findAll(['id', 'name']);
    $employees = $employeesTable->findAll(['id', 'name']);

    include_once __DIR__ . "/../templates/nav.html.php";
} else {
    exit("The file that you're looking for could not be found");
}
?>
<!-- FAB BUTTON -->
<div class="fixed-action-btn">
  <a class="btn-floating btn-large red">
    <i class="large material-icons" onclick="triggerdm()">add</i>
  </a>
</div>

<div class="container" style="margin-left: -0.01%;">
  <div class="row" id="admin" style="width: 110%; margin-left: 15%">
    <div class="card material-table #212121 grey darken-4 col s12">
      <div class="table-header">
        <?php if (!isset($_GET['action'])): ?>
          <span class="table-title">Main DOC / Designs</span>
              <div class="actions" style="margin-top: 10px">
                <span class="table-title">
                  <a onclick="resetRowReorder()" class="waves-effect btn-flat tooltipped" data-position="top" data-tooltip="Reset designs order">
                    <i class="material-icons" style="font-size: 31px; padding-right: 8px">sync_problem</i></a></span>
                  <span class="table-title"><a href="views/all-order.php" class="tooltipped" data-position="top" data-tooltip="All Orders"><i class="material-icons" style="font-size: 27px; margin-top: 3px">format_list_numbered_rtl</i></a>
                  <a class="waves-effect tooltipped btn" onclick="findduplicate()" style="margin-bottom: 10px; background-color:transparent; box-shadow: none  !important;" data-position="top" data-tooltip="Find Duplicates">
                    <i class="material-icons" style="font-size: 26px;">file_copy</i></a></span>
                  <a onclick="triggerdm()" class="waves-effect btn-flat tooltipped" data-position="top" data-tooltip="Add New Design"><i class="material-icons" style="font-size: 32px; color: white; margin-bottom: 10px; background-color: transparent;">add</i></a>
                  <a href="#" class="search-toggle waves-effect btn-flat nopadding tooltipped" data-position="top" data-tooltip="Search"><i class="material-icons" style="font-size: 32px;">search</i></a>
              </div>
        </div>
            <?php include __DIR__ . "/../templates/design/create.html.php"?>
            <?php include __DIR__ . "/../templates/design/update.html.php"?>
            <?php include __DIR__ . "/../templates/duplicate.html.php"?>
            <table id="datatable" class="highlight">
              <thead>
                <tr>
                  <th></th>
                  <th>Name</th>
                  <th>Price</th>
                  <th>Client</th>
                  <th>Vendor</th>
                  <th>Time</th>
                  <th>Stat</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
            </table>
            <?php elseif ($_GET['action'] == 'client'): ?>
            <span class="table-title">Clients</span>
            <div class="actions">
              <div class="form-group" style="margin-left: -10%">
                    <select id="inv_month" style="width:200px;">
                        <option value="" disabled selected>Choose Invoicing Month</option>
                        <option value="01">January</option>
                        <option value="02">February</option>
                        <option value="03">March</option>
                        <option value="04">April</option>
                        <option value="05">May</option>
                        <option value="06">June</option>
                        <option value="07">July</option>
                        <option value="08">August</option>
                        <option value="09">September</option>
                        <option value="10">October</option>
                        <option value="11">November</option>
                        <option value="12">December</option>
                    </select>
                </div>
              <a onclick="generateAllInvoices()" class="waves-effect waves-light btn N/A transparent" style="margin-left: 5%">Generate All Invoices</a>
              <a onclick="triggercm()" class="waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px; color: white">person_add</i></a>
              <a href="#" class="search-toggle waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px;">search</i></a>
            </div>
        </div>
            <?php include __DIR__ . "/../templates/client/create.html.php"?>
            <?php include __DIR__ . "/../templates/client/update.html.php"?>
            <?php include __DIR__ . "/../templates/design/create.html.php"?>
            <?php include __DIR__ . "/../templates/duplicate.html.php"?>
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
        <?php endif;?>
    </div>
  </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
<script src='https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js'></script>
<script src='https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.17.1/moment-with-locales.min.js'></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
<script src="https://cdn.datatables.net/rowreorder/1.2.5/js/dataTables.rowReorder.min.js"></script>
<script src='https://cdn.datatables.net/buttons/1.3.1/js/buttons.html5.min.js'></script>
<script src='https://cdn.datatables.net/buttons/1.3.1/js/buttons.print.min.js'></script>
<script src='https://cdn.datatables.net/buttons/1.3.1/js/dataTables.buttons.min.js'></script>
<script src='https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js'></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.6-rc.0/js/select2.min.js"></script>
<script src="/doc/js/script.js"></script>
</body>