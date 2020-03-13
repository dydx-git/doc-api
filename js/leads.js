tinymce.init({
  selector: "textarea",
  menu: {
    file: { title: "File", items: "restoredraft | save" },
    edit: {
      title: "Edit",
      items: "undo redo | cut copy paste | fullscreen | searchreplace"
    },
    view: { title: "View", items: "fullscreen" }
  },
  plugins:
    "save autosave autolink lists link image charmap print preview hr anchor pagebreak autoresize autolink fullscreen",
  contextmenu: "bold italic underline copy paste undo redo",
  elementpath: false,
  contextmenu_never_use_native: true,
  toolbar:
    "save | styleselect | bold italic | alignleft aligncenter alignright alignjustify",
  toolbar_mode: "floating restoredraft",
  autosave_prefix: "tinymce-autosave-{path}{query}-{id}-",
  autosave_restore_when_empty: true,
  save_onsavecallback: "saveLeads",
  setup: function(ed) {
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
});

function saveLeads(editor) {
  // APPEND DATA
  var leads_content = editor.getContent();
  // AJAX
  $.post(
    "/doc/public/models/handle-leads.php",
    {
      content: leads_content
    },
    function(data, status) {
      console.log(data);
    }
  );
}
