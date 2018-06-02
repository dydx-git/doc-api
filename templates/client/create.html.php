<!-- Modal - Add New Design -->
<div class="modal fade #212121 grey darken-4" id="add_new_client_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="myModalLabel">Add New Design</h4>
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
                        <option value="pp">PayPal</option>
                        <option value="cc">Credit Card</option>
                        <option value="ch">Check</option>
                        <option value="tc">Not Available</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="company_id">Company</label>
                    <select class="customer-select" id="company_id" style="width:200px;">
                        <?php foreach($companies as $company): ?>
                        <option value="<?=$company['id']?>"><?=$company['name']?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="company_id">Sales Rep</label>
                    <select class="customer-select" id="employee_id" style="width:200px;">
                        <?php foreach($employees as $employee): ?>
                        <option value="<?=$employee['id']?>"><?=$employee['name']?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer #212121 grey darken-4">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="addClient()">Add Client</button>
            </div>
        </div>
    </div>
</div>
<!-- // Modal -->