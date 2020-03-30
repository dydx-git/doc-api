serialsDict = [];
month = null;
var clipboardEvent = new ClipboardEvent("copy");
copiedData = ClipboardEvent.clipboardData;
$(document).ready(function() {
    $(".customer-select").select2({
        dropdownParent: $("#add_new_record_modal"),
        width: "resolve",
        theme: "bootstrap"
    });

    $(".customer-new").select2({
        dropdownParent: $("#add_new_client_modal"),
        width: "resolve",
        theme: "bootstrap"
    });

    $("#inv_month").select2({
        width: "resolve",
        theme: "bootstrap"
    });
    $(".tooltipped").tooltip();
    $(".modal").modal();
    $(".dropdown-button").dropdown({
        inDuration: 300,
        outDuration: 225,
        constrain_width: !1,
        alignment: "left",
        gutter: 0,
        belowOrigin: !1
    });

    $(".collection-item").mouseenter(function() {
        $(".frequencyDisplayer").show();
    });
    $(".collection-item").mouseleave(function() {
        $(".frequencyDisplayer").hide();
    });

    // this whole script is an example of bad
    // javascript
    findduplicate(false);

    document.onkeyup = function(e) {
        if (e.ctrlKey && e.shiftKey && e.which == 65) {
            triggerdm();
        }
    };
});

document.addEventListener("visibilitychange", function() {
    if (document.hidden) {
        // pass
    } else {
        reloadDatabaseTable();
    }
});

$.ajaxSetup({
    beforeSend: function(xmlHttpRequest) {
        NProgress.start();
    },
    complete: function() {
        NProgress.done();
    }
});

function changeFrequency(obj) {
    var frequency = Number($(obj).text());
    var clientID = $("#client" + obj.id).text();

    switch (frequency) {
        case 0:
            new_freq = 1;
            break;
        case 1:
            new_freq = 2;
            break;
        case 2:
            new_freq = 3;
            break;
        case 3:
            new_freq = 4;
            break;
        case 4:
            new_freq = 0;
            break;
    }

    $.post(
        "/doc/public/update.php?action=frequency", {
            id: clientID,
            frequency: new_freq
        },
        function(data, status) {
            $(obj).text(new_freq);
        }
    );
}

function generateAllInvoices() {
    var ask = confirm(
        "All invoices for the previous month will be generated. Are you sure?"
    );
    if (ask) {
        $.get("models/generate-invoice.php", function() {
            M.toast({
                html: "Invoices have been successfully generated"
            });
            $.get("models/add-revenue.php");
        });
    }
}

async function generateInvoicePdfs() {
    const is_emailing = +$("#is_emailing_on").prop("checked");
    $.get("models/generate-invoice.php?action=clientids", async function(
        clientids
    ) {
        clientids = JSON.parse(clientids);
        var ask = confirm(
            "A new tab will open up to download invoices across all companies for the previous month. This will trap your browser on one tab only. Are you sure?"
        );
        let count = 0;
        if (ask) {
            for (index = 0; index < clientids.length; ++index) {
                win = window.open(
                    "/doc/public/views/invoice.php?id=" +
                    clientids[index] +
                    "&month=" +
                    null +
                    "&emailing=" + is_emailing,
                    clientids[index]
                );
                await new Promise(resolve => setTimeout(resolve, 4000));
                count += 1;
                win.close();
            }
            if (count == clientids.length) {
                M.toast({
                    html: "All " + count + " invoices have been successfully downloaded"
                });
            } else {
                M.toast({
                    html: "Only " +
                        count +
                        " invoices were downloaded. It is recommended to use the manual approach."
                });
            }
        }
    });
}

function reloadDatabaseTable() {
    setTimeout(function() {
        oTable.ajax.reload(null, !1);
    }, 500);
}

function emailIsValid(email) {
    return /\S+@\S+\.\S+/.test(email);
}

function addDesign() {
    var order_name = $("#order_name").val();
    order_name = order_name.trim();
    order_name = capitalize(order_name);
    var client_id = $("#client_id").val();
    var price = $("#price").val();
    price = price.trim();
    var vendor = $("#vendor").val();
    var rush = $("#rush").prop("checked");

    if ($("#rush").prop("checked") == true) {
        rush = 1;
    } else {
        rush = 0;
    }
    if (order_name == "") {
        alert("Order name field is required!");
    } else if (client_id == "") {
        alert("Client name field is required!");
    } else if (price == "") {
        alert("Price field cannot be empty");
    } else {
        $.post(
            "/doc/public/create.php?action=null", {
                order_name: order_name,
                client_id: client_id,
                price: price,
                vendor: vendor,
                rush: rush
            },
            function(data, status) {
                $("#add_new_record_modal").modal("close");
                $("#order_name").val("");
                $("#price").val("");
                $("#rush").val("");
                reloadDatabaseTable();
            }
        );
    }
}

$("#inv_month").on("select2:select", function(e) {
    var data = e.params.data;
    inputDate = moment(data["id"]);
    var isbefore = inputDate.isBefore(moment());
    if (isbefore) {
        month = data["id"];
    } else {
        M.toast({
            html: "Please select a month before " +
                moment()
                .month(moment().month())
                .format("MMMM")
        });
        $("#inv_month").val();
    }
});

function addClient() {
    var client_name = $("#client_name").val();
    client_name = client_name.trim();
    client_name = capitalize(client_name);
    var email = $("#email").val();
    email = email.trim();
    var phone = $("#phone").val();
    phone = phone.trim();
    var address = $("#address").val();
    address = address.trim();
    address = capitalize(address);
    var pay_m = $("#pay_m").val();
    var company_id = $("#company_id").val();
    var employee_id = $("#employee_id").val();
    if (client_name == "") {
        alert("Client name field is required!");
    } else if (email == "") {
        alert("Email field is required!");
    } else if (!emailIsValid(email)) {
        alert("Invalid email. Please check for typos");
    } else if (employee_id == "") {
        alert("Employee field cannot be empty");
    } else if (company_id == "") {
        alert("Company field cannot be empty");
    } else {
        $.post(
            "/doc/public/create.php?action=null", {
                name: client_name,
                email: email,
                phone: phone,
                address: address,
                paym: pay_m,
                companyid: company_id,
                employeeid: employee_id
            },
            function(data, status) {
                $("#add_new_client_modal").modal("close");
                cTable.ajax.reload();
                $("#client_name").val("");
                $("#email").val("");
                $("#phone").val("");
                $("#address").val("");
                $("#pay_m").val("");
                $("#company_id").val("");
            }
        );
    }
}

function capitalize(str) {
    truecased = [];
    words = str.split(" ");
    for (var i = words.length - 1; i >= 0; i--) {
        if (words[i].length > 3) {
            trueWord = words[i].toLowerCase().replace(/\b./g, function(a) {
                return a.toUpperCase();
            });
        } else {
            trueWord = words[i];
        }
        truecased.unshift(trueWord);
    }
    return truecased.join(" ");
}

function triggerdm() {
    $("#add_new_record_modal").modal("open");
}

function resetRowReorder() {
    $.get("public/update.php?action=reorder-reset", function(data, status) {
        reloadDatabaseTable();
    });
}

function makeUL(array) {
    var list = document.createElement("ol");
    for (var i = 0; i < array.length; i++) {
        var item = document.createElement("li");
        item.appendChild(document.createTextNode(array[i]));
        list.appendChild(item);
    }
    return list;
}

function findduplicate(showModel) {
    //?action=null in url serves no purpose other than router compatibility
    $.get("public/duplicate.php?action=null", function(data, status) {
        data = JSON.parse(data);
        var o = data;
        var arr = $.map(o, function(el) {
            return el;
        });

        if (showModel) {
            document.getElementById("duplicates").innerHTML = "No Duplicates Found";
            if (o.length > 0) {
                $("#duplicates").html("");
            }
            document.getElementById("duplicates").appendChild(makeUL(arr));
            document.getElementById("duplicates").style.fontSize = "medium";
            $("#show_duplicate_modal").modal("open");
        } else {
            $("#duplicateCount").html(arr.length);
        }
    });
}

function triggercm() {
    $("#add_new_client_modal").modal("open");
}
(function(window, document, undefined) {
    var factory = function($, DataTable) {
        "use strict";
        $(".search-toggle").click(function() {
            if ($(".hiddensearch").css("display") == "none")
                $(".hiddensearch").slideDown();
            else $(".hiddensearch").slideUp();
            $("div.dataTables_filter input").focus();
        });
        $.extend(!0, DataTable.defaults, {
            dom: "<'hiddensearch'f'>" + "tr" + "<'table-footer'Blip'>",
            renderer: "material"
        });
        $.extend(DataTable.ext.classes, {
            sWrapper: "dataTables_wrapper",
            sFilterInput: "form-control input-sm",
            sLengthSelect: "form-control input-sm"
        });
        DataTable.ext.renderer.pageButton.material = function(
            settings,
            host,
            idx,
            buttons,
            page,
            pages
        ) {
            var api = new DataTable.Api(settings);
            var classes = settings.oClasses;
            var lang = settings.oLanguage.oPaginate;
            var btnDisplay,
                btnClass,
                counter = 0;
            var attach = function(container, buttons) {
                var i, ien, node, button;
                var clickHandler = function(e) {
                    e.preventDefault();
                    if (!$(e.currentTarget).hasClass("disabled")) {
                        api.page(e.data.action).draw(!1);
                    }
                };
                for (i = 0, ien = buttons.length; i < ien; i++) {
                    button = buttons[i];
                    if ($.isArray(button)) {
                        attach(container, button);
                    } else {
                        btnDisplay = "";
                        btnClass = "";
                        switch (button) {
                            case "first":
                                btnDisplay = lang.sFirst;
                                btnClass = button + (page > 0 ? "" : " disabled");
                                break;
                            case "previous":
                                btnDisplay = '<i class="material-icons">chevron_left</i>';
                                btnClass = button + (page > 0 ? "" : " disabled");
                                break;
                            case "next":
                                btnDisplay = '<i class="material-icons">chevron_right</i>';
                                btnClass = button + (page < pages - 1 ? "" : " disabled");
                                break;
                            case "last":
                                btnDisplay = lang.sLast;
                                btnClass = button + (page < pages - 1 ? "" : " disabled");
                                break;
                        }
                        if (btnDisplay) {
                            node = $("<li>", {
                                    class: classes.sPageButton + " " + btnClass,
                                    id: idx === 0 && typeof button === "string" ?
                                        settings.sTableId + "_" + button : null
                                })
                                .append(
                                    $("<a>", {
                                        href: "#",
                                        "aria-controls": settings.sTableId,
                                        "data-dt-idx": counter,
                                        tabindex: settings.iTabIndex
                                    }).html(btnDisplay)
                                )
                                .appendTo(container);
                            settings.oApi._fnBindAction(
                                node, {
                                    action: button
                                },
                                clickHandler
                            );
                            counter++;
                        }
                    }
                }
            };
            var activeEl;
            try {
                activeEl = $(document.activeElement).data("dt-idx");
            } catch (e) {}
            attach(
                $(host)
                .empty()
                .html('<ul class="material-pagination"/>')
                .children("ul"),
                buttons
            );
            if (activeEl) {
                $(host)
                    .find("[data-dt-idx=" + activeEl + "]")
                    .focus();
            }
        };
        if (DataTable.TableTools) {
            $.extend(!0, DataTable.TableTools.classes, {
                container: "DTTT btn-group",
                buttons: {
                    normal: "btn btn-default",
                    disabled: "disabled"
                },
                collection: {
                    container: "DTTT_dropdown dropdown-menu",
                    buttons: {
                        normal: "",
                        disabled: "disabled"
                    }
                },
                print: {
                    info: "DTTT_print_info"
                },
                select: {
                    row: "active"
                }
            });
            $.extend(!0, DataTable.TableTools.DEFAULTS.oTags, {
                collection: {
                    container: "ul",
                    button: "li",
                    liner: "a"
                }
            });
        }
    };
    if (typeof define === "function" && define.amd) {
        define(["jquery", "datatables"], factory);
    } else if (typeof exports === "object") {
        factory(require("jquery"), require("datatables"));
    } else if (jQuery) {
        factory(jQuery, jQuery.fn.dataTable);
    }
})(window, document);

var cTable = $("#datatable_c").DataTable({
    pageLength: 25,
    ordering: !1,
    ajax: "/doc/client/read/model",
    sAjaxDataProp: "",
    buttons: [],
    responsive: !0,
    columns: [{
            data: "name"
        },
        {
            data: "phone"
        },
        {
            data: "email"
        },
        {
            data: "employeeid",
            bVisible: !1
        },
        {
            data: "paym",
            bVisible: !1
        },
        {
            data: null,
            render: function(data, type, row) {
                return (
                    '<div class="btn-group"><button id="' +
                    row.id +
                    '" class="editcButton btn material-icons" style="width:50%; box-shadow: none; background-color:transparent; color:orange">edit</button>' +
                    '<button id="' +
                    row.id +
                    '" class="deletecButton btn material-icons" style="width:50%; box-shadow: none; background-color:transparent; color: red">delete_forever</button></div>'
                );
            }
        },
        {
            data: null,
            render: function(data, type, row) {
                return (
                    '<div class="btn-group"><button id="' +
                    row.id +
                    '" class="invoiceButton btn material-icons" style="margin-left: 70px;box-shadow: none;background-color:transparent; color:green">picture_as_pdf</button>'
                );
            }
        },
        {
            data: "address",
            bVisible: !1
        }
    ]
});

$('#datatable_c').on('click', 'tbody tr', function() {
    var address = cTable.row(this).data().address;
    var fullName = cTable.row(this).data().name;
    let [firstName, ...lastName] = fullName.split(" ");
    const timeZoneKey = 'AtjOUCMZmj3S0tmmRlCpbbKc5EVbPcJ4Uy1ETO_ILJZeWmH47RuzXjsmVQ4puzK2';
    $.getJSON("https://dev.virtualearth.net/REST/v1/TimeZone/?query=" + address + "&key=" + timeZoneKey, function(data) {
        const clientLocationTime = data.resourceSets[0].resources[0].timeZoneAtLocation[0].timeZone[0].convertedTime.localTime;
        var clientDt = new Date(clientLocationTime);
        $('#clientLocalTime').html(firstName + "'s Local Time: " + clientDt.toLocaleTimeString([], {
            hour: '2-digit',
            minute: '2-digit'
        }));
        clientDt = null;
    });
});

var statusName = new Map([
    ['0', 'DUE'],
    ['1', 'PAID'],
    ['-1', 'LATE'],
]);

var statusColor = new Map([
    ['0', '#C70000'],
    ['1', 'green'],
    ['-1', '#EF7010']
]);

var url_string = window.location.href;
var n = url_string.lastIndexOf('/');
var company_url = url_string.substring(n + 1);

var currentUsername = document.querySelector("#loggedInUsername").dataset.id;

var lTable = $("#datatable_al").dataTable({
    pageLength: 25,
    ordering: !1,
    ajax: "/doc/invoice/read/model",
    sAjaxDataProp: "",
    responsive: !0,
    buttons: [{
            text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
            extend: "print",
            className: "",
            title: "",
            customize: function(win) {
                $(win.document.body)
                    .find("table")
                    .addClass("compact")
                    .css("font-size", "inherit");
            }
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
            extend: "excelHtml5"
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
            extend: "csvHtml5"
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
            extend: "copyHtml5"
        }
    ],
    columns: [{
            data: "clientid"
        },
        {
            data: "awss",
            render: $.fn.dataTable.render.number(",", ".", 2, "$")
        },
        {
            data: "id"
        },
        {
            data: "date",
            render: function(d) {
                return moment(d).format("MMMM YYYY");
            }
        },
        {
            data: "paym"
        },
        {
            data: "statusInfo",
            render: function(data) {
                if (currentUsername != 'admin') {
                    return statusName.get(data.info);
                } else {
                    return (
                        '<a class="btn btn-small" style="background-color: ' +
                        statusColor.get(data.info) +
                        '; border: none;" onclick="InvStatus(' +
                        data.id +
                        ')">' +
                        statusName.get(data.info) +
                        '</a>'
                    );
                }
            }
        },
        {
            data: "salesrep",
            bVisible: !1
        },
        {
            data: "company"
        }
    ],
    columnDefs: [{
        className: "dt-center",
        targets: [1, 2, 3, 4, 5, 6, 7]
    }]
});

var lTable = $("#datatable_l").dataTable({
    pageLength: 25,
    ordering: !1,
    ajax: "/doc/invoice/read/model/" + company_url,
    sAjaxDataProp: "",
    responsive: !0,
    buttons: [{
            text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
            extend: "print",
            className: "",
            title: "",
            customize: function(win) {
                $(win.document.body)
                    .find("table")
                    .addClass("compact")
                    .css("font-size", "inherit");
            }
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
            extend: "excelHtml5"
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
            extend: "csvHtml5"
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
            extend: "copyHtml5"
        }
    ],
    columns: [{
            data: "clientid"
        },
        {
            data: "awss",
            render: $.fn.dataTable.render.number(",", ".", 2, "$")
        },
        {
            data: "statusInfo",
            width: "15%",
            render: function(data) {
                return (
                    '<a class="btn btn-small" style="background-color: ' +
                    statusColor.get(data.info) +
                    '; border: none;" onclick="InvStatus(' +
                    data.id +
                    ')">' +
                    statusName.get(data.info) +
                    '</a>'
                )
            }
        },
        {
            data: "id"
        },
        {
            data: "paym"
        },
        {
            data: "amount",
            render: $.fn.dataTable.render.number(",", ".", 2, "$")
        },
        {
            data: "charges",
            render: $.fn.dataTable.render.number(",", ".", 2, "$")
        }
    ],
    columnDefs: [{
        className: "dt-center",
        targets: [1, 2, 3, 4, 5, 6]
    }]
});
var pTable = $("#datatable_p").dataTable({
    pageLength: 25,
    ordering: !1,
    ajax: "../public/models/read-pending-invoice.php",
    sAjaxDataProp: "",
    responsive: !0,
    buttons: [{
            text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
            extend: "print",
            className: "",
            title: "",
            customize: function(win) {
                $(win.document.body)
                    .find("table")
                    .addClass("compact")
                    .css("font-size", "inherit");
            }
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
            extend: "excelHtml5"
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
            extend: "csvHtml5"
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
            extend: "copyHtml5"
        }
    ],
    columns: [{
            data: "clientid"
        },
        {
            data: "awss",
            render: $.fn.dataTable.render.number(",", ".", 2, "$")
        },
        {
            data: "status"
        },
        {
            data: "id",
            render: function(d) {
                return '#' + d;
            }
        },
        {
            data: "date",
            render: function(d) {
                return moment(d).format("MMMM YYYY");
            }
        },
        {
            data: "paym"
        },
        {
            data: "company"
        }
    ],
    columnDefs: [{
        className: "dt-center",
        targets: [5, 6]
    }]
});

var allOTable = $("#all-order").dataTable({
    footerCallback: function(row, data, start, end, display) {
        var api = this.api(),
            data;
        var intVal = function(i) {
            return typeof i === "string" ?
                i.replace(/[\$,]/g, "") * 1 :
                typeof i === "number" ?
                i :
                0;
        };
        total = api
            .column(1)
            .data()
            .reduce(function(a, b) {
                return intVal(a) + intVal(b);
            }, 0);
        pageTotal = api
            .column(1, {
                page: "current"
            })
            .data()
            .reduce(function(a, b) {
                return intVal(a) + intVal(b);
            }, 0);
        $(api.column(1).footer()).html("$" + total + " total");
    },
    pageLength: 25,
    ordering: !1,
    ajax: "public/models/all-read.php",
    sAjaxDataProp: "",
    buttons: [{
            text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
            extend: "print",
            className: "",
            title: "",
            customize: function(win) {
                $(win.document.body)
                    .find("table")
                    .addClass("compact")
                    .css("font-size", "inherit");
            }
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
            extend: "excelHtml5"
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
            extend: "csvHtml5"
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
            extend: "copyHtml5"
        }
    ],
    columns: [{
            data: "name"
        },
        {
            data: "price",
            render: $.fn.dataTable.render.number(",", ".", 2, "$")
        },
        {
            data: "clientid"
        },
        {
            data: "vendorid"
        },
        {
            data: "date",
            render: function(d) {
                return moment(d).format("Do MMMM YYYY");
            }
        }
    ],
    bAutoWidth: !1,
    columnDefs: [{
            className: "text-center",
            targets: "_all"
        },
        {
            searchable: !0,
            orderable: !1,
            targets: 0
        },
        {
            targets: 0
        }
    ]
});
var oTable = $("#datatable").DataTable({
    pageLength: 20,
    order: [0, "desc"],
    ajax: "/doc/order/read/model",
    sAjaxDataProp: "",
    rowReorder: true,
    buttons: [{
            text: '<span style="color:#4d4d4d; margin-right:15px">Print<span>',
            extend: "print",
            className: "",
            title: "",
            customize: function(win) {
                $(win.document.body)
                    .find("table")
                    .addClass("compact")
                    .css("font-size", "inherit");
            }
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Excel<span>',
            extend: "excelHtml5"
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Csv<span>',
            extend: "csvHtml5"
        },
        {
            text: '<span style="color:#4d4d4d; margin-right:15px">Copy<span>',
            extend: "copyHtml5"
        }
    ],
    columns: [{
            data: "serial"
        },
        {
            data: "name",
            width: "18%"
        },
        {
            data: "price",
            render: $.fn.dataTable.render.number(",", ".", 2, "$"),
            width: "12%"
        },
        {
            data: "clientid",
            width: "18%"
        },
        {
            data: "vendorid",
            width: "16%"
        },
        {
            data: "date",
            render: function(d) {
                return moment(d, "YYYY-MM-DD HH:mm:ss").fromNow();
            },
            width: "16%"
        },
        {
            data: "stat",
            bVisible: !1
        },
        {
            data: "statusImage",
            width: "13%",
            render: function(data, type, row) {
                return (
                    '<a class="btn-small z-depth-0 statusBtn" onclick="Status(' +
                    data.id +
                    ')">' +
                    '<img src="/doc/img/' +
                    data.imgPath +
                    '" onload(SVGInject(this))></a>'
                );
            }
        },
        {
            data: null,
            render: function(data, type, row) {
                return (
                    '<button id="' +
                    row.id +
                    '" class="editButton btn z-depth-0 material-icons" style="background-color:transparent; color:orange; padding: 1%">edit</button>' +
                    '<button id="' +
                    row.id +
                    '" class="deleteButton z-depth-0 btn material-icons" style="background-color:transparent; color: red; padding: 1%">delete_forever</button>'
                );
            }
        }
    ],
    rowReorder: {
        dataSrc: "serial",
        selector: "tr.move td:nth-child(6)",
        snapX: 10
    },
    bAutoWidth: !1,
    columnDefs: [{
            orderable: false,
            className: "reorder",
            targets: 5
        },
        {
            className: "text-center",
            targets: [0, 1, 2, 3, 4, 6, 7, 8]
        },
        {
            searchable: !0,
            orderable: false,
            targets: [1, 2, 3, 4, 6, 7]
        },
        {
            targets: 0,
            width: "0%"
        }
    ],
    createdRow: function(row, data, dataIndex, cells) {
        if (data["stat"] === "pending") {
            $(row).addClass("move");
        }
    }
});

oTable.on("row-reorder", function(e, diff, edit) {
    for (var i = 0; i < diff.length; i++) {
        var rowData = oTable.row(diff[i].node).data();
        serialsDict.push({
            oldData: rowData["id"],
            newData: diff[i].newData
        });
    }
});

oTable.on("draw", function() {
    if (serialsDict.length) {
        $.post(
            "public/update.php?action=reorder", {
                serialsDict: serialsDict
            },
            function(data, status) {
                serialsDict = [];
            }
        );
    }
});

$("#datatable").on("click", "button.deleteButton", function() {
    var id = $(this).attr("id");
    var ask = confirm("You sure you want to delete?");
    if (ask) {
        $.post(
            "public/delete.php?action=design", {
                id: id
            },
            function(data, status) {
                oTable.ajax.reload();
            }
        );
    }
});
$("#datatable_c").on("click", "button.invoiceButton", function() {
    var id = $(this).attr("id");
    const is_emailing = +$("#is_emailing_on").prop("checked");
    window.open("/doc/public/views/invoice.php?id=" + id + "&month=" + month +
        "&emailing=" + is_emailing);
});
$("#datatable_c").on("click", "button.deletecButton", function() {
    var id = $(this).attr("id");
    $.post(
        "delete.php?action=client", {
            id: id
        },
        function(data, status) {
            cTable.ajax.reload();
        }
    );
});

function Status(id) {
    $.post(
        "public/status.php?action=design", {
            id: id
        },
        function(data, status) {
            reloadDatabaseTable();
        }
    );
}

function InvStatus(id) {
    $.post(
        "public/status.php?action=collection", {
            id: id
        },
        function(data, status) {
            lTable.api().ajax.reload();
            pTable.api().ajax.reload();
        }
    );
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
        alert("Order name field is required!");
    } else if (client_id == "") {
        alert("Client name field is required!");
    } else if (price == "") {
        alert("Price field cannot be empty");
    } else {
        var id = $("#hidden_design_id").val();
        $.post(
            "public/update.php?action=design", {
                id: id,
                order_name: order_name,
                client_id: client_id,
                price: price,
                vendor: vendor,
                date: date
            },
            function(data, status) {
                $("#update_design_modal").modal("close");
                $("#lean-overlay").remove();
                oTable.ajax.reload(null, !1);
            }
        );
    }
}
$("#datatable").on("click", "button.editButton", function() {
    var id = $(this).attr("id");
    $.post(
        "public/details.php?action=design", {
            id: id
        },
        function(data, status) {
            var design = JSON.parse(data);
            $("#hidden_design_id").val(id);
            $("#update_order_name").val(design.name);
            $("#update_client_id")
                .val(design.clientid)
                .select2({
                    dropdownParent: $("#update_design_modal")
                });
            $("#update_price").val(design.price);
            $("#update_vendor")
                .val(design.vendorid)
                .select2({
                    dropdownParent: $("#update_design_modal")
                });
            $("#update_date").val(design.date);
        }
    );
    $("#update_design_modal").modal("open");
});
$("#datatable_c").on("click", "button.editcButton", function() {
    var id = $(this).attr("id");
    $.post(
        "public/details.php?action=client", {
            id: id
        },
        function(data, status) {
            var client = JSON.parse(data);
            $("#hidden_client_id").val(id);
            $("#update_client_name").val(client.name);
            $("#update_client_email").val(client.email);
            $("#update_client_phone").val(client.phone);
            $("#update_client_address").val(client.address);
            $("#update_is_tc").prop("checked", Boolean(Number(client.istcrequired)));
            $("#update_paym")
                .val(client.paym)
                .select2({
                    dropdownParent: $("#update_client_modal")
                });
            $("#update_company")
                .val(client.companyid)
                .select2({
                    dropdownParent: $("#update_client_modal")
                });
            $("#update_employee")
                .val(client.employeeid)
                .select2({
                    dropdownParent: $("#update_client_modal")
                });
        }
    );
    $("#update_client_modal").modal("open");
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
    var company = $("#update_company").val();
    var employee = $("#update_employee").val();
    var is_tc = +$("#update_is_tc").prop("checked"); // converts true->1 & false->0
    if (client_name == "") {
        alert("Client name field is required!");
    } else if (client_email == "") {
        alert("Client email field is required!");
    } else if (company == "") {
        alert("Company field cannot be empty");
    } else {
        var id = $("#hidden_client_id").val();
        $.post(
            "public/update.php?action=client", {
                id: id,
                client_name: client_name,
                client_email: client_email,
                client_phone: client_phone,
                client_address: client_address,
                company: company,
                employee: employee,
                paym: paym,
                is_tc: is_tc
            },
            function(data, status) {
                $("#update_client_modal").modal("close");
                console.log(data);
                cTable.ajax.reload();
            }
        );
    }
}