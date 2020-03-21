window.onload = function() {

    if (moment().format('D') < 8) {
        var top_clients_period = 'Top Clients From Last Month';
    } else {
        var top_clients_period = 'Top Clients From This Month';
    }

    CanvasJS.addColorSet("blue46", [
        "#BEE0CC",
        "#70C3D0",
        "#419DC5",
        "#316BA7",
        "#4c73ed",
        "#869adb"
    ]);
    CanvasJS.addColorSet("blue45", [
        "#BEE0CC",
        "#5ABAD1",
        "#3984B6",
        "#264992",
        "#4c73ed"
    ]);
    CanvasJS.addColorSet("blue44", [
        "#9ED5CD",
        "#44A7CB",
        "#2E62A1",
        "#4c73ed",
        "#869adb"
    ]);

    $('span.clientID').hide();

    function handleResponse(data) {

        //    console.log(data);
        buildCharts(data[0],
            data[1],
            data[2],
            data[3],
            data[4],
            data[5],
            data[6],
            data[7],
            data[8],
            data[9],
            data[10],
            data[11],
            data[12]
        );
    }

    fetch('/doc/public/views/stats/visual-stats.php')
        .then(response => response.json())
        .then(handleResponse)

    function buildCharts(monthly_revenue_datapoints,
        monthly_pending_datapoints,
        before_last_revenue_datapoints,
        last_revenue_datapoints,
        sales_performance_ad,
        sales_performance_ma,
        sales_performance_je,
        sales_performance_dc,
        sales_performance_jt,
        current_sales,
        vendor_jobs,
        frequent_clients) {

        var monthly_revenue = new CanvasJS.Chart("monthly_revenue", {
            animationEnabled: true,
            theme: "dark1",
            backgroundColor: 'transparent',
            fontFamily: "Roboto",
            title: {
                text: "Total Revenue by Month",
                fontFamily: "Roboto",
            },
            axisY: {
                title: "Revenue in USD",
                valueFormatString: "#0.",
                gridThickness: 1,
                gridColor: "grey",
                prefix: "$"
            },
            axisX: {
                title: "Months",
                valueFormatString: " " //comment this to show numeric values
            },
            data: [{
                    color: '#039BE6',
                    type: "spline",
                    showInLegend: true,
                    legendText: "Revenue Posted",
                    markerSize: 8,
                    yValueFormatString: "$#,##0.##",
                    xValueType: "dateTime",
                    dataPoints: monthly_revenue_datapoints
                },
                {
                    color: '#F05E23',
                    type: "spline",
                    showInLegend: true,
                    legendText: "Actual Collection",
                    markerSize: 8,
                    yValueFormatString: "$#,##0.##",
                    xValueType: "dateTime",
                    dataPoints: monthly_pending_datapoints
                }
            ]
        });

        var sales_performance = new CanvasJS.Chart("sales_performance", {
            theme: "dark2",
            backgroundColor: 'transparent',
            animationEnabled: true,
            title: {
                text: "Sales Performance",
                fontFamily: "Roboto",
            },
            subtitles: [{
                text: "Recorded over the course of last 12 months"
            }],
            axisX: {
                lineColor: "black",
                labelFontColor: "white"
            },
            axisY2: {
                gridThickness: 0.5,
                title: "No. of Orders",
            },
            legend: {
                cursor: "pointer",
                itemmouseover: function(e) {
                    e.dataSeries.lineThickness = e.chart.data[e.dataSeriesIndex].lineThickness * 2;
                    e.dataSeries.markerSize = e.chart.data[e.dataSeriesIndex].markerSize + 2;
                    e.chart.render();
                },
                itemmouseout: function(e) {
                    e.dataSeries.lineThickness = e.chart.data[e.dataSeriesIndex].lineThickness / 2;
                    e.dataSeries.markerSize = e.chart.data[e.dataSeriesIndex].markerSize - 2;
                    e.chart.render();
                },
                itemclick: function(e) {
                    if (typeof(e.dataSeries.visible) === "undefined" || e.dataSeries.visible) {
                        e.dataSeries.visible = false;
                    } else {
                        e.dataSeries.visible = true;
                    }
                    e.chart.render();
                }
            },
            toolTip: {
                shared: true
            },
            data: [{
                    type: "spline",
                    name: "Allen Dighton",
                    color: "red",
                    markerSize: 5,
                    axisYType: "secondary",
                    xValueType: "dateTime",
                    xValueFormatString: "MMMM YYYY",
                    showInLegend: true,
                    dataPoints: sales_performance_ad
                },
                {
                    type: "spline",
                    name: "Tom Davis",
                    color: "#3ECAE8",
                    markerSize: 5,
                    axisYType: "secondary",
                    xValueType: "dateTime",
                    xValueFormatString: "MMMM YYYY",
                    showInLegend: true,
                    dataPoints: sales_performance_ma
                },
                {
                    type: "spline",
                    name: "Jeff Terrance",
                    color: "royalblue",
                    markerSize: 5,
                    axisYType: "secondary",
                    xValueType: "dateTime",
                    xValueFormatString: "MMMM YYYY",
                    showInLegend: true,
                    dataPoints: sales_performance_jt
                },
                {
                    type: "spline",
                    name: "James Philips",
                    markerSize: 5,
                    color: "green",
                    axisYType: "secondary",
                    xValueType: "dateTime",
                    xValueFormatString: "MMMM YYYY",
                    showInLegend: true,
                    dataPoints: sales_performance_dc
                },
                {
                    type: "spline",
                    name: "Jack Elbert",
                    markerSize: 5,
                    color: "hotpink",
                    axisYType: "secondary",
                    xValueType: "dateTime",
                    xValueFormatString: "MMMM YYYY",
                    showInLegend: true,
                    dataPoints: sales_performance_je
                }
            ]
        });

        var last_revenue = new CanvasJS.Chart("last_revenue", {
            animationEnabled: true,
            theme: "dark1", // "light1", "light2", "dark1", "dark2"
            backgroundColor: 'transparent',
            title: {
                text: "Revenue Across Companies",
                fontFamily: "Roboto",
                fontSize: 20,
            },
            axisY: {
                title: "Revenue in USD",
                valueFormatString: "#0.",
                gridThickness: 1,
                gridColor: "grey",
                prefix: "$"
            },
            legend: {
                cursor: "pointer",
                verticalAlign: "center",
                horizontalAlign: "right",
                itemclick: toggleDataSeries
            },
            data: [{
                color: "#BEE0CC",
                type: "column",
                name: moment().month(moment().month() - 1).format('MMMM Y'),
                yValueFormatString: "$#,##0.##",
                legendMarkerType: "circle",
                showInLegend: true,
                dataPoints: last_revenue_datapoints
            }, {
                color: "#223B89",
                type: "column",
                name: moment().month(moment().month() - 2).format('MMMM Y'),
                yValueFormatString: "$#,##0.##",
                legendMarkerType: "square",
                showInLegend: true,
                dataPoints: before_last_revenue_datapoints
            }]
        });

        var current_sales = new CanvasJS.Chart("current_sales", {
            colorSet: "blue46",
            animationEnabled: true,
            theme: "dark1",
            backgroundColor: 'transparent',
            title: {
                text: "Current Month Sales Performance",
                fontFamily: "Roboto",
                fontSize: 20,
            },
            axisY: {
                title: "Number of Orders",
                valueFormatString: "#0.",
                gridThickness: 1,
                gridColor: "grey",
            },
            data: [{
                type: "column",
                dataPoints: current_sales
            }]
        });

        var vendor_jobs = new CanvasJS.Chart("vendor_jobs", {
            colorSet: "blue44",
            animationEnabled: true,
            theme: "dark1",
            backgroundColor: 'transparent',
            title: {
                text: "Average Vendor Jobs",
                fontFamily: "Roboto",
                fontSize: 20,
            },
            axisY: {
                gridThickness: 1,
                gridColor: "grey",
                title: "Number of Orders"
            },
            data: [{
                type: "column",
                dataPoints: vendor_jobs
            }]
        });

        var frequent_clients = new CanvasJS.Chart("frequent_clients", {
            colorSet: "blue45",
            animationEnabled: true,
            theme: "dark1",
            backgroundColor: 'transparent',
            title: {
                text: top_clients_period,
                fontFamily: "Roboto",
                fontSize: 20,
            },
            axisY: {
                gridThickness: 1,
                gridColor: "grey",
                title: "Number of Orders"
            },
            data: [{
                type: "column",
                dataPoints: frequent_clients
            }]
        });

        monthly_revenue.render();
        last_revenue.render();
        sales_performance.render();
        current_sales.render();
        vendor_jobs.render();
        frequent_clients.render();

        function toggleDataSeries(e) {
            if (typeof(e.dataSeries.visible) === "undefined" || e.dataSeries.visible) {
                e.dataSeries.visible = false;
            } else {
                e.dataSeries.visible = true;
            }
            last_revenue.render();
        }
    }

}