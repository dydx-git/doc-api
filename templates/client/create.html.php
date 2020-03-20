<!-- Modal - Add New Design -->
<div class="modal fade #212121 grey darken-4" style="height: 1000px !important" id="add_new_client_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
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
                    <select class="customer-new" id="pay_m" style="width:200px;">
                        <option value="" disabled selected>Choose your option</option>
                        <option value="pp">PayPal</option>
                        <option value="cc">Credit Card</option>
                        <option value="ch">Check</option>
                        <option value="tc">Not Available</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="company_id">Company</label>
                    <select class="customer-new" id="company_id" style="width:200px;">
                        <option value="" disabled selected>Choose your option</option>
                        <?php foreach ($companies as $company) { ?>
                        <option value="<?php echo $company['id']; ?>"><?php echo $company['name']; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="company_id">Sales Rep</label>
                    <select class="customer-new" id="employee_id" style="width:200px;">
                        <option value="" disabled selected>Choose your option</option>
                        <?php foreach ($employees as $employee) { ?>
                        <option value="<?php echo $employee['id']; ?>"><?php echo $employee['name']; ?></option>
                        <?php } ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer-stylized">
                <a type="button" class="btn btn-default modal-close" data-dismiss="modal" style="margin-left: 2%">Cancel</a>
                <button class="btn btn-primary" onclick="addClient()">Add Client</button>
            </div>
        </div>
    </div>
</div>
<!-- // Modal -->