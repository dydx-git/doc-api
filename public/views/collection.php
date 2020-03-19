<?php
$url = 'model';
require_once __DIR__.'/../../index.php';
if ('True' == $isAuthenticated) {
    require __DIR__.'/../../vendor/autoload.php';

    $now = new DateTime();
    $now->modify('-1 month');

    include_once __DIR__.'/../../templates/nav.html.php';
} else {
    exit("The file that you're looking for could not be found");
}
?>
<div class="container">
  <div class="row">
    <div id="admin" class="col s12">
      <div class="card material-table #212121 grey darken-4">
        <div class="table-header">
          <?php if ('itec' == $_GET['action'] || 'itec' == $action) { ?>
            <span class="table-title">iTec's Collection of <?php echo $now->format('M Y'); ?></span>
          <?php } elseif ('bww' == $_GET['action'] || 'bww' == $action) { ?>
            <span class="table-title">Buffalo's Collection of <?php echo $now->format('M Y'); ?></span>
          <?php } elseif ('thread' == $_GET['action'] || 'thread' == $action) { ?>
            <span class="table-title">Thread's Collection of <?php echo $now->format('M Y'); ?></span>
          <?php }?>
          <div class="actions">
            <a href="" class="search-toggle waves-effect btn-flat nopadding"><i class="material-icons" style="font-size: 32px;" onclick="return false;">search</i></a>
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
<script>
  document.addEventListener('copy', (event) => {
    selected_invoice_num = document.getSelection();
    if (selected_invoice_num.toString().includes('#')) {
      const today = new Date();
      today.setDate(0);
      current_month = today.toLocaleString('default', { month: 'long' });
      event.clipboardData.setData('text', 'Invoice ' + document.getSelection() + ' for the month of ' + current_month + ' ' + today.getFullYear());
      event.preventDefault();
    }
  });
</script>
  </body>