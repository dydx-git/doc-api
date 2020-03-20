<div class="container" style="margin-left: -0.01%;">
    <div class="row" id="admin" style="width: 110%; margin-left: 18%">
        <div class="card material-table #212121 grey darken-4 col s12">
            <div class="table-header">
                <span class="table-title">Main DOC / Designs</span>

                <div class="actions" style="margin-top: 10px">

                  <span class="table-title">
                    <a onclick="resetRowReorder()"
                    class="waves-effect btn-flat tooltipped"
                    data-position="top"
                    data-tooltip="Reset designs order">
                        <i class="material-icons"
                        style="font-size: 31px; padding-right: 8px">cached</i>
                    </a>
                  </span>

                  <span class="table-title">
                    <a href="design/all"
                    class="tooltipped"
                    data-position="top"
                    data-tooltip="All Orders">
                      <i class="material-icons"
                      style="font-size: 27px; margin-top: 3px">format_list_numbered_rtl</i>
                    </a>

                    <a class="waves-effect tooltipped btn"
                    onclick="findduplicate(true)"
                    style="margin-bottom: 10px; background-color:transparent; box-shadow: none  !important;"
                    data-position="top"
                    data-tooltip="Find Duplicates">
                    <span class="badge orange-text"
                          style="position: absolute; margin-left: 10%"
                          id="duplicateCount"><b></b></span>
                      <i class="material-icons"
                      style="font-size: 26px;">file_copy</i>
                    </a>
                  </span>

                  <a onclick="triggerdm()"
                  class="waves-effect btn-flat tooltipped"
                  data-position="top"
                  data-tooltip="Add New Design">
                    <i class="material-icons"
                    style="font-size: 32px; color: white; margin-bottom: 10px; background-color: transparent;">add</i>
                  </a>

                  <a href=""
                  class="search-toggle waves-effect btn-flat nopadding tooltipped"
                  data-position="top"
                  data-tooltip="Search"
                  onclick="return false">
                    <i class="material-icons"
                    style="font-size: 32px;">search</i>
                  </a>

                </div>
            </div>

            <?php include_once __DIR__ . "/../../templates/design/create.html.php";?>
            <?php include_once __DIR__ . "/../../templates/design/update.html.php";?>
            <?php include_once __DIR__ . "/../../templates/duplicate.html.php";?>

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