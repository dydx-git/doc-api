<?php
include __DIR__ . "/../../../doc_includes/DatabaseConnection.php";
require __DIR__ . "/../../classes/DatabaseTable.php";
include __DIR__."/../../templates/nav.html.php"?>
<div class="row">
	<div class="admin">
		<div class="card material-table #212121 grey darken-4 col s4"
			style="margin-left: 4%;">
			<div class="table-header">
				<span class="table-title">Expected Clients</span>
			</div>
			<table id="datatable_stat">
				<thead>
					<tr>
						<th>Client</th>
						<th>Last Order Received</th>
					</tr>
				</thead>
			</table>
		</div>
		<div class="card material-table #212121 grey darken-4 col s7" style="margin-left: 1%">
			<div class="table-header">
				<span class="table-title">Pending Orders</span>
			</div>
			<table id="datatable_pend">
				<thead>
					<tr>
						<th>Order</th>
						<th>Client</th>
						<th>Vendor</th>
						<th>Time</th>
					</tr>
				</thead>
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
</body>