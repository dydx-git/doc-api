<div class="container">
    <div class="row" id="admin">
        <div class="card material-table #212121 grey darken-4 col s12">
            <div class="table-header">
                <span class="table-title">Clients</span>

                <div class="actions" style="margin-top: 10px">

                    <div class="form-group tooltipped" data-position="top" data-tooltip="This only works for individual invoice generation">
                        <select id="inv_month" style="width:100%;">
                        <option value="0" disabled selected>Previous Invoices</option>
                        
                            {% for month in 1..12 %}
                                {% set date = month ~ "/1/2020" %}
                                <option value="{{ date|date("Y-m") }}">{{ date|date("F Y") }}</option>
                            {% endfor %}
                            {% for month in 1..12 %}
                                {% set date = month ~ "/1/2019" %}
                                <option value="{{ date|date("Y-m") }}">{{ date|date("F Y") }}</option>
                            {% endfor %}
                            {% for month in 1..12 %}
                                {% set date = month ~ "/1/2018" %}
                                <option value="{{ date|date("Y-m") }}">{{ date|date("F Y") }}</option>
                            {% endfor %}
                            <!-- <option value="01">January</option>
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
                            <option value="12">December</option> -->
                        </select>
                    </div>

                    <div class="form-group tooltipped" data-position="top" data-tooltip="This only works for individual invoice generation">
                        <select id="inv_year" style="width:100%;">
                            <option value="" disabled selected>Year</option>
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

                    <a onclick="generateAllInvoices()" class="waves-effect waves-light btn-flat white-text transparent tooltipped" data-position="top" data-tooltip="Generate Collections" style="margin-left: 5%">
                        <i class="material-icons" style="font-size: 32px; color: white">collections_bookmark</i>
                    </a>

                    <a onclick="generateInvoicePdfs()" class="waves-effect waves-light btn-flat white-text transparent tooltipped" data-position="top" data-tooltip="Download All Invoices" style="margin-left: 1%">
                        <i class="material-icons" style="font-size: 32px; color: white">picture_as_pdf</i>
                    </a>

                    <a onclick="triggercm()" class="waves-effect btn-flat nopadding">
                        <i class="material-icons" style="font-size: 32px; color: white">person_add</i>
                    </a>

                    <a href="" class="search-toggle waves-effect btn-flat nopadding" onclick="return false;">
                        <i class="material-icons" style="font-size: 32px;">search</i>
                    </a>
                </div>
            </div>

            <?php include_once __DIR__.'/../../templates/client/create.html.php'; ?>
                <?php include_once __DIR__.'/../../templates/client/update.html.php'; ?>

                    <table id="datatable_c" class="highlight">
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