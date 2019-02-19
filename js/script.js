serialsDict = [];
month = null;
$(document).ready(function() {
    $('.customer-select').select2({
        dropdownParent: $('#add_new_record_modal'),
        width: 'resolve',
        theme: "bootstrap"
    });
    $('.customer-new').select2({
        dropdownParent: $('#add_new_client_modal'),
        width: 'resolve',
        theme: "bootstrap"
    });
    //$('#inv_month').select2("val", moment().month()+1);
    $('#inv_month').select2({
        width: 'resolve',
        theme: "bootstrap",
    });
    $('.tooltipped').tooltip();
    $('.modal').modal();
    $('.dropdown-button').dropdown({
        inDuration: 300,
        outDuration: 225,
        constrain_width: !1,
        alignment: 'left',
        gutter: 0,
        belowOrigin: !1
    });
});

setInterval(function() {
    oTable.ajax.reload(null, !1)
}, 20000);
$.ajaxSetup({
    beforeSend: function(xmlHttpRequest) {
        NProgress.start()
    },
    complete: function() {
        NProgress.done()
    }
});

function generateAllInvoices() {
    var ask = confirm("All invoices for the previous month will be generated. Are you sure?");
    if (ask){
        $.get("public/models/generate-invoice.php");
        $.get("public/models/total.php");
        M.toast({html: 'Invoices have been successfully generated'});
    }
}

function addDesign() {
    var order_name = $("#order_name").val();
    order_name = order_name.trim();
    var client_id = $("#client_id").val();
    var price = $("#price").val();
    price = price.trim();
    var vendor = $("#vendor").val();
    var rush = $("#rush").prop('checked');
    
    if ($("#rush").prop('checked') == true){
        rush = 1;
    } else {
        rush = 0;
    }
    if (order_name == "") {
        alert("Order name field is required!")
    } else if (client_id == "") {
        alert("Client name field is required!")
    } else if (price == "") {
        alert("Price field cannot be empty")
    } else {
        $.post("/doc/public/create.php", {
            order_name: order_name,
            client_id: client_id,
            price: price,
            vendor: vendor,
            rush: rush,
        }, function(data, status) {
            $("#add_new_record_modal").modal('close');
            oTable.ajax.reload(null, !1);
            $("#order_name").val("");
            $("#client_id").val("");
            $("#price").val("");
            $("#vendor").val("")
        })
    }
}

$('#inv_month').on('select2:select', function (e) {
    var data = e.params.data;
    if (data['id'] <= moment().month()+1) {
        month = data['id'];
    } else {
        M.toast({html: 'Please select a month before ' + moment().month(moment().month()).format('MMMM')});
        $("#inv_month").val("");
    }
});

function addClient() {
    var client_name = $("#client_name").val();
    client_name = client_name.trim();
    var email = $("#email").val();
    email = email.trim();
    var phone = $("#phone").val();
    phone = phone.trim();
    var address = $("#address").val();
    address = address.trim();
    var pay_m = $("#pay_m").val();
    var company_id = $("#company_id").val();
    var employee_id = $("#employee_id").val();
    if (client_name == "") {
        alert("Client name field is required!")
    } else if (email == "") {
        alert("Email field is required!")
    } else if (company_id == "") {
        alert("Company field cannot be empty")
    } else {
        $.post("/doc/public/create.php", {
            client_name: client_name,
            email: email,
            phone: phone,
            address: address,
            pay_m: pay_m,
            company_id: company_id,
            employee_id: employee_id,
        }, function(data, status) {
            $("#add_new_client_modal").modal('close');
            cTable.api().ajax.reload();
            $("#client_name").val("");
            $("#email").val("");
            $("#phone").val("");
            $("#address").val("");
            $("#pay_m").val("");
            $("#company_id").val("")
        })
    }
}

function triggerdm() {
    $("#add_new_record_modal").modal('open')
}

function makeUL(array) {
    var list = document.createElement('ol');
    for (var i = 0; i < array.length; i++) {
        var item = document.createElement('li');
        item.appendChild(document.createTextNode(array[i]));
        list.appendChild(item)
    }
    return list
}

function findduplicate() {
    $.get("public/duplicate.php", function(data, status) {
        data = JSON.parse(data);
        var o = data;
        var arr = $.map(o, function(el) {
            return el
        })
        document.getElementById("duplicates").innerHTML = "No Duplicates Found";
        if (o.length > 0) {
            $('#duplicates').html("")
        }
        document.getElementById('duplicates').appendChild(makeUL(arr));
        document.getElementById("duplicates").style.fontSize = "medium";
        $("#show_duplicate_modal").modal('open')
    })
}

function triggercm() {
    $("#add_new_client_modal").modal('open')
}(function(window, document, undefined) {
    var factory = function($, DataTable) {
        "use strict";
        $('.search-toggle').click(function() {
            if ($('.hiddensearch').css('display') == 'none')
                $('.hiddensearch').slideDown();
            else $('.hiddensearch').slideUp();
            $('div.dataTables_filter input').focus()
        });
        $.extend(!0, DataTable.defaults, {
            dom: "<'hiddensearch'f'>" + "tr" + "<'table-footer'Blip'>",
            renderer: 'material'
        });
        $.extend(DataTable.ext.classes, {
            sWrapper: "dataTables_wrapper",
            sFilterInput: "form-control input-sm",
            sLengthSelect: "form-control input-sm"
        });
        DataTable.ext.renderer.pageButton.material = function(settings, host, idx, buttons, page, pages) {
            var api = new DataTable.Api(settings);
            var classes = settings.oClasses;
            var lang = settings.oLanguage.oPaginate;
            var btnDisplay, btnClass, counter = 0;
            var attach = function(container, buttons) {
                var i, ien, node, button;
                var clickHandler = function(e) {
                    e.preventDefault();
                    if (!$(e.currentTarget).hasClass('disabled')) {
                        api.page(e.data.action).draw(!1)
                    }
                };
                for (i = 0, ien = buttons.length; i < ien; i++) {
                    button = buttons[i];
                    if ($.isArray(button)) {
                        attach(container, button)
                    } else {
                        btnDisplay = '';
                        btnClass = '';
                        switch (button) {
                            case 'first':
                                btnDisplay = lang.sFirst;
                                btnClass = button + (page > 0 ? '' : ' disabled');
                                break;
                            case 'previous':
                                btnDisplay = '<i class="material-icons">chevron_left</i>';
                                btnClass = button + (page > 0 ? '' : ' disabled');
                                break;
                            case 'next':
                                btnDisplay = '<i class="material-icons">chevron_right</i>';
                                btnClass = button + (page < pages - 1 ? '' : ' disabled');
                                break;
                            case 'last':
                                btnDisplay = lang.sLast;
                                btnClass = button + (page < pages - 1 ? '' : ' disabled');
                                break
                        }
                        if (btnDisplay) {
                            node = $('<li>', {
                                'class': classes.sPageButton + ' ' + btnClass,
                                'id': idx === 0 && typeof button === 'string' ? settings.sTableId + '_' + button : null
                            }).append($('<a>', {
                                'href': '#',
                                'aria-controls': settings.sTableId,
                                'data-dt-idx': counter,
                                'tabindex': settings.iTabIndex
                            }).html(btnDisplay)).appendTo(container);
                            settings.oApi._fnBindAction(node, {
                                action: button
                            }, clickHandler);
                            counter++
                        }
                    }
                }
            };
            var activeEl;
            try {
                activeEl = $(document.activeElement).data('dt-idx')
            } catch (e) {}
            attach($(host).empty().html('<ul class="material-pagination"/>').children('ul'), buttons);
            if (activeEl) {
                $(host).find('[data-dt-idx=' + activeEl + ']').focus()
            }
        };
        if (DataTable.TableTools) {
            $.extend(!0, DataTable.TableTools.classes, {
                "container": "DTTT btn-group",
                "buttons": {
                    "normal": "btn btn-default",
                    "disabled": "disabled"
                },
                "collection": {
                    "container": "DTTT_dropdown dropdown-menu",
                    "buttons": {
                        "normal": "",
                        "disabled": "disabled"
                    }
                },
                "print": {
                    "info": "DTTT_print_info"
                },
                "select": {
                    "row": "active"
                }
            });
            $.extend(!0, DataTable.TableTools.DEFAULTS.oTags, {
                "collection": {
                    "container": "ul",
                    "button": "li",
                    "liner": "a"
                }
            })
        }
    };
    if (typeof define === 'function' && define.amd) {
        define(['jquery', 'datatables'], factory)
    } else if (typeof exports === 'object') {
        factory(require('jquery'), require('datatables'))
    } else if (jQuery) {
        factory(jQuery, jQuery.fn.dataTable)
    }
})(window, document);
var cTable = $('#datatable_c').dataTable({
    "pageLength": 25,
    "ordering": !1,
    "ajax": 'public/models/read.php?action=client',
    sAjaxDataProp: "",
    buttons: [],
    responsive: !0,
    "columns": [{
        "data": "name"
    }, {
        "data": "phone"
    }, {
        "data": "email"
    }, {
        "data": "employeeid",
        "bVisible": !1
    }, {
        "data": "paym",
        "bVisible": !1
    }, {
        'data': null,
        'render': function(data, type, row) {
            return '<div class="btn-group"><button id="' + row.id + '" class="editcButton btn material-icons" style="width:50%; box-shadow: none; background-color:transparent; color:orange">edit</button>' + '<button id="' + row.id + '" class="deletecButton btn material-icons" style="width:50%; box-shadow: none; background-color:transparent; color: red">delete_forever</button></div>'
        }
    }, {
        'data': null,
        'render': function(data, type, row) {
            return '<div class="btn-group"><button id="' + row.id + '" class="invoiceButton btn material-icons" style="margin-left: 70px;box-shadow: none;background-color:transparent; color:green">picture_as_pdf</button>'
        }
    }],
})
var url_string = window.location.href;
var url = new URL(url_string);
var company_url = url.searchParams.get("action");
var lTable = $('#datatable_al').dataTable({
    "pageLength": 25,
    "ordering": !1,
    "ajax": '../models/all-invoice.php',
    sAjaxDataProp: "",
    responsive: !0,
    buttons: [{
        text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
        extend: 'print',
        className: '',
        title: '',
        customize: function(win) {
            $(win.document.body).css('font-size', '10pt').prepend('<h4>Title Test</h4>', '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />');
            $(win.document.body).find('table').addClass('compact').css('font-size', 'inherit', )
        }
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
        extend: 'excelHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
        extend: 'csvHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
        extend: 'copyHtml5',
    }, ],
    "columns": [{
        "data": "clientid"
    }, {
        "data": "awss",
        render: $.fn.dataTable.render.number(',', '.', 2, '$')
    }, {
        "data": "id"
    }, {
        "data": "date",
        render: function(d) {
            return moment(d).format("MMMM")
        }
    }, {
        "data": "paym"
    }, {
        "data": "status"
    }, {
        "data": "company"
    }, ],
    columnDefs: [{
        "className": "dt-center",
        "targets": [1, 2, 3, 4, 5, 6]
    }],
})
var lTable = $('#datatable_l').dataTable({
    "pageLength": 25,
    "ordering": !1,
    "ajax": '../models/read-invoice.php?action=' + company_url,
    sAjaxDataProp: "",
    responsive: !0,
    buttons: [{
        text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
        extend: 'print',
        className: '',
        title: '',
        customize: function(win) {
            $(win.document.body).css('font-size', '10pt').prepend('<h4>Title Test</h4>', '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />');
            $(win.document.body).find('table').addClass('compact').css('font-size', 'inherit', )
        }
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
        extend: 'excelHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
        extend: 'csvHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
        extend: 'copyHtml5',
    }, ],
    "columns": [{
        "data": "clientid"
    }, {
        "data": "awss",
        render: $.fn.dataTable.render.number(',', '.', 2, '$')
    }, {
        "data": "status",
        "width": "15%"
    }, {
        "data": "id"
    }, {
        "data": "paym"
    }, {
        "data": "amount",
        render: $.fn.dataTable.render.number(',', '.', 2, '$')
    }, {
        "data": "charges",
        render: $.fn.dataTable.render.number(',', '.', 2, '$')
    }, ],
    columnDefs: [{
        "className": "dt-center",
        "targets": [1, 2, 3, 4, 5, 6]
    }],
})
var pTable = $('#datatable_p').dataTable({
    "pageLength": 10,
    "ordering": !1,
    "ajax": '../models/read-invoice.php?action=pending',
    sAjaxDataProp: "",
    responsive: !0,
    buttons: [{
        text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
        extend: 'print',
        className: '',
        title: '',
        customize: function(win) {
            $(win.document.body).css('font-size', '10pt').prepend('<h4>Title Test</h4>', '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />');
            $(win.document.body).find('table').addClass('compact').css('font-size', 'inherit', )
        }
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
        extend: 'excelHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
        extend: 'csvHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
        extend: 'copyHtml5',
    }, ],
    "columns": [{
        "data": "clientid"
    }, {
        "data": "awss",
        render: $.fn.dataTable.render.number(',', '.', 2, '$')
    }, {
        "data": "status"
    }, {
        "data": "id"
    }, {
        "data": "date",
        render: function(d) {
            return moment(d).format("MMMM")
        }
    }, {
        "data": "paym"
    }, {
        "data": "company"
    }, ],
    columnDefs: [{
        "className": "dt-center",
        "targets": [5, 6]
    }],
})
var sTable = $('#datatable_pend').dataTable({
    "pageLength": 25,
    "ordering": !1,
    "ajax": '../models/read-stats.php?action=pend',
    sAjaxDataProp: "",
    buttons: [{
        text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
        extend: 'print',
        className: '',
        title: '',
        customize: function(win) {
            $(win.document.body).css('font-size', '10pt').prepend('<h4>Title Test</h4>', '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />');
            $(win.document.body).find('table').addClass('compact').css('font-size', 'inherit', )
        }
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
        extend: 'excelHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
        extend: 'csvHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
        extend: 'copyHtml5',
    }, ],
    "columns": [{
        "data": "name"
    }, {
        "data": "clientid"
    }, {
        "data": "vendorid"
    }, {
        "data": "date",
        render: function(d) {
            return moment(d, "YYYY-MM-DD HH:mm:ss").fromNow()
        }
    }],
    columnDefs: [{
        "className": "dt-center",
        "targets": [3]
    }],
});
var rTable = $('#datatable_stat').dataTable({
    "pageLength": 25,
    "ordering": !1,
    "ajax": '../models/read-stats.php?action=stat',
    sAjaxDataProp: "",
    buttons: [{
        text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
        extend: 'print',
        className: '',
        title: '',
        customize: function(win) {
            $(win.document.body).css('font-size', '10pt').prepend('<h4>Title Test</h4>', '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />');
            $(win.document.body).find('table').addClass('compact').css('font-size', 'inherit', )
        }
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
        extend: 'excelHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
        extend: 'csvHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
        extend: 'copyHtml5',
    }, ],
    "columns": [{
        "data": "name"
    }, {
        "data": "date",
        render: function(d) {
            return moment(d, "YYYY-MM-DD HH:mm:ss").fromNow()
        }
    }],
    columnDefs: [{
        "className": "dt-center",
        "targets": [1]
    }],
});
var allOTable = $('#all-order').dataTable({
    "footerCallback": function(row, data, start, end, display) {
        var api = this.api(),
            data;
        var intVal = function(i) {
            return typeof i === 'string' ? i.replace(/[\$,]/g, '') * 1 : typeof i === 'number' ? i : 0
        };
        total = api.column(1).data().reduce(function(a, b) {
            return intVal(a) + intVal(b)
        }, 0);
        pageTotal = api.column(1, {
            page: 'current'
        }).data().reduce(function(a, b) {
            return intVal(a) + intVal(b)
        }, 0);
        $(api.column(1).footer()).html('$' + total + ' total')
    },
    "pageLength": 25,
    "ordering": !1,
    "ajax": '../models/all-read.php',
    sAjaxDataProp: "",
    buttons: [{
        text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
        extend: 'print',
        className: '',
        title: '',
        customize: function(win) {
            $(win.document.body).css('font-size', '10pt').prepend('<h4>Title Test</h4>', '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />');
            $(win.document.body).find('table').addClass('compact').css('font-size', 'inherit', )
        }
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
        extend: 'excelHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
        extend: 'csvHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
        extend: 'copyHtml5',
    }, ],
    "columns": [{
        "data": "name"
    }, {
        "data": "price",
        render: $.fn.dataTable.render.number(',', '.', 2, '$')
    }, {
        "data": "clientid"
    }, {
        "data": "vendorid"
    }, {
        "data": "date",
        render: function(d) {
            return moment(d).format('Do MMMM YYYY')
        },
    }, ],
    bAutoWidth: !1,
    columnDefs: [{
        "className": "text-center",
        "targets": "_all"
    }, {
        "searchable": !0,
        "orderable": !1,
        "targets": 0
    }, {
        targets: 0
    }, ]
});
var oTable = $('#datatable').DataTable({
    "pageLength": 20,
    "order": [0, 'desc'],
    "ajax": 'public/models/read.php?action=design',
    sAjaxDataProp: "",
    rowReorder: true,
    buttons: [{
        text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
        extend: 'print',
        className: '',
        title: '',
        customize: function(win) {
            $(win.document.body).css('font-size', '10pt').prepend('<h4>Title Test</h4>', '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />');
            $(win.document.body).find('table').addClass('compact').css('font-size', 'inherit', )
        }
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
        extend: 'excelHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
        extend: 'csvHtml5',
    }, {
        text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
        extend: 'copyHtml5',
    }, ],
    "columns": [{   
        "data": "serial",
    }, {
        "data": 'name'
    }, {
        "data": "price",
        render: $.fn.dataTable.render.number(',', '.', 2, '$')
    }, {
        "data": "clientid"
    }, {
        "data": "vendorid"
    }, {
        "data": "date",
        render: function(d) {
            return moment(d, "YYYY-MM-DD HH:mm:ss").fromNow()
        }
    }, {
        "data": "stat",
        "bVisible": !1,
    }, {
        "data": "status"
    }, {
        'data': null,
        'render': function(data, type, row) {
            return '<button id="' + row.id + '" class="editButton btn z-depth-0 material-icons" style="background-color:transparent; color:orange">edit</button>' + '<button id="' + row.id + '" class="deleteButton z-depth-0 btn material-icons" style="background-color:transparent; color: red">delete_forever</button>'
        }
    }, ],
    rowReorder: {
            dataSrc: 'serial',
            selector: 'tr.move td:nth-child(6)',
            snapX: 10
        },
    bAutoWidth: !1,
    columnDefs: [{ 
        "orderable": false, "className": 'reorder', "targets": 5
    }, {
        "className": "text-center",
        "targets": [0, 1, 2, 3, 4, 6, 7, 8]
    }, {
        "searchable": !0,
        "orderable": false,
        "targets": [1, 2, 3, 4, 6, 7]
    }, {
        targets: 0,
        width: "0%"
    }, ],
    createdRow: function ( row, data, dataIndex, cells ) {
                if ( data['stat'] === 'pending' ) {
                  $(row).addClass('move')
                }
      }
});

oTable.on('row-reorder', function ( e, diff, edit) {
    for (var i = 0; i < diff.length; i++) {
        var rowData = oTable.row( diff[i].node ).data();
        serialsDict.push({
            oldData: rowData['id'],
            newData: diff[i].newData
        });
    }
});

oTable.on('draw', function () {
    $.post("public/update.php?action=reorder", {
        serialsDict: serialsDict
    }, function(data, status) {
        console.log(data);
        console.log('Was redrawn');
    })
});

$('#datatable').on('click', 'button.deleteButton', function() {
    var id = $(this).attr('id');
    var ask = confirm("You sure you want to delete?");
    if (ask){
        $.post("public/delete.php?action=design", {
        id: id
        }, function(data, status) {
            oTable.ajax.reload()
        })
    }
});
$('#datatable_c').on('click', 'button.invoiceButton', function() {
    var id = $(this).attr('id');
    window.open('/doc/public/views/invoice.php?id=' + id + '&month=' + month)
});
$('#datatable_c').on('click', 'button.deletecButton', function() {
    var id = $(this).attr('id');
    $.post("public/delete.php?action=client", {
        id: id
    }, function(data, status) {
        cTable.api().ajax.reload();
    })
});

function Status(id) {
    $.post("public/status.php", {
        id: id
    }, function(data, status) {
        oTable.ajax.reload(null, !1)
    })
}

function InvStatus(id) {
    $.post("../status.php?action=collection", {
        id: id
    }, function(data, status) {
        lTable.api().ajax.reload();
        pTable.api().ajax.reload()
    })
}

function UpdateDesignDetails() {
    var order_name = $("#update_order_name").val();
    order_name = order_name.trim();
    var client_id = $("#update_client_id").val();
    var price = $("#update_price").val();
    price = price.trim();
    var vendor = $("#update_vendor").val();
    var date = $("#update_date").val();
    date = date.trim();
    if (order_name == "") {
        alert("Order name field is required!")
    } else if (client_id == "") {
        alert("Client name field is required!")
    } else if (price == "") {
        alert("Price field cannot be empty")
    } else {
        var id = $("#hidden_design_id").val();
        $.post("public/update.php?action=design", {
            id: id,
            order_name: order_name,
            client_id: client_id,
            price: price,
            vendor: vendor,
            date: date
        }, function(data, status) {
            $("#update_design_modal").modal('close');
            $('#lean-overlay').remove();
            oTable.ajax.reload(null, !1)
        })
    }
}
$('#datatable').on('click', 'button.editButton', function() {
    var id = $(this).attr('id');
    $.post("public/details.php?action=design", {
        id: id
    }, function(data, status) {
        var design = JSON.parse(data);
        $("#hidden_design_id").val(id);
        $("#update_order_name").val(design.name);
        $("#update_client_id").val(design.clientid).select2({
            dropdownParent: $('#update_design_modal')
        });
        $("#update_price").val(design.price);
        $("#update_vendor").val(design.vendorid).select2({
            dropdownParent: $('#update_design_modal')
        });
        $("#update_date").val(design.date)
    });
    $("#update_design_modal").modal('open')
});
$('#datatable_c').on('click', 'button.editcButton', function() {
    var id = $(this).attr('id');
    $.post("public/details.php?action=client", {
        id: id
    }, function(data, status) {
        var client = JSON.parse(data);
        $("#hidden_client_id").val(id);
        $("#update_client_name").val(client.name);
        $("#update_client_email").val(client.email);
        $("#update_client_phone").val(client.phone);
        $("#update_client_address").val(client.address);
        $("#update_paym").val(client.paym).select2({
            dropdownParent: $('#update_client_modal')
        });
        $("#update_company").val(client.companyid).select2({
            dropdownParent: $('#update_client_modal')
        });
        $("#update_employee").val(client.employeeid).select2({
            dropdownParent: $('#update_client_modal')
        })
    });
    $("#update_client_modal").modal('open')
});

function UpdateClientDetails() {
    var client_name = $("#update_client_name").val();
    client_name = client_name.trim();
    var client_email = $("#update_client_email").val();
    client_email = client_email.trim();
    var client_phone = $("#update_client_phone").val();
    client_phone = client_phone.trim();
    var client_address = $("#update_client_address").val();
    client_address = client_address.trim();
    var paym = $("#update_paym").val();
    paym = paym.trim();
    var company = $("#update_company").val();
    company = company.trim();
    var employee = $("#update_employee").val();
    employee = employee.trim();
    if (client_name == "") {
        alert("Client name field is required!")
    } else if (client_email == "") {
        alert("Client email field is required!")
    } else if (company == "") {
        alert("Company field cannot be empty")
    } else {
        var id = $("#hidden_client_id").val();
        $.post("public/update.php?action=client", {
            id: id,
            client_name: client_name,
            client_email: client_email,
            client_phone: client_phone,
            client_address: client_address,
            company: company,
            employee: employee,
            paym: paym,
        }, function(data, status) {
            $("#update_client_modal").modal('open');
            $('#lean-overlay').remove()
            cTable.api().ajax.reload()
        })
    }
}