<!DOCTYPE html>
<html>
<head>
    <title>Upload NSE Excel</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .feedback { margin-top: 15px; font-weight: bold; }
        .loader { display: none; margin-top: 10px; }
    </style>
    <script>
        function showLoader() {
            document.getElementById('feedback').innerHTML = "Uploading, please wait...";
            document.getElementById('loader').style.display = 'block';
        }
    </script>
</head>
<body>
    <h2>Upload Daily NSE Excel File</h2>
    <form action="import.php" method="post" enctype="multipart/form-data" onsubmit="showLoader()">
        <input type="file" name="excelFile" accept=".xls,.xlsx" required>
        <br><br>
        <input type="submit" value="Upload & Import">
        <div id="feedback" class="feedback"></div>
        <div id="loader" class="loader">
            <img src="https://i.gifer.com/ZZ5H.gif" alt="Loading" width="50">
        </div>
    </form>
</body>
</html>
