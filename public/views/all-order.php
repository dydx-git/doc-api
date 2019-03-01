<?php 
$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    include_once __DIR__ . "/../../templates/nav.html.php";
} else {
    exit("The file that you're looking for could not be found");
}
?>

<div class="container">
    <div class="row" id="admin">
        <div class="card material-table #212121 grey darken-4 col s12">
            <div class="table-header">
                <span class="table-title">All Orders from forever</span>
                <div class="actions">
                    <span class="table-title"><a href="/doc">Back to DOC</a></span>
                    <a href="#" class="search-toggle waves-effect btn-flat"><i class="material-icons" style="font-size: 32px;">search</i></a>
                </div>
            </div>
            
        <?php include __DIR__."/../../templates/design/create.html.php"?>
        <?php include __DIR__."/../../templates/design/update.html.php"?>
        <table id="all-order">
            <thead>
              <tr>
                <th>Name</th>
                <th>Price</th>
                <th>Client</th>
                <th>Vendor</th>
                <th>Date</th>
              </tr>
            </thead>
            <tfoot>
                <tr>
                    <th style="text-align:left" colspan="4"></th>
                </tr>
            </tfoot>
        </table>
        </div>
  </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
<script src='https://cdn.datatables.net/1.10.7/js/jquery.dataTables.min.js'></script>
<script src='https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.17.1/moment-with-locales.min.js'></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0-rc.2/js/materialize.min.js"></script>
<script src='https://cdn.datatables.net/buttons/1.3.1/js/buttons.html5.min.js'></script>
<script src='https://cdn.datatables.net/buttons/1.3.1/js/buttons.print.min.js'></script>
<script src='https://cdn.datatables.net/buttons/1.3.1/js/dataTables.buttons.min.js'></script>
<script src='https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js'></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.6-rc.0/js/select2.min.js"></script>
<script  src="/doc/js/script.js"></script>