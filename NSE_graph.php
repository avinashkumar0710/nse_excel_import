<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>NSE Graph Dashboard</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <style>
    body {
      background-color: #fff;
      padding: 20px;
      color: #000;
    }
    h2 {
      font-size: 20px;
      color: #2c3e50;
    }
    canvas {
      max-width: 100%;
      background: #fff;
      border-radius: 10px;
      padding: 16px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }
  </style>
</head>
<body>
  <div class="container">
    <h2 class="mb-4">📊 NSE PowerBI-style Dashboard</h2>

    <div class="row mb-4">
      <div class="col-md-3">
        <label for="symbolSelect" class="form-label">Select Symbols</label>
        <select multiple id="symbolSelect" class="form-select"></select>
      </div>
      <div class="col-md-3">
        <label for="dateRange" class="form-label">Select Date Range</label>
        <input type="text" id="dateRange" class="form-control">
      </div>
      <div class="col-md-3">
        <label for="groupingSelect" class="form-label">Group By</label>
        <select id="groupingSelect" class="form-select">
          <option value="none">None</option>
          <option value="week">Week</option>
          <option value="month">Month</option>
        </select>
      </div>
      <div class="col-md-3 d-flex align-items-end">
        <button class="btn btn-success me-2" id="exportBtn">Export to Excel</button>
        <button class="btn btn-primary" id="downloadChart">Download Chart</button>
      </div>
    </div>

    <canvas id="heatmapChart" height="120"></canvas>
    <div id="summaryStats" class="mt-3"></div>
    <table id="nseTable" class="table table-striped d-none">
      <?php include 'fetch_data.php'; ?>
    </table>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
  <script>
    let data = [];

    async function fetchLiveData() {
      const response = await fetch('fetch_data.php');
      document.querySelector('#nseTable').innerHTML = await response.text();
      parseTable();
      renderChart();
    }

    function parseTable() {
      data = [];
      const rows = Array.from(document.querySelectorAll("#nseTable tr"));
      rows.forEach(row => {
        const cells = row.querySelectorAll("td");
        if (cells.length >= 17) {
          const symbol = cells[3].textContent.trim();
          const skipList = ['BINANIIND','BHAGCHEM','BFUTILITIE','BFINVEST','BETA','BESTAGRO','BERGEPAINT','BEPL','BEML','BHAGERIA','BHAGYANGR','BHANDARI','BIKEWO','BIKAJI','BIGBLOC','BHARTIHEXA','BHARATWIRE','BHARATRAS'];
          if (skipList.includes(symbol)) return;
          const date = cells[0].textContent.trim();
          const open = parseFloat(cells[6].textContent.replace(/[^\d.]/g, ''));
          const close = parseFloat(cells[9].textContent.replace(/[^\d.]/g, ''));
          const change = (((close - open) / open) * 100).toFixed(2);
          data.push({
            date,
            symbol,
            open,
            high: parseFloat(cells[7].textContent.replace(/[^\d.]/g, '')),
            low: parseFloat(cells[8].textContent.replace(/[^\d.]/g, '')),
            close,
            tradeValue: parseFloat(cells[11].textContent.replace(/[^\d.]/g, '')),
            percentChange: parseFloat(change),
            profitLoss: (close - open).toFixed(2)
          });
        }
      });
    }

    document.addEventListener("DOMContentLoaded", async function () {
      await fetchLiveData();
      const uniqueSymbols = [...new Set(data.map(d => d.symbol))];
      const select = document.getElementById("symbolSelect");
      uniqueSymbols.forEach(sym => {
        const opt = document.createElement("option");
        opt.value = sym;
        opt.textContent = sym;
        select.appendChild(opt);
      });

      flatpickr("#dateRange", {
        mode: "range",
        dateFormat: "Y-m-d",
        onChange: renderChart
      });

      document.getElementById("symbolSelect").addEventListener("change", renderChart);
      document.getElementById("groupingSelect").addEventListener("change", renderChart);
      document.getElementById("downloadChart").addEventListener("click", function () {
        const link = document.createElement('a');
        link.href = heatmapChart.toBase64Image();
        link.download = 'nse_chart.png';
        link.click();
      });

      renderChart();
    });

    let heatmapChart;

    function groupData(filtered, groupBy) {
      const grouped = {};
      filtered.forEach(d => {
        let key = d.date;
        if (groupBy === "week") {
          const dt = new Date(d.date);
          const week = `${dt.getFullYear()}-W${Math.ceil(dt.getDate() / 7)}`;
          key = `${d.symbol}-${week}`;
        } else if (groupBy === "month") {
          key = `${d.symbol}-${d.date.slice(0, 7)}`;
        } else {
          key = `${d.symbol}-${d.date}`;
        }
        if (!grouped[key]) grouped[key] = [];
        grouped[key].push(d);
      });

      return Object.entries(grouped).map(([key, items]) => {
        const totalOpen = items.reduce((sum, i) => sum + i.open, 0);
        const totalClose = items.reduce((sum, i) => sum + i.close, 0);
        const avgOpen = totalOpen / items.length;
        const avgClose = totalClose / items.length;
        const avgChange = ((avgClose - avgOpen) / avgOpen) * 100;
        return {
          label: key,
          percentChange: avgChange.toFixed(2),
          profitLoss: (avgClose - avgOpen).toFixed(2)
        };
      });
    }

    function renderChart() {
      const selectedSymbols = Array.from(document.getElementById("symbolSelect").selectedOptions).map(opt => opt.value);
      const dateRange = document.getElementById("dateRange").value.split(" to ");
      const groupBy = document.getElementById("groupingSelect").value;

      let filtered = data;
      if (selectedSymbols.length > 0) {
        filtered = filtered.filter(d => selectedSymbols.includes(d.symbol));
      }
      if (dateRange.length === 2) {
        const [start, end] = dateRange;
        filtered = filtered.filter(d => d.date >= start && d.date <= end);
      }

      const groupedData = groupData(filtered, groupBy);

      const ctx = document.getElementById('heatmapChart').getContext('2d');
      const labels = groupedData.map(d => d.label);
      const values = groupedData.map(d => parseFloat(d.percentChange));
      const backgroundColors = values.map(val => val > 0 ? 'rgba(76, 175, 80, 0.6)' : 'rgba(244, 67, 54, 0.6)');
      const borderColors = values.map(val => val > 0 ? '#4caf50' : '#f44336');

      if (heatmapChart) heatmapChart.destroy();

      heatmapChart = new Chart(ctx, {
        type: 'bar',
        data: {
          labels,
          datasets: [{
            label: '% Change in Price',
            data: values,
            backgroundColor: backgroundColors,
            borderColor: borderColors,
            borderWidth: 1,
            borderRadius: 4
          }]
        },
        options: {
          responsive: true,
          plugins: {
            tooltip: {
              callbacks: {
                label: function (context) {
                  const item = groupedData[context.dataIndex];
                  return `${item.label} | P/L: ₹${item.profitLoss} | %: ${item.percentChange}%`;
                }
              }
            }
          },
          scales: {
            x: {
              ticks: {
                autoSkip: false,
                maxRotation: 90,
                minRotation: 60
              }
            }
          }
        }
      });

      const totalPL = groupedData.reduce((acc, item) => acc + parseFloat(item.profitLoss), 0).toFixed(2);
      document.getElementById("summaryStats").innerHTML = `<h5>Total Net Profit/Loss: ₹${totalPL}</h5>`;
    }

    document.getElementById("exportBtn").addEventListener("click", function () {
      const ws = XLSX.utils.json_to_sheet(data);
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, "NSE Data");
      XLSX.writeFile(wb, "nse_dashboard_data.xlsx");
    });

    setInterval(fetchLiveData, 60000);
  </script>
</body>
</html>
