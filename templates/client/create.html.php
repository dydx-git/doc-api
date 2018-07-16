<!-- Modal - Add New Design -->
<div class="modal fade #212121 grey darken-4" id="add_new_client_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel">Add New Client</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="client_name">Client Name</label>
                    <input type="text" id="client_name" placeholder="Client Name" class="form-control"/>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="text" id="email" placeholder="Email" class="form-control"/>
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" placeholder="(xxx) xxx-xxxx" class="form-control"/>
                </div>
                <div class="form-group">
                    <label for="address">Address</label>
                    <input type="text" id="address" placeholder="Street, City, State " class="form-control"/>
                </div>
                <div class="form-group">
                    <label for="pay_m">Payment Method</label>
                    <select class="customer-select" id="pay_m" style="width:200px;">
                        <option value="" disabled selected>Choose your option</option>
                        <option value="pp">PayPal</option>
                        <option value="cc">Credit Card</option>
                        <option value="ch">Check</option>
                        <option value="tc">Not Available</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="company_id">Company</label>
                    <select class="customer-select" id="company_id" style="width:200px;">
                        <option value="" disabled selected>Choose your option</option>
                        <?php foreach($companies as $company): ?>
                        <option value="<?=$company['id']?>"><?=$company['name']?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="company_id">Sales Rep</label>
                    <option value="" disabled selected>Choose your option</option>
                    <select class="customer-select" id="employee_id" style="width:200px;">
                        <?php foreach($employees as $employee): ?>
                        <option value="<?=$employee['id']?>"><?=$employee['name']?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer #212121 grey darken-4">
                <a type="button" class="btn btn-default modal-close" data-dismiss="modal" style="margin-left: 2%">Cancel</a>
                <button type="button" class="btn btn-primary" onclick="addClient()">Add Client</button>
            </div>
        </div>
    </div>
</div>
<!-- // Modal -->