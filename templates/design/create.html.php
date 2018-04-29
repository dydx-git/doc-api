<!-- Modal - Add New Design -->
<div class="modal fade #212121 grey darken-4" id="add_new_record_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel">Add New Design</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="first_name">Order Name</label>
                    <input type="text" id="order_name" placeholder="Order Name" class="form-control"/>
                </div>
                <div class="form-group">
                    <label for="client">Client</label>
                    <select class="customer-select" name="Clients" id="client_id" style="width:200px;">
                        <?php foreach($clients as $client): ?>
                        <option value="<?=$client['id']?>"><?=$client['name']?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="email">Price</label>
                    <input type="text" id="price" placeholder="$" class="form-control"/>
                </div>
                <div class="form-group">
                    <label for="vendor">Vendor</label>
                    <select class="customer-select" name="Clients" id="vendor" style="width:200px;">
                        <?php foreach($vendors as $vendor): ?>
                        <option value="<?=$vendor['id']?>"><?=$vendor['name']?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer #212121 grey darken-4">
                <a type="button" class="btn btn-default modal-close" data-dismiss="modal" style="margin-left: 2%">Cancel</a>
                <a class="btn waves-effect waves-light" type="button" onClick="addDesign()">Add Design
                    <i class="material-icons right">send</i>
                </a>
            </div>
        </div>
    </div>
</div>
<!-- // Modal -->