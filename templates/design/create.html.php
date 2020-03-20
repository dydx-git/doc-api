<!-- Modal - Add New Design -->
<div class="modal fade #212121 grey darken-4" id="add_new_record_modal" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel">Add New Design</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="first_name">Order Name</label>
                    <input type="text" id="order_name" placeholder="Order Name" class="form-control" autofocus />
                </div><br>
                <div class="form-group">
                    <select class="customer-select browser-default" name="Clients" id="client_id" style="width:200px;">
                        <option value="" disabled selected>Select Client</option>
                        <?php foreach ($clients as $client) { ?>
                        <option value="<?php echo $client['id']; ?>"><?php echo $client['name']; ?></option>
                        <?php } ?>
                    </select>
                </div><br>
                <div class="form-group">
                    <label for="email">Price</label>
                    <input type="number" id="price" placeholder="$" class="form-control"/>
                </div>
                <p>
                  <label>
                    <input id="rush" type="checkbox" />
                    <span>Rush?</span>
                  </label>
                </p>
                <div class="form-group">
                    <select class="customer-select" name="Clients" id="vendor" style="width:200px;">
                        <option value="" disabled selected>Select Vendor</option>
                        <?php foreach ($vendors as $vendor) { ?>
                        <option value="<?php echo $vendor['id']; ?>"><?php echo $vendor['name']; ?></option>
                        <?php } ?>
                    </select>
                </div>
            </div><br>
            <div class="modal-footer-stylized">
                <a class="btn btn-default modal-close" data-dismiss="modal" style="margin-left: 2%">Cancel</a>
                <a class="btn waves-effect waves-light" onClick="addDesign()">Add Design
                    <i class="material-icons right">send</i>
                </a>
            </div>
        </div>
    </div>
</div>
<!-- // Modal -->