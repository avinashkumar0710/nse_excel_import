<!DOCTYPE html>
<html lang="en">
<head>
    <title>NSE Dashboard</title>
    <meta charset="UTF-8">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body {
            padding-top: 50px;
            background-color: #f4f6f8;
            transition: background-color 0.3s, color 0.3s;
            font-size: 13px;
        }

        .fixed-header {
            background-color: #ffffff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            z-index: 1030;
            padding: 6px 16px;
            border-radius: 0 0 10px 10px;
        }

        .dashboard-title {
            font-weight: bold;
            color: #2c3e50;
            font-size: 16px;
        }

        #resultTable {
            margin-top: 20px;
            max-height: 660px;
            overflow-y: auto;
            background: #fff;
            border-radius: 10px;
            padding: 0px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }

        table thead th {
            position: sticky;
            top: 0;
            background: #e9ecef;
            z-index: 2;
            font-size: 13px;
            text-align: center;
            cursor: pointer;
        }

        table thead th.asc::after { content: " \2191"; }
        table thead th.desc::after { content: " \2193"; }

        table tbody td {
            font-size: 13px;
            vertical-align: middle;
        }

        table tbody tr:hover { background-color: #d9edf7; }

        .btn-custom {
            padding: 2px 8px;
            font-size: 11px;
            border-radius: 4px;
            border: none;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
             transition: all 0.2s ease-in-out;
        }

        .btn-custom:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 8px rgba(0,0,0,0.3) !important;
}

        .btn-custom-warning { background-color: #ffc107; color: #000; }
        .btn-custom-secondary { background-color: #6c757d; color: #fff; }
        .btn-custom-blue { background-color: #007bff; color: #fff; }

        .form-control-sm {
            font-size: 12px;
            height: 28px;
            padding: 0.25rem 0.5rem;
        }

        .reset-btn {
            position: absolute;
            top: 50%;
            right: 8px;
            transform: translateY(-50%);
            background: none;
            border: none;
            font-size: 14px;
            color: #888;
            cursor: pointer;
        }

        td.high { background-color: #c8e6c9; }
        td.low { background-color: #ffcdd2; }

        .compact td, .compact th {
            padding: 4px 6px !important;
            font-size: 11px;
        }

        .search-box-wide {
            min-width: 250px;
            position: relative;
        }

        .date-box-narrow {
            width: 120px;
        }
        
/* Zebra striping for table rows */
tbody tr:nth-child(odd) {
  background-color: #d4edda !important;
}
tbody tr:nth-child(even) {
  background-color: #ffffff !important;
}

/* Gradient header with borders and sticky position */
thead th {
  background: linear-gradient(to right, #2c3e50, #4ca1af) !important;
  color: #ffffff !important;
  position: sticky;
  top: 0;
  z-index: 10;
  text-align: center;
  border-bottom: 2px solid #ddd;
  border-right: 1px solid #bbb;
  white-space: nowrap;
}
thead th:first-child {
  left: 0;
  z-index: 11;
}

/* Sticky first column */
tbody td:first-child, thead th:first-child {
  position: sticky;
  left: 0;
  background-color: #f1f1f1 !important;
  z-index: 5;
  border-right: 1px solid #ccc;
}

/* Responsive scroll tweaks for mobile */
@media (max-width: 768px) {
  .table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }

  table {
    min-width: 1000px;
  }

  thead th, tbody td {
    font-size: 12px;
    padding: 4px 6px;
  }

  .btn-custom {
    font-size: 11px;
    padding: 4px 8px;
  }
}

.marquee-box {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 2px;
  border: 1px solid rgba(0,0,0,0.1);
  margin: 0 4px;
  font-weight: normal;
  background-color: #ffffff;
  color: #000000;

  transition: all 0.3s ease;
}

.marquee-box:hover {
  box-shadow: 0 3px 6px rgba(0,0,0,0.15);
  transform: scale(1.05);
}

.marquee-box.green {
  background-color: #fafafaff;
  color: #1b5e20;
}
.marquee-box.red {
  background-color: #fdfdfdff;
  color: #b71c1c;
}
.marquee-box.neutral {
  background-color: #f0f0f0;
  color: #444;
}
    </style>
</head>
<body>
<marquee id="marqueeTicker" behavior="scroll" direction="left" scrollamount="4" style="background-color: #ffffff; padding: 8px; font-size: 14px; font-weight: normal; color: #000000; border-bottom: 1px solid #ccc;" onmouseover="this.stop();" onmouseout="this.start();">
  Loading security profits/losses...
</marquee>
<div class="container-fluid">
    <div class="fixed-top fixed-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="mb-0 dashboard-title">📊 NSE Data Dashboard</h2>
            <div class="d-flex gap-2 align-items-center">
                <a href="NSE_graph.php" class="btn btn-custom btn-custom-blue" style="font-size: 12px; box-shadow: 0 2px 4px rgba(0,0,0,0.2);">
  📊 View Graph Report
</a>

                <div class="search-box-wide">
                    <input type="text" id="searchInput" class="form-control form-control-sm w-100" placeholder="🔍 Search symbol/security...">
                    <button class="reset-btn" onclick="resetSearch()">✖</button>
                </div>
                <input type="date" id="startDate" class="form-control form-control-sm date-box-narrow" title="Start Date">
                <input type="date" id="endDate" class="form-control form-control-sm date-box-narrow" title="End Date">
                <button onclick="scrollToTop()" class="btn btn-custom btn-custom-secondary" style="background-color: #d4edda; color: #155724; box-shadow: 0 2px 4px rgba(0,0,0,0.2);">⬆️ Scroll Up</button>
<button onclick="scrollToBottom()" class="btn btn-custom btn-custom-secondary" style="background-color: #d4edda; color: #155724; box-shadow: 0 2px 4px rgba(0,0,0,0.2);">⬇️ Scroll Down</button>
<button onclick="exportToExcel()" class="btn btn-custom btn-custom-warning" style="box-shadow: 0 2px 4px rgba(0,0,0,0.2);">📄 Export Excel</button>
<button id="compactToggleBtn" onclick="toggleCompactView()" class="btn btn-custom btn-custom-blue" style="box-shadow: 0 2px 4px rgba(0,0,0,0.2);">🔄 Compact: Off</button>
            </div>
        </div>
    </div>
</div>

<!-- Table Section -->
<div class="table-responsive" id="resultTable">
    <table class="table table-bordered table-striped table-hover mb-0" id="dataTable">
        <thead class="text-dark">
            <tr>
                <th>Date</th>
                <th>MKT</th>
                <th>Series</th>
                <th>Symbol</th>
                <th>Security</th>
                <th>Prev. Close</th>
                <th>Open</th>
                <th>High</th>
                <th>Low</th>
                <th>Close</th>
                <th>Avg</th>
                <th>Trade Value</th>
                <th>Quantity</th>
                <th>Trades</th>
                <th>Delivery Qty</th>
                <th>52W High</th>
                <th>52W Low</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>

<!-- Load More -->
<div class="text-center mt-4">
    <button id="loadMore" class="btn btn-secondary btn-custom">
        <span id="loadMoreSpinner" class="spinner-border spinner-border-sm me-2 d-none" role="status"></span>
        Load More
    </button>
</div>

<script>
let offset = 0;
const limit = 300;

function loadData(reset = false) {
    if (reset) offset = 0;
    $('#loadMoreSpinner').removeClass('d-none');
    $.ajax({
        url: 'fetch_data.php',
        method: 'GET',
        data: {
            offset: offset,
            limit: limit,
            startDate: $('#startDate').val(),
            endDate: $('#endDate').val(),
            search: $('#searchInput').val()
        },
        success: function(data) {
            if (reset) $('#dataTable tbody').empty();
            const rows = $(data);
            rows.each(function () {
                const row = $(this);
                row.find('td').each(function (i) {
                    const text = $(this).text();
                    if ([7, 8, 15, 16].includes(i)) {
                        $(this).addClass(i === 7 || i === 15 ? 'high' : 'low');
                    }
                });
            });
            $('#dataTable tbody').append(rows);
            $('#loadMoreSpinner').addClass('d-none');
        },
        error: function() {
            $('#resultTable').append('<p class="text-danger">⚠️ Failed to load data.</p>');
            $('#loadMoreSpinner').addClass('d-none');
        }
    });
}

loadData();

$('#loadMore').click(function() {
    offset += limit;
    loadData();
});

function scrollToTop() {
    document.getElementById('resultTable').scrollTo({ top: 0, behavior: 'smooth' });
}

function scrollToBottom() {
    const container = document.getElementById('resultTable');
    container.scrollTo({ top: container.scrollHeight, behavior: 'smooth' });
}

function resetSearch() {
    $('#searchInput').val('');
    $('#startDate').val('');
    $('#endDate').val('');
    loadData(true);
}

$('#searchInput, #startDate, #endDate').on('input', function() {
    loadData(true);
});

function exportToExcel() {
    const wb = XLSX.utils.table_to_book(document.getElementById('dataTable'), {sheet: "NSE Data"});
    XLSX.writeFile(wb, 'nse_data.xlsx');
}

function toggleCompactView() {
  const table = document.getElementById('dataTable');
  const btn = document.getElementById('compactToggleBtn');
  const isCompact = table.classList.toggle('compact');
  btn.innerHTML = isCompact ? '🔄 Compact: On' : '🔄 Compact: Off';
}

function updateMarqueeFromTable() {
  const rows = document.querySelectorAll("#dataTable tbody tr");
  if (!rows.length) return;

  const profits = [];

  rows.forEach(row => {
    const symbol = row.cells[4]?.textContent.trim();
    const close = parseFloat(row.cells[9]?.textContent.replace(/[^\d.-]/g, ''));
    const prevClose = parseFloat(row.cells[5]?.textContent.replace(/[^\d.-]/g, ''));

    if (symbol && !isNaN(close) && !isNaN(prevClose)) {
      const change = close - prevClose;
      const percent = ((change / prevClose) * 100).toFixed(2);
      const direction = change > 0 ? '🟢' : (change < 0 ? '🔻' : '➖');
      const colorClass = change > 0 ? 'green' : (change < 0 ? 'red' : 'neutral');
      const emoji = change > 0 ? '📈' : (change < 0 ? '📉' : '➖');
      const box = `<span class='marquee-box ${colorClass}'>${emoji} ${symbol}: ${direction} ₹${change.toFixed(2)} (${percent}%)</span>`;
      profits.push({ html: box, sortKey: Math.abs(change) });
    }
  });

  // Sort by absolute change descending
  profits.sort((a, b) => b.sortKey - a.sortKey);

  // Join only HTML parts
  const formatted = profits.map(item => item.html);
  document.getElementById("marqueeTicker").innerHTML = formatted.join(" ");
}

setTimeout(updateMarqueeFromTable, 2000);

document.querySelectorAll("th").forEach(headerCell => {
    headerCell.addEventListener("click", () => {
        const table = headerCell.closest("table");
        const tbody = table.querySelector("tbody");
        const index = Array.from(headerCell.parentElement.children).indexOf(headerCell);
        const asc = !headerCell.classList.contains("asc");
        Array.from(tbody.querySelectorAll("tr"))
            .sort((a, b) => {
                const aText = a.children[index].textContent.trim();
                const bText = b.children[index].textContent.trim();
                return asc ? aText.localeCompare(bText, undefined, {numeric: true}) : bText.localeCompare(aText, undefined, {numeric: true});
            })
            .forEach(tr => tbody.appendChild(tr));
        table.querySelectorAll("th").forEach(th => th.classList.remove("asc", "desc"));
        headerCell.classList.toggle("asc", asc);
        headerCell.classList.toggle("desc", !asc);
    });
});
</script>

</body>
</html>
