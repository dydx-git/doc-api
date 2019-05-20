window.onload = function () {


  function handleResponse(data) {

    buildCharts(data[0],
                data[1],
                data[2],
                data[3],
                data[4],
                data[5],
                data[6],
                data[7],
                data[8]
                );
  }

  fetch('../public/views/stats/visual-stats.php')
    .then(response => response.json())
    .then(handleResponse)

  function buildCharts(monthly_revenue_datapoints,
                before_last_revenue_datapoints,
                last_revenue_datapoints,
                sales_performance_ad,
                sales_performance_ma,
                sales_performance_je,
                sales_performance_dc,
                sales_performance_mc,
                sales_performance_jt){

    var monthly_revenue = new CanvasJS.Chart("monthly_revenue", {
        animationEnabled: true,
        theme: "dark1",
        backgroundColor: 'transparent',
        fontFamily: "Roboto",
        title:{
            text: "Total Revenue by Month",
            fontFamily: "Roboto",
        },
        axisY: {
            title: "Revenue in USD",
            valueFormatString: "#0.",
            prefix: "$"
        },
        axisX:{
           title: "Months",
           valueFormatString:" " //comment this to show numeric values
        },
        data: [{
            color: '#039BE6',
            type: "spline",
            markerSize: 8,
            yValueFormatString: "$#,##0.##",
            xValueType: "dateTime",
            dataPoints: monthly_revenue_datapoints
        }]
    });

    var sales_performance = new CanvasJS.Chart("sales_performance", {
        theme: "dark2",
        backgroundColor: 'transparent',
        animationEnabled: true,
        title:{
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
            gridThickness: 0,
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
            itemclick: function (e) {
                if (typeof (e.dataSeries.visible) === "undefined" || e.dataSeries.visible) {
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
            markerSize: 5,
            axisYType: "secondary",
            xValueType: "dateTime",
            xValueFormatString: "MMMM YYYY",
            showInLegend: true,
            dataPoints: sales_performance_ad
        },
        {
            type: "spline",
            name: "Max Anderson",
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
            markerSize: 5,
            axisYType: "secondary",
            xValueType: "dateTime",
            xValueFormatString: "MMMM YYYY",
            showInLegend: true,
            dataPoints: sales_performance_jt
        },
        {
            type: "spline",
            showInLegend: true,
            name: "Marc Smith",
            markerSize: 5,
            axisYType: "secondary",
            xValueType: "dateTime",
            xValueFormatString: "MMMM YYYY",
            dataPoints: sales_performance_mc
        },
        {
            type: "spline",
            name: "Danny Cruz",
            markerSize: 5,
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
            axisYType: "secondary",
            xValueType: "dateTime",
            xValueFormatString: "MMMM YYYY",
            showInLegend: true,
            dataPoints: sales_performance_je
        }]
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
            gridThickness: 0,
            prefix: "$"
        },
        legend:{
            cursor: "pointer",
            verticalAlign: "center",
            horizontalAlign: "right",
            itemclick: toggleDataSeries
        },
        data: [{
            type: "column",
            name: moment().month(moment().month()-1).format('MMMM Y'),
            yValueFormatString: "$#,##0.##",
            legendMarkerType: "circle",
            showInLegend: true,
            dataPoints: [
                {label: "Buffalo Web Work", y: 1547.63, x: 0}, 
                {label: "Thread Tapes", y: 835.78, x: 1}, 
                {label: "iTec Designs", y: 1077.65, x: 2}
        ]
        }, {
            color: '#039BE6',
            type: "column",
            name: moment().month(moment().month()).format('MMMM Y'),
            yValueFormatString: "$#,##0.##",
            legendMarkerType: "triangle",
            showInLegend: true,
            dataPoints: last_revenue_datapoints
        }]
    });

    monthly_revenue.render();
    last_revenue.render();
    sales_performance.render();    

    function toggleDataSeries(e){
        if (typeof(e.dataSeries.visible) === "undefined" || e.dataSeries.visible) {
            e.dataSeries.visible = false;
        }
        else{
            e.dataSeries.visible = true;
        }
        last_revenue.render();
    }
  }

}