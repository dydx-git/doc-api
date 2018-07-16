<!-- Modal - Update User details -->
<div class="modal fade #212121 grey darken-4" id="update_client_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel">Update</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="update_first_name">Client Name</label>
                    <input type="text" id="update_client_name" class="form-control"/>
                </div>
                <div class="form-group">
                    <label for="update_first_name">Email Address</label>
                    <input type="text" id="update_client_email" class="form-control"/>
                </div>
                <div class="form-group">
                    <label for="update_first_name">Phone Number</label>
                    <input type="text" id="update_client_phone" class="form-control"/>
                </div>
                <div class="form-group">
                    <label for="update_first_name">Address</label>
                    <input type="text" id="update_client_address" class="form-control"/>
                </div>
                <div class="form-group">
                    <label for="update_first_name">Company</label>
                    <select class="customer-select" id="update_company" style="width:200px;">
                        <option value="" disabled selected>Choose your option</option>
                        <?php foreach($companies as $company): ?>
                        <option value="<?=$company['id']?>"><?=$company['name']?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="update_first_name">Employee</label>
                    <select class="customer-select" id="update_employee" style="width:200px;">
                        <option value="" disabled selected>Choose your option</option>
                        <?php foreach($employees as $employee): ?>
                        <option value="<?=$employee['id']?>"><?=$employee['name']?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="update_vendor">Payment Method</label>
                    <select class="customer-select" name="Clients" id="update_paym" style="width:200px;">
                        <option value="" disabled selected>Choose your option</option>
                        <option value="pp">PayPal</option>
                        <option value="cc">Credit Card</option>
                        <option value="ch">Check</option>
                        <option value="tc">Not Available</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer #212121 grey darken-4">
                <a class="btn btn-default modal-close" data-dismiss="modal" style="margin-left: 2%">Cancel</a>
                <button type="button" class="btn btn-primary" onclick="UpdateClientDetails()" >Save Changes</button>
                <input type="hidden" id="hidden_client_id">
            </div>
        </div>
    </div>
</div>
<!-- // Modal -->