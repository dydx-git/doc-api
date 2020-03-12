<?php include_once __DIR__.'/nav.html.php'; ?>

    <!DOCTYPE html>
    <html lang="en">

    <head>
        <script src="https://cdn.tiny.cloud/1/scfwuk0rxbmrham48yjnrhwnel4hk1dbahbo0hxstag0bkdf/tinymce/5/tinymce.min.js" referrerpolicy="origin"></script>
    </head>

    <div class="container">
        <textarea></textarea>
    </div>
  <script>
    tinymce.init({
    selector: 'textarea',
    menu: {
        file: { title: 'File', items: 'restoredraft | save' },
        edit: { title: 'Edit', items: 'undo redo | cut copy paste | fullscreen | searchreplace' },
        view: { title: 'View', items: 'fullscreen' }
    },
    plugins: 'save autosave autolink lists link image charmap print preview hr anchor pagebreak autoresize autolink fullscreen',
    contextmenu: 'bold italic underline copy paste undo redo',
    elementpath: false,
    contextmenu_never_use_native: true,
    toolbar_mode: 'floating restoredraft',
    autosave_prefix: "tinymce-autosave-{path}{query}-{id}-",
    autosave_restore_when_empty: true,
    save_onsavecallback : "saveLeads",
    setup: function(ed) {
        ed.on('keydown', function(event) {
            if (event.keyCode == 9) { // tab pressed
                ed.execCommand('mceInsertContent', false, '&emsp;&emsp;'); // inserts tab
                event.preventDefault();
                return false;
            }
            if (event.keyCode == 32) {
                if (event.shiftKey) {
                    ed.execCommand('mceInsertContent', false, '&hairsp;'); // inserts small space
                    event.preventDefault();
                    return false;
                }
            }
        })
    },
});
  </script>
</body>
</html>