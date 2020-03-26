tinymce
    .init({
        selector: "#leadsFrame",
        menu: {
            file: {
                title: "File",
                items: "restoredraft | save"
            },
            edit: {
                title: "Edit",
                items: "undo redo | cut copy paste | fullscreen | searchreplace"
            },
            view: {
                title: "View",
                items: "fullscreen"
            }
        },
        plugins: "save autosave autolink lists link image charmap print preview hr anchor pagebreak autoresize autolink fullscreen",
        contextmenu: "bold italic underline copy paste undo redo",
        elementpath: false,
        contextmenu_never_use_native: true,
        toolbar: "myCustomToolbarButton | save | load | styleselect | bold italic | alignleft aligncenter alignright alignjustify",
        toolbar_mode: "floating restoredraft",

        autosave_prefix: "tinymce-autosave-{path}{query}-{id}-",
        autosave_restore_when_empty: true,
        save_onsavecallback: "saveLeads",
        setup: function(ed) {
            ed.ui.registry.addButton("myCustomToolbarButton", {
                icon: "non-breaking",
                tooltip: "Load last saved leads",
                onAction: () => loadLeads()
            });
            ed.on("keydown", function(event) {
                if (event.keyCode == 9) {
                    // tab pressed
                    ed.execCommand("mceInsertContent", false, "&emsp;&emsp;"); // inserts tab
                    event.preventDefault();
                    return false;
                }
                if (event.keyCode == 32) {
                    if (event.shiftKey) {
                        ed.execCommand("mceInsertContent", false, "&hairsp;"); // inserts small space
                        event.preventDefault();
                        return false;
                    }
                }
            });
        }
    })
    .then(loadLeads());

function saveLeads(editor) {
    var leads_content = editor.getContent();
    // AJAX
    $.post(
        "/doc/public/models/handle-leads.php", {
            content: leads_content
        },
        function(data, status) {
            if (data == "Changes not saved") {
                alert("Changes have not been saved as a lot content was deleted.");
            }
        }
    );
}

function loadLeads() {
    $.get("/doc/public/models/handle-leads.php", function(data) {
        // var leads_content = tinymce.activeEditor.selection.getContent({
        //   format: "text"
        // });
        if (tinymce.activeEditor != null) {
            tinymce.activeEditor.setContent(data);
        } else {
            setTimeout(function() {
                tinymce.activeEditor.setContent(data);
            }, 5000);
        }
    });
}