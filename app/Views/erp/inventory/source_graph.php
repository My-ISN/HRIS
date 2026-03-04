<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5>Information Source (Tau Dari Mana)</h5>
                <span class="d-block m-t-5">Based on the <code>data_penyewa_perusah aan</code> records.</span>
            </div>
            <div class="card-body d-flex justify-content-center">
                <div id="source-pie-chart" style="width: 100%; max-width: 600px; min-height: 400px;"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        
        // Receive the PHP JSON data safely
        var rawLabels = <?= $chart_labels; ?>;
        var rawSeries = <?= $chart_series; ?>;
        
        // If there is no data in the database yet, show a fallback
        if(rawSeries.length === 0) {
            document.getElementById('source-pie-chart').innerHTML = "<div class='text-center mt-5 text-muted'>No data available yet!</div>";
            return;
        }

        var options = {
            series: rawSeries,
            labels: rawLabels,
            chart: {
                type: 'pie',
                height: 400,
                toolbar: {
                    show: true,
                    position: 'bottom'
                }
            },
            colors: ['#008FFB', '#00E396', '#FEB019', '#FF4560', '#775DD0', '#546E7A', '#26a69a', '#D10CE8'],
            dataLabels: {
                enabled: true,
                formatter: function (val, opts) {
                    return opts.w.globals.labels[opts.seriesIndex] + ": " + opts.w.globals.seriesTotals[opts.seriesIndex];
                }
            },
            stroke: {
                width: 2,
                colors: ['#fff']
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return val + " Customers"
                    }
                }
            }
        };

        var chart = new ApexCharts(document.querySelector("#source-pie-chart"), options);
        chart.render();
    });
</script>