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
                    <input type="text" id="update_company" class="form-control"/>
                </div>

                <div class="form-group">
                    <label for="update_first_name">Employee</label>
                    <input type="text" id="update_employee" class="form-control"/>
                </div>

                <div class="form-group">
                    <label for="update_vendor">Payment Method</label>
                    <input type="text" id="update_paym" class="form-control"/>
                </div>

            </div>
            <div class="modal-footer #212121 grey darken-4">
            <a type="button" class="btn btn-default modal-close" data-dismiss="modal" style="margin-left: 2%">Cancel</a>
                <button type="button" class="btn btn-primary" onclick="UpdateClientDetails()" >Save Changes</button>
                <input type="hidden" id="hidden_client_id">
            </div>
        </div>
    </div>
</div>
<!-- // Modal -->