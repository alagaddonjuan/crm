/**
 * Social Analytics Dashboard Charts (ApexCharts wrapper)
 */

var SA_Charts = (function() {
    'use strict';

    var defaultColors = ['#03a9f4', '#4caf50', '#ff9800', '#e91e63', '#9c27b0', '#00bcd4', '#ff5722'];

    function formatNumber(val) {
        if (val === null || val === undefined) return '0';
        if (val >= 1000000) {
            return (val / 1000000).toFixed(1) + 'M';
        }
        if (val >= 1000) {
            return (val / 1000).toFixed(1) + 'K';
        }
        return val.toLocaleString();
    }

    return {
        formatNumber: formatNumber,

        /**
         * Area Chart (e.g. Daily Post Impression Trend)
         */
        renderAreaChart: function(elementId, categories, series, customOpts) {
            var el = document.getElementById(elementId);
            if (!el) return null;

            var options = {
                series: series,
                chart: {
                    type: 'area',
                    height: (customOpts && customOpts.height) ? customOpts.height : 320,
                    toolbar: { show: false },
                    fontFamily: 'inherit'
                },
                colors: (customOpts && customOpts.colors) ? customOpts.colors : ['#03a9f4', '#4caf50'],
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: 2 },
                fill: {
                    type: 'gradient',
                    gradient: {
                        shadeIntensity: 1,
                        opacityFrom: 0.45,
                        opacityTo: 0.05,
                        stops: [0, 90, 100]
                    }
                },
                xaxis: {
                    categories: categories,
                    labels: { style: { colors: '#747d8c', fontSize: '11px' } },
                    axisBorder: { show: false }
                },
                yaxis: {
                    labels: {
                        formatter: formatNumber,
                        style: { colors: '#747d8c', fontSize: '11px' }
                    }
                },
                tooltip: {
                    y: { formatter: function(val) { return formatNumber(val); } }
                },
                grid: { borderColor: '#f1f2f6' }
            };

            var chart = new ApexCharts(el, options);
            chart.render();
            return chart;
        },

        /**
         * Line Chart (e.g. Audience Growth)
         */
        renderLineChart: function(elementId, categories, series, customOpts) {
            var el = document.getElementById(elementId);
            if (!el) return null;

            var options = {
                series: series,
                chart: {
                    type: 'line',
                    height: (customOpts && customOpts.height) ? customOpts.height : 300,
                    toolbar: { show: false },
                    fontFamily: 'inherit'
                },
                colors: (customOpts && customOpts.colors) ? customOpts.colors : ['#1877F2', '#2ed573'],
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: 3 },
                markers: { size: 4, strokeWidth: 2, hover: { size: 6 } },
                xaxis: {
                    categories: categories,
                    labels: { style: { colors: '#747d8c', fontSize: '11px' } }
                },
                yaxis: {
                    labels: {
                        formatter: formatNumber,
                        style: { colors: '#747d8c', fontSize: '11px' }
                    }
                },
                tooltip: {
                    y: { formatter: function(val) { return formatNumber(val); } }
                },
                grid: { borderColor: '#f1f2f6' }
            };

            var chart = new ApexCharts(el, options);
            chart.render();
            return chart;
        },

        /**
         * Bar Chart (Single or Multi-Series)
         */
        renderBarChart: function(elementId, categories, series, customOpts) {
            var el = document.getElementById(elementId);
            if (!el) return null;

            var options = {
                series: series,
                chart: {
                    type: 'bar',
                    height: (customOpts && customOpts.height) ? customOpts.height : 300,
                    toolbar: { show: false },
                    fontFamily: 'inherit'
                },
                colors: (customOpts && customOpts.colors) ? customOpts.colors : defaultColors,
                plotOptions: {
                    bar: {
                        horizontal: (customOpts && customOpts.horizontal) ? true : false,
                        columnWidth: '50%',
                        borderRadius: 4
                    }
                },
                dataLabels: { enabled: false },
                xaxis: {
                    categories: categories,
                    labels: { style: { colors: '#747d8c', fontSize: '11px' } }
                },
                yaxis: {
                    labels: {
                        formatter: formatNumber,
                        style: { colors: '#747d8c', fontSize: '11px' }
                    }
                },
                tooltip: {
                    y: { formatter: function(val) { return formatNumber(val); } }
                },
                grid: { borderColor: '#f1f2f6' }
            };

            var chart = new ApexCharts(el, options);
            chart.render();
            return chart;
        },

        /**
         * Donut / Pie Chart (e.g. Sentiment, Demographics)
         */
        renderDonutChart: function(elementId, labels, seriesData, customOpts) {
            var el = document.getElementById(elementId);
            if (!el) return null;

            var options = {
                series: seriesData,
                labels: labels,
                chart: {
                    type: 'donut',
                    height: (customOpts && customOpts.height) ? customOpts.height : 280,
                    fontFamily: 'inherit'
                },
                colors: (customOpts && customOpts.colors) ? customOpts.colors : ['#2ed573', '#747d8c', '#ff4757'],
                dataLabels: { enabled: true, formatter: function(val) { return val.toFixed(1) + '%'; } },
                legend: { position: 'bottom', fontSize: '12px' },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '65%',
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: (customOpts && customOpts.totalLabel) ? customOpts.totalLabel : 'Total',
                                    formatter: function(w) {
                                        return formatNumber(w.globals.seriesTotals.reduce(function(a, b) { return a + b; }, 0));
                                    }
                                }
                            }
                        }
                    }
                }
            };

            var chart = new ApexCharts(el, options);
            chart.render();
            return chart;
        },

        /**
         * Heatmap Chart (e.g. Activity / Engagement by Day and Hour)
         */
        renderHeatmapChart: function(elementId, series, customOpts) {
            var el = document.getElementById(elementId);
            if (!el) return null;

            var options = {
                series: series,
                chart: {
                    height: (customOpts && customOpts.height) ? customOpts.height : 300,
                    type: 'heatmap',
                    toolbar: { show: false },
                    fontFamily: 'inherit'
                },
                dataLabels: { enabled: false },
                colors: [(customOpts && customOpts.baseColor) ? customOpts.baseColor : '#1877F2'],
                xaxis: {
                    labels: { style: { colors: '#747d8c', fontSize: '11px' } }
                },
                yaxis: {
                    labels: { style: { colors: '#747d8c', fontSize: '11px' } }
                },
                grid: { borderColor: '#f1f2f6' }
            };

            var chart = new ApexCharts(el, options);
            chart.render();
            return chart;
        },

        /**
         * Dual-Axis Combo Chart (e.g. Posts vs Engagement Rate)
         */
        renderComboChart: function(elementId, categories, barSeriesName, barData, lineSeriesName, lineData, customOpts) {
            var el = document.getElementById(elementId);
            if (!el) return null;

            var options = {
                series: [{
                    name: barSeriesName,
                    type: 'column',
                    data: barData
                }, {
                    name: lineSeriesName,
                    type: 'line',
                    data: lineData
                }],
                chart: {
                    height: (customOpts && customOpts.height) ? customOpts.height : 320,
                    type: 'line',
                    toolbar: { show: false },
                    fontFamily: 'inherit'
                },
                stroke: { width: [0, 3], curve: 'smooth' },
                colors: (customOpts && customOpts.colors) ? customOpts.colors : ['#000000', '#25F4EE'],
                xaxis: {
                    categories: categories,
                    labels: { style: { colors: '#747d8c', fontSize: '11px' } }
                },
                yaxis: [{
                    title: { text: barSeriesName, style: { color: '#747d8c', fontSize: '11px' } },
                    labels: { formatter: formatNumber, style: { colors: '#747d8c', fontSize: '11px' } }
                }, {
                    opposite: true,
                    title: { text: lineSeriesName, style: { color: '#747d8c', fontSize: '11px' } },
                    labels: {
                        formatter: function(val) { return val ? val.toFixed(1) + '%' : '0%'; },
                        style: { colors: '#747d8c', fontSize: '11px' }
                    }
                }],
                grid: { borderColor: '#f1f2f6' }
            };

            var chart = new ApexCharts(el, options);
            chart.render();
            return chart;
        }
    };
})();

