<?php include __DIR__ . "/../templates/nav.html.php" ?>

<div class="container">
    <div class="row" id="admin">
        <div class="card material-table #424242 grey darken-3 col s12">
            <div class="table-header">
                <span class="table-title" style="margin-right: 810px;">All Orders from forever</span>
                <span class="table-title"><a href="/">Back to DOC</a></span>
                <div class="actions">
                <a href="#" class="search-toggle waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px;">search</i></a>
                </div>
            </div>
            
        <?php include __DIR__."/../templates/design/create.html.php"?>
        <?php include __DIR__."/../templates/design/update.html.php"?>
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
<script src='https://cdnjs.cloudflare.com/ajax/libs/materialize/0.97.0/js/materialize.min.js'></script>
<script  src="/doc/js/script.js"></script>