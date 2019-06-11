(function () {
        var
         form = $('body'),
         cache_width = form.width(),
         a4 = [595, 850]; // for a4 size paper width and height

         console.log(form);

        // $('#create_pdf').on('click', function () {
        //     $('body').scrollTop(0);
        //     createPDF();
        // });
        createPDF();
        //create pdf
        function createPDF() {
            getCanvas().then(function (canvas) {
            	var width = form.width();
                var height = canvas.height;
                var millimeters = {};
                millimeters.width = Math.floor(width * 0.164583);
                millimeters.height = Math.floor(height * 0.264583);
                var
                 img = canvas.toDataURL("image/png"),
                 logo = 'data:image/png;base64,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'
                 doc = new jsPDF({
                     unit: 'mm',
                     format: 'a4'
                 });
                doc.deletePage(1);
                doc.addPage((millimeters.height-50)*(9/16), millimeters.height);
                doc.addImage(img, 'PNG', 0, 0);
                doc.addImage(logo, 'PNG', 10, 30, 180, 28);
                doc.save('WebSiteScreen.pdf');
                form.width(cache_width);
            });
        }

        // create canvas object
        function getCanvas() {
            // form.width((a4[0] * 1.33333) + 10).css('max-width', 'none');
            return html2canvas(form, {
                imageTimeout: 2000,
                removeContainer: true
            });
        }

    }());


(function ($) {
    $.fn.html2canvas = function (options) {
        var date = new Date(),
        $message = null,
        timeoutTimer = false,
        timer = date.getTime();
        html2canvas.logging = options && options.logging;
        html2canvas.Preload(this[0], $.extend({
            complete: function (images) {
                var queue = html2canvas.Parse(this[0], images, options),
                $canvas = $(html2canvas.Renderer(queue, options)),
                finishTime = new Date();

                $canvas.css({ position: 'absolute', left: 0, top: 0 }).appendTo(document.body);
                $canvas.siblings().toggle();

                $(window).click(function () {
                    if (!$canvas.is(':visible')) {
                        $canvas.toggle().siblings().toggle();
                        throwMessage("Canvas Render visible");
                    } else {
                        $canvas.siblings().toggle();
                        $canvas.toggle();
                        throwMessage("Canvas Render hidden");
                    }
                });
                throwMessage('Screenshot created in ' + ((finishTime.getTime() - timer) / 1000) + " seconds<br />", 4000);
            }
        }, options));

        function throwMessage(msg, duration) {
            window.clearTimeout(timeoutTimer);
            timeoutTimer = window.setTimeout(function () {
                $message.fadeOut(function () {
                    $message.remove();
                });
            }, duration || 2000);
            if ($message)
                $message.remove();
            $message = $('<div ></div>').html(msg).css({
                margin: 0,
                padding: 10,
                background: "#000",
                opacity: 0.7,
                position: "fixed",
                top: 10,
                right: 10,
                fontFamily: 'Tahoma',
                color: '#fff',
                fontSize: 12,
                borderRadius: 12,
                width: 'auto',
                height: 'auto',
                textAlign: 'center',
                textDecoration: 'none'
            }).hide().fadeIn().appendTo('body');
        }
    };
})(jQuery);