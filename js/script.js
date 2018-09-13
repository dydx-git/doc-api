$(document).ready(function() {
    $('.customer-select').select2({
        dropdownParent: $('#add_new_record_modal'),
        width: 'resolve',
        theme: "bootstrap"
    });
    $('.customer-edit').select2({
        dropdownParent: $('#update_design_modal'),
        width: 'resolve',
        theme: "bootstrap"
    });
    $('.tooltipped').tooltip();
    $('.modal').modal();
    $('.dropdown-button').dropdown({
      inDuration: 300,
      outDuration: 225,
      constrain_width: false, // Does not change width of dropdown to that of the activator
      alignment: 'left', // Aligns dropdown to left or right edge (works with constrain_width)
      gutter: 0, // Spacing from edge
      belowOrigin: false // Displays dropdown below the button
    });
});

setInterval(function() {
    oTable.api().ajax.reload(null, false);
}, 10000);

$.ajaxSetup({
    beforeSend: function(xmlHttpRequest) {
        //show the loading div here
        NProgress.start();
    },
    complete: function() {
        //remove the div here
        NProgress.done();
    }
});

// Add Record
function addDesign() {
    // get values)
    var order_name = $("#order_name").val();
    order_name = order_name.trim();
    var client_id = $("#client_id").val();
    var price = $("#price").val();
    price = price.trim();
    var vendor = $("#vendor").val();

    if (order_name == "") {
        alert("Order name field is required!");
    } else if (client_id == "") {
        alert("Client name field is required!");
    } else if (price == "") {
        alert("Price field cannot be empty");
    } else {
        // Add record
        $.post("/doc/public/create.php", {
            order_name: order_name,
            client_id: client_id,
            price: price,
            vendor: vendor,
        }, function(data, status) {
            // close the popup
            $("#add_new_record_modal").modal('close');


            // read records again
            oTable.api().ajax.reload(null, false);


            // clear fields from the popup
            $("#order_name").val("");
            $("#client_id").val("");
            $("#price").val("");
            $("#vendor").val("");
        });
    }
}

function addClient() {
    // get values)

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
        alert("Client name field is required!");
    } else if (email == "") {
        alert("Email field is required!");
    } else if (company_id == "") {
        alert("Company field cannot be empty");
    } else {
        // Add record

        $.post("/doc/public/create.php", {
            client_name: client_name,
            email: email,
            phone: phone,
            address: address,
            pay_m: pay_m,
            company_id: company_id,
            employee_id: employee_id,
        }, function(data, status) {
            // close the popup
            $("#add_new_client_modal").modal('close');

            // read records again
            cTable.api().ajax.reload();

            // clear fields from the popup
            $("#client_name").val("");
            $("#email").val("");
            $("#phone").val("");
            $("#address").val("");
            $("#pay_m").val("");
            $("#company_id").val("");
        });
    }
}

function triggerdm() {
    $("#add_new_record_modal").modal('open');
}

function makeUL(array) {
    // Create the list element:
    var list = document.createElement('ol');

    for(var i = 0; i < array.length; i++) {
        // Create the list item:
        var item = document.createElement('li');

        // Set its contents:
        item.appendChild(document.createTextNode(array[i]));

        // Add it to the list:
        list.appendChild(item);
    }

    // Finally, return the constructed list:
    return list;
}

function findduplicate(){
    $.get("public/duplicate.php",
            function(data, status) {                
                data = JSON.parse(data);
                var o = data;
                var arr = $.map(o, function(el) { return el; })
                document.getElementById("duplicates").innerHTML = "No Duplicates Found";
                if (o.length > 0){
                    $('#duplicates').html("");
                }
                document.getElementById('duplicates').appendChild(makeUL(arr));
                document.getElementById("duplicates").style.fontSize = "medium";
                $("#show_duplicate_modal").modal('open');
            }
        );
}

function triggercm() {
    $("#add_new_client_modal").modal('open');
}

(function(window, document, undefined) {

    var factory = function($, DataTable) {
        "use strict";

        $('.search-toggle').click(function() {
            if ($('.hiddensearch').css('display') == 'none')
                $('.hiddensearch').slideDown();

            else
                $('.hiddensearch').slideUp();
                $('div.dataTables_filter input').focus();
        });

        /* Set the defaults for DataTables initialisation */
        $.extend(true, DataTable.defaults, {
            dom: "<'hiddensearch'f'>" +
                "tr" +
                "<'table-footer'Blip'>",
            renderer: 'material'
        });

        /* Default class modification */
        $.extend(DataTable.ext.classes, {
            sWrapper: "dataTables_wrapper",
            sFilterInput: "form-control input-sm",
            sLengthSelect: "form-control input-sm"
        });

        /* Bootstrap paging button renderer */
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
                        api.page(e.data.action).draw(false);
                    }
                };

                for (i = 0, ien = buttons.length; i < ien; i++) {
                    button = buttons[i];

                    if ($.isArray(button)) {
                        attach(container, button);
                    } else {
                        btnDisplay = '';
                        btnClass = '';

                        switch (button) {

                            case 'first':
                                btnDisplay = lang.sFirst;
                                btnClass = button + (page > 0 ?
                                    '' : ' disabled');
                                break;

                            case 'previous':
                                btnDisplay = '<i class="material-icons">chevron_left</i>';
                                btnClass = button + (page > 0 ?
                                    '' : ' disabled');
                                break;

                            case 'next':
                                btnDisplay = '<i class="material-icons">chevron_right</i>';
                                btnClass = button + (page < pages - 1 ?
                                    '' : ' disabled');
                                break;

                            case 'last':
                                btnDisplay = lang.sLast;
                                btnClass = button + (page < pages - 1 ?
                                    '' : ' disabled');
                                break;

                        }

                        if (btnDisplay) {
                            node = $('<li>', {
                                    'class': classes.sPageButton + ' ' + btnClass,
                                    'id': idx === 0 && typeof button === 'string' ?
                                        settings.sTableId + '_' + button : null
                                })
                                .append($('<a>', {
                                        'href': '#',
                                        'aria-controls': settings.sTableId,
                                        'data-dt-idx': counter,
                                        'tabindex': settings.iTabIndex
                                    })
                                    .html(btnDisplay)
                                )
                                .appendTo(container);

                            settings.oApi._fnBindAction(
                                node, {
                                    action: button
                                }, clickHandler
                            );

                            counter++;
                        }
                    }
                }
            };

            // IE9 throws an 'unknown error' if document.activeElement is used
            // inside an iframe or frame. 
            var activeEl;

            try {
                // Because this approach is destroying and recreating the paging
                // elements, focus is lost on the select button which is bad for
                // accessibility. So we want to restore focus once the draw has
                // completed
                activeEl = $(document.activeElement).data('dt-idx');
            } catch (e) {}

            attach(
                $(host).empty().html('<ul class="material-pagination"/>').children('ul'),
                buttons
            );

            if (activeEl) {
                $(host).find('[data-dt-idx=' + activeEl + ']').focus();
            }
        };

        /*
         * TableTools Bootstrap compatibility
         * Required TableTools 2.1+
         */
        if (DataTable.TableTools) {
            // Set the classes that TableTools uses to something suitable for Bootstrap
            $.extend(true, DataTable.TableTools.classes, {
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

            // Have the collection use a material compatible drop down
            $.extend(true, DataTable.TableTools.DEFAULTS.oTags, {
                "collection": {
                    "container": "ul",
                    "button": "li",
                    "liner": "a"
                }
            });
        }

    }; // /factory

    // Define as an AMD module if possible
    if (typeof define === 'function' && define.amd) {
        define(['jquery', 'datatables'], factory);
    } else if (typeof exports === 'object') {
        // Node/CommonJS
        factory(require('jquery'), require('datatables'));
    } else if (jQuery) {
        // Otherwise simply initialise as normal, stopping multiple evaluation
        factory(jQuery, jQuery.fn.dataTable);
    }

})(window, document);

var cTable = $('#datatable_c').dataTable({
    "pageLength": 25,
    "ordering": false,
    "ajax": 'public/models/read.php?action=client',
    sAjaxDataProp: "",
    buttons: [],
    responsive: true,
    "columns": [
        { "data": "name" },
	{ "data": "phone" },
        { "data": "email" },
        { "data": "employeeid",
            "bVisible": false},
        { "data": "paym",
            "bVisible": false },
        {
            'data': null,
            'render': function(data, type, row) {
                return '<div class="btn-group"><button id="' + row.id + '" class="editcButton btn material-icons" style="width:1%; box-shadow: none; background-color:transparent; color:orange">edit</button>' +
                    '<button id="' + row.id + '" class="deletecButton btn material-icons" style="width:1%; box-shadow: none; background-color:transparent; color: red">delete_forever</button></div>'
            }
        },
        {
            'data': null,
            'render': function(data, type, row) {
                return '<div class="btn-group"><button id="' + row.id + '" class="invoiceButton btn material-icons" style="margin-left: 70px;box-shadow: none;background-color:transparent; color:green">picture_as_pdf</button>'
            }
        }
    ],
})

var url_string = window.location.href;
var url = new URL(url_string);
var company_url = url.searchParams.get("action");

var lTable = $('#datatable_al').dataTable({
    "pageLength": 25,
    "ordering": false,
    "ajax": '../models/all-invoice.php', //          TODO        //
    sAjaxDataProp: "",
    responsive: true,
    buttons: [
                         {
                                 text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
                                 extend: 'print',
                                 className: '',
                                 title: '',
                                //  autoPrint: false,
                                 customize: function ( win ) {
                                         $(win.document.body)
                                                 .css( 'font-size', '10pt' )
                                                 .prepend(
                                                         '<h4>Title Test</h4>',
                             //  Background table picture in print version is here
                                                         '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />'  
                                                 );

                                         $(win.document.body).find( 'table' )
                                                 .addClass( 'compact' )
                                                 .css( 'font-size', 'inherit',  );
                                 }
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
                             extend: 'excelHtml5',
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
                             extend: 'csvHtml5',
                         },
                         {

                             text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
                             extend: 'copyHtml5',

                         },
                 ],
    "columns": [
        { "data": "clientid" },
        {
            "data": "awss",
            render: $.fn.dataTable.render.number(',', '.', 2, '$')
        },
        { "data": "id" },
        {
            "data": "date",
            render: function(d) {
                return moment(d).format("MMMM");
            }
        },
        { "data": "paym" },
        {
            "data": "amount",
            render: $.fn.dataTable.render.number(',', '.', 2, '$')
        },
        { "data": "company" },
    ],
    columnDefs: [
        { "className": "dt-center", "targets": [1, 2, 3, 4, 5, 6] }
    ],
})

var lTable = $('#datatable_l').dataTable({
    "pageLength": 25,
    "ordering": false,
    "ajax": '../models/read-invoice.php?action=' + company_url, //          TODO        //
    sAjaxDataProp: "",
    responsive: true,
    buttons: [
                         {
                                 text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
                                 extend: 'print',
                                 className: '',
                                 title: '',
                                //  autoPrint: false,
                                 customize: function ( win ) {
                                         $(win.document.body)
                                                 .css( 'font-size', '10pt' )
                                                 .prepend(
                                                         '<h4>Title Test</h4>',
                             //  Background table picture in print version is here
                                                         '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />'  
                                                 );

                                         $(win.document.body).find( 'table' )
                                                 .addClass( 'compact' )
                                                 .css( 'font-size', 'inherit',  );
                                 }
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
                             extend: 'excelHtml5',
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
                             extend: 'csvHtml5',
                         },
                         {

                             text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
                             extend: 'copyHtml5',

                         },
                 ],
    "columns": [
        { "data": "clientid" },
        {
            "data": "awss",
            render: $.fn.dataTable.render.number(',', '.', 2, '$')
        },
        { "data": "status",
          "width": "15%" },
        { "data": "id" },
        { "data": "paym" },
        {
            "data": "amount",
            render: $.fn.dataTable.render.number(',', '.', 2, '$')
        },
        {
            "data": "charges",
            render: $.fn.dataTable.render.number(',', '.', 2, '$')
        },
    ],
    columnDefs: [
        { "className": "dt-center", "targets": [1, 2, 3, 4, 5, 6] }
    ],
})

var pTable = $('#datatable_p').dataTable({
    "pageLength": 10,
    "ordering": false,
    "ajax": '../models/read-invoice.php?action=pending', //          TODO        //
    sAjaxDataProp: "",
    responsive: true,
    buttons: [
                         {
                                 text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
                                 extend: 'print',
                                 className: '',
                                 title: '',
                                //  autoPrint: false,
                                 customize: function ( win ) {
                                         $(win.document.body)
                                                 .css( 'font-size', '10pt' )
                                                 .prepend(
                                                         '<h4>Title Test</h4>',
                             //  Background table picture in print version is here
                                                         '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />'  
                                                 );

                                         $(win.document.body).find( 'table' )
                                                 .addClass( 'compact' )
                                                 .css( 'font-size', 'inherit',  );
                                 }
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
                             extend: 'excelHtml5',
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
                             extend: 'csvHtml5',
                         },
                         {

                             text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
                             extend: 'copyHtml5',

                         },
                 ],
    "columns": [
        { "data": "clientid" },
        {
            "data": "awss",
            render: $.fn.dataTable.render.number(',', '.', 2, '$')
        },
        { "data": "status" },
        { "data": "id" },
        {
            "data": "date",
            render: function(d) {
                return moment(d).format("MMMM");
            }
        },
        { "data": "paym" },
        { "data": "company" },
    ],
    columnDefs: [
        { "className": "dt-center", "targets": [5, 6] }
    ],
})

var sTable = $('#datatable_pend').dataTable({
    "pageLength": 25,
    "ordering": false,
    "ajax": '../models/read-stats.php?action=pend',
    sAjaxDataProp: "",
    buttons: [
                         {
                                 text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
                                 extend: 'print',
                                 className: '',
                                 title: '',
                                //  autoPrint: false,
                                 customize: function ( win ) {
                                         $(win.document.body)
                                                 .css( 'font-size', '10pt' )
                                                 .prepend(
                                                         '<h4>Title Test</h4>',
                             //  Background table picture in print version is here
                                                         '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />'  
                                                 );

                                         $(win.document.body).find( 'table' )
                                                 .addClass( 'compact' )
                                                 .css( 'font-size', 'inherit',  );
                                 }
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
                             extend: 'excelHtml5',
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
                             extend: 'csvHtml5',
                         },
                         {

                             text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
                             extend: 'copyHtml5',

                         },
                 ],
    "columns": [
        {"data": "name"},
        { "data": "clientid" },
        { "data": "vendorid" },
        {
            "data": "date",
            render: function(d) {
                return moment(d, "YYYY-MM-DD HH:mm:ss").fromNow();
            }
        }
    ],
    columnDefs: [
        { "className": "dt-center", "targets": [3] }
    ],
});

var rTable = $('#datatable_stat').dataTable({
    "pageLength": 25,
    "ordering": false,
    "ajax": '../models/read-stats.php?action=stat',
    sAjaxDataProp: "",
    buttons: [
                         {
                                 text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
                                 extend: 'print',
                                 className: '',
                                 title: '',
                                //  autoPrint: false,
                                 customize: function ( win ) {
                                         $(win.document.body)
                                                 .css( 'font-size', '10pt' )
                                                 .prepend(
                                                         '<h4>Title Test</h4>',
                             //  Background table picture in print version is here
                                                         '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />'  
                                                 );

                                         $(win.document.body).find( 'table' )
                                                 .addClass( 'compact' )
                                                 .css( 'font-size', 'inherit',  );
                                 }
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
                             extend: 'excelHtml5',
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
                             extend: 'csvHtml5',
                         },
                         {

                             text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
                             extend: 'copyHtml5',

                         },
                 ],
    "columns": [
        {"data": "name"},
        {
            "data": "date",
            render: function(d) {
                return moment(d, "YYYY-MM-DD HH:mm:ss").fromNow();
            }
        }
    ],
    columnDefs: [
        { "className": "dt-center", "targets": [1] }
    ],
});

var allOTable = $('#all-order').dataTable({
    "footerCallback": function ( row, data, start, end, display ) {
        var api = this.api(), data;

        // Remove the formatting to get integer data for summation
        var intVal = function ( i ) {
            return typeof i === 'string' ?
                i.replace(/[\$,]/g, '')*1 :
                typeof i === 'number' ?
                    i : 0;
        };

        // Total over all pages
        total = api
            .column( 1 )
            .data()
            .reduce( function (a, b) {
                return intVal(a) + intVal(b);
            }, 0 );

        // Total over this page
        pageTotal = api
            .column( 1, { page: 'current'} )
            .data()
            .reduce( function (a, b) {
                return intVal(a) + intVal(b);
            }, 0 );

        // Update footer
        $( api.column( 1 ).footer() ).html(
            '$'+ total +' total'
        );
    },
    "pageLength": 25,
    "ordering": false,
    "ajax": '../models/all-read.php',
    sAjaxDataProp: "",
    buttons: [
                         {
                                 text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
                                 extend: 'print',
                                 className: '',
                                 title: '',
                                //  autoPrint: false,
                                 customize: function ( win ) {
                                         $(win.document.body)
                                                 .css( 'font-size', '10pt' )
                                                 .prepend(
                                                         '<h4>Title Test</h4>',
                             //  Background table picture in print version is here
                                                         '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />'  
                                                 );

                                         $(win.document.body).find( 'table' )
                                                 .addClass( 'compact' )
                                                 .css( 'font-size', 'inherit',  );
                                 }
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
                             extend: 'excelHtml5',
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
                             extend: 'csvHtml5',
                         },
                         {

                             text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
                             extend: 'copyHtml5',

                         },
                 ],
    "columns": [
        { "data": "name" },
        {
            "data": "price",
            render: $.fn.dataTable.render.number(',', '.', 2, '$')
        },
        { "data": "clientid" },
        { "data": "vendorid" },
        {"data": "date",
            render: function(d) {
                return moment(d).format('Do MMMM YYYY');
            },
        },
    ],
    bAutoWidth: false,
    columnDefs: [
        { "className": "text-center", "targets": "_all" },
        {
            "searchable": true,
            "orderable": false,
            "targets": 0
        },
        {
            targets: 0 //la primer columna tendra una anchura del  20% de la tabla
        },
    ]
});

var oTable = $('#datatable').dataTable({
    "pageLength": 15,
    "ordering": false,
    "ajax": 'public/models/read.php?action=design',
    sAjaxDataProp: "",
    buttons: [
                         {
                                 text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
                                 extend: 'print',
                                 className: '',
                                 title: '',
                                //  autoPrint: false,
                                 customize: function ( win ) {
                                         $(win.document.body)
                                                 .css( 'font-size', '10pt' )
                                                 .prepend(
                                                         '<h4>Title Test</h4>',
                             //  Background table picture in print version is here
                                                         '<img src="http://i.imgur.com/w931ov4.png" style="position: fixed;  top: 50%;  left: 50%;  transform: translate(-50%, -50%);" />'  
                                                 );

                                         $(win.document.body).find( 'table' )
                                                 .addClass( 'compact' )
                                                 .css( 'font-size', 'inherit',  );
                                 }
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
                             extend: 'excelHtml5',
                         },
                         {
                             text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
                             extend: 'csvHtml5',
                         },
                         {

                             text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
                             extend: 'copyHtml5',

                         },
                 ],
    "columns": [
        { "data": "name" },
        {
            "data": "price",
            render: $.fn.dataTable.render.number(',', '.', 2, '$')
        },
        { "data": "clientid" },
        { "data": "vendorid" },
        {
            "data": "date",
            render: function(d) {
                return moment(d, "YYYY-MM-DD HH:mm:ss").fromNow();
            }
        },
        {"data": "date",
            render: function(d) {
                return moment(d).format('Do MMMM YYYY');
            },
            "bVisible": false,
        },
        { "data": "status" },

        {
            'data': null,
            'render': function(data, type, row) {
                return '<button id="' + row.id + '" class="editButton btn z-depth-0 material-icons" style="background-color:transparent; color:orange">edit</button>' +
                    '<button id="' + row.id + '" class="deleteButton z-depth-0 btn material-icons" style="background-color:transparent; color: red">delete_forever</button>'
            }
        },
    ],
    bAutoWidth: false,
    columnDefs: [
        { "className": "text-center", "targets": "_all" },
        {
            "searchable": true,
            "orderable": false,
            "targets": 0
        },
        {
            targets: 0 //la primer columna tendra una anchura del  20% de la tabla
        },
    ]
});

$('#datatable').on('click', 'button.deleteButton', function() {
    var id = $(this).attr('id');
    $.post("public/delete.php?action=design", {
            id: id
        },
        function(data, status) {
            // reload
            oTable.api().ajax.reload();
        }
    );
});

$('#datatable_c').on('click', 'button.invoiceButton', function() {
    var id = $(this).attr('id');
    window.open('/doc/public/views/invoice.php?id=' + id);
});

$('#datatable_c').on('click', 'button.deletecButton', function() {
    var id = $(this).attr('id');
    $.post("public/delete.php?action=client", {
            id: id
        },
        function(data, status) {
            // reload
            console.log(data);
            cTable.api().ajax.reload();
            console.log('Delete was called');
        }
    );
});

function Status(id) {
    $.post("public/status.php", {
            id: id
        },
        function(data, status) {
            // reload
            oTable.api().ajax.reload(null, false);
        }
    );
}

function InvStatus(id) {
    $.post("../status.php?action=collection", {
            id: id
        },
        function(data, status) {
            // reload
            lTable.api().ajax.reload();
            pTable.api().ajax.reload();
        }
    );
}

function UpdateDesignDetails() {
    // get values
    var order_name = $("#update_order_name").val();
    order_name = order_name.trim();
    var client_id = $("#update_client_id").val();
    var price = $("#update_price").val();
    price = price.trim();
    var vendor = $("#update_vendor").val();
    var date = $("#update_date").val();
    date = date.trim();


    if (order_name == "") {
        alert("Order name field is required!");
    } else if (client_id == "") {
        alert("Client name field is required!");
    } else if (price == "") {
        alert("Price field cannot be empty");
    } else {
        // Update the details by requesting to the server using ajax
        var id = $("#hidden_design_id").val();
        console.log(id)
        $.post("public/update.php?action=design", {

                id: id,
                order_name: order_name,
                client_id: client_id,
                price: price,
                vendor: vendor,
                date: date
            },
            function(data, status) {
                // hide modal popup
                $("#update_design_modal").modal('close');
                $('#lean-overlay').remove();
                    // reload
                oTable.api().ajax.reload(null, false);
            }
        );
    }
}

// Get Details for the order
$('#datatable').on('click', 'button.editButton', function() {
    var id = $(this).attr('id');
    $.post("public/details.php?action=design", {
            id: id
        },
        function(data, status) {
            // PARSE json data
            var design = JSON.parse(data);
            // Assign existing values to the modal popup fields
            //console.log(design.name);
            $("#hidden_design_id").val(id);
            $("#update_order_name").val(design.name);
            $("#update_client_id").val(design.clientid).select2({
                dropdownParent: $('#update_design_modal')
            });
            $("#update_price").val(design.price);
            $("#update_vendor").val(design.vendorid).select2({
                dropdownParent: $('#update_design_modal')
            });
            $("#update_date").val(design.date);
        }
    );
    // Open modal popup
    $("#update_design_modal").modal('open');
    //({ opacity: 0, ready: function() { $('.lean-overlay').remove(); } });
});

// Get Details for the order
$('#datatable_c').on('click', 'button.editcButton', function() {
    var id = $(this).attr('id');
    console.log(id);
    $.post("public/details.php?action=client", {
            id: id
        },
        function(data, status) {
            // PARSE json data


            var client = JSON.parse(data);
            // Assign existing values to the modal popup fields
            //console.log(design.name);
            $("#hidden_client_id").val(id);
            $("#update_client_name").val(client.name);
            $("#update_client_email").val(client.email);
            $("#update_client_phone").val(client.phone);
            $("#update_client_address").val(client.address);
            $("#update_paym").val(client.paym);
            $("#update_company").val(client.companyid);
            $("#update_employee").val(client.employeeid);
            console.log('Update was called');
        }
    );
    // Open modal popup
    $("#update_client_modal").openModal({ opacity: 0, ready: function() { $('.lean-overlay').remove(); } });

});

function UpdateClientDetails() {
    // get values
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
        alert("Client name field is required!");
    } else if (client_email == "") {
        alert("Client email field is required!");
    } else if (company == "") {
        alert("Company field cannot be empty");
    } else {
        // Update the details by requesting to the server using ajax
        var id = $("#hidden_client_id").val();
        console.log(id)
        $.post("public/update.php?action=client", {

                id: id,
                client_name: client_name,
                client_email: client_email,
                client_phone: client_phone,
                client_address: client_address,
                company: company,
                employee: employee,
                paym: paym,

            },
            function(data, status) {
                // hide modal popup
                $("#update_client_modal").modal('open');
                $('#lean-overlay').remove()
                    // reload
                cTable.api().ajax.reload();
            }
        );
    }
}