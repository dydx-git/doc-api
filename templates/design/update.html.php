<!-- Modal - Update User details -->
<div class="modal fade #212121 grey darken-4" id="update_design_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel">Update</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="update_first_name">Order Name</label>
                    <input type="text" id="update_order_name" class="form-control"/>
                </div><br>
                <div class="form-group">
                    <label style="margin-right: 5px">Update Client</label>
                    <select class="customer-edit browser-default" name="Clients" id="update_client_id" style="width:200px;">
                        <option value="" disabled selected>Choose your option</option>
                        <?php foreach($clients as $client): ?>
                        <option value="<?=$client['id']?>"><?=$client['name']?></option>
                        <?php endforeach; ?>
                    </select>
                </div><br>
                <div class="form-group">
                    <label for="update_email">Price</label>
                    <input type="text" id="update_price" class="form-control"/>
                </div>
                <div class="form-group">
                    <label for="update_date">Date</label>
                    <input type="text" id="update_date" class="form-control"/>
                </div><br>
                <div class="form-group">
                    <label style="margin-right: 5px">Update Vendor</label>
                    <select class="customer-edit browser-default" name="Clients" id="update_vendor" style="width:200px;">
                        <option value="" disabled selected>Choose your option</option>
                        <?php foreach($vendors as $vendor): ?>
                        <option value="<?=$vendor['id']?>"><?=$vendor['name']?></option>
                        <?php endforeach; ?>
                    </select>
                </div><br>
            </div>
            <div class="modal-footer #212121 grey darken-4">
                <a class="btn btn-default modal-close" data-dismiss="modal" style="margin-left: 2%">Cancel</a>
                <button class="btn btn-primary" onclick="UpdateDesignDetails()" >Save Changes</button>
                <input type="hidden" id="hidden_design_id">
            </div>
        </div>
    </div>
</div>
<!-- // Modal -->