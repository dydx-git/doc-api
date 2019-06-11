kendo.pdf.defineFont({
    "Comfortaa": "/doc/fonts/Comfortaa.ttf", // this is a URL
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