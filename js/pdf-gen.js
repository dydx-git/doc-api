kendo.pdf.defineFont({
  Comfortaa: "/doc/fonts/Comfortaa-Regular.ttf",
  "Comfortaa|Bold": "/doc/fonts/Comfortaa-Bold.ttf"
});

var inv_num = document.querySelector("#inv_num").dataset.id;
var company = document.querySelector("#company").dataset.id;

function ExportPdf() {
  kendo.drawing
    .drawDOM("#myCanvas", {
      paperSize: "A4",
      margin: { top: "0.5cm", bottom: "0.5cm", left: "0.5cm", right: "0.5cm" },
      scale: 0.8,
      height: 500
    })
    .then(function(group) {
      kendo.drawing.pdf.toDataURL(group, function(dataURL) {
        $.post(
          "/doc/public/models/save_invoice.php",
          {
            pdfFile: dataURL,
            fileName: "Invoice #" + inv_num
          },
          function(data, status) {
            console.log(data);
          }
        );
      });
    });
}

ExportPdf();
