kendo.pdf.defineFont({
    "Comfortaa": "/doc/fonts/Comfortaa-Regular.ttf",
    "Comfortaa|Bold": "/doc/fonts/Comfortaa-Bold.ttf",
});

function ExportPdf(){ 
    kendo.drawing
    .drawDOM("#myCanvas", 
    { 
    paperSize: "A4",
    margin: { top: "1cm", bottom: "1cm" },
    scale: 0.8,
    height: 500
    })
    .then(function(group){
    kendo.drawing.pdf.saveAs(group, "Exported2.pdf")
    });
}

ExportPdf();