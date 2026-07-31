import Chart from 'chart.js/auto';

window.Chart = Chart;
document.dispatchEvent(new Event('tes:chart-ready'));
