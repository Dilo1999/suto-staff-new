<!DOCTYPE html>
<head>
    <script type="text/javascript" src="https://unpkg.com/xlsx@0.15.1/dist/xlsx.full.min.js"></script>
</head>

<body>
    <div class="row print">
        <h2>Final Payments Reports</h2>

        <div class="large-12 columns panel">
            <form action="" method="post">
                <label for="">From Date:</label>
                <input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('Y-m-d H:i:s'); ?>">
                <label for="">To Date:</label>
                <input class="date" type="text" id="to_date" name="to_date">

                <button name="submit" class="button small warning" type="submit">Generate</button>
                <button type="button" class="button small success" id="export_button">Export</button>
            </form>
        </div>
        <?php if (isset($_POST['submit'])) {
          echo '<h2>Date Range: ' . $_POST['from_date'] . ' - ' . $_POST['to_date'] . '</h2>';
        } ?>
    </div>

    <script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
    <script type="text/javascript">
        $(document).ready(function() {

            $('.date').appendDtpicker({
                current: new Date(),
                dateFormat: "YYYY-MM-DD",
                dateOnly: true,
                closeOnSelected: true,
            });
        });

        function fnExcelReport(type) {
            var data = document.getElementById('datatable');
            var file = XLSX.utils.table_to_book(data, {
                sheet: "sheet1"
            });
            XLSX.write(file, {
                bookType: type,
                bookSST: true,
                type: 'base64'
            });
            var fileName = "Final_Payment_Report_" + $("#from_date").val() + "_" + $("#to_date").val() + '.';
            XLSX.writeFile(file, fileName + type);
        }

        document.getElementById('export_button').addEventListener('click', () => {
            fnExcelReport('xlsx');
        });
    </script>

    <?php
    echo "<div class='row print'>";
    echo "<table class='large-12 columns' id='datatable'>";
    echo '<thead>';
    echo '<tr>';
    echo "<td>Date</td>
	      <td>Receipt #</td>
          <td>Type</td>
          <td>Location</td>
          <td>Model</td>
          <td>Reg #</td>
          <td>Customer</td>
          <td>Sale</td>
          <td>max_discount</td>
          <td>Amount</td>
          <td>Taken by</td>
          </tr></thead>";

    $paymentQuery = "SELECT * FROM payments WHERE amount > 0 AND payment_date BETWEEN :from_date AND :to_date AND type = 'final' ORDER by type ASC";
    $paymentSql = $db->prepare($paymentQuery);
    $paymentSql->execute([':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']]);
    $paymentRows = $paymentSql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($paymentRows as $paymentRows) {
      echo '<tr>';
      echo '<td>' . $paymentRows['payment_date'] . '</td>';
      echo '<td>' . $paymentRows['id'] . '</td>';
      echo "<td><span class='label success'>Final</span></td>";

      $agentQuery = "SELECT * FROM locations WHERE id='" . $paymentRows['agent_id'] . "' LIMIT 1";
      $locationsql = $db->prepare($agentQuery);
      $locationsql->execute();
      $agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($agentRows as $agentRows) {
        echo '<td>' . $agentRows['name'] . '</td>';
      }

      $installmentQuery = "SELECT * FROM installments WHERE id='" . $paymentRows['installment_id'] . "' LIMIT 1";
      $installmentSql = $db->prepare($installmentQuery);
      $installmentSql->execute();
      $installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($installmentRows as $installmentRows) {
        $membersQuery = "SELECT * FROM members WHERE id='" . $installmentRows['user'] . "' LIMIT 1";
        $membersSql = $db->prepare($membersQuery);
        $membersSql->execute();
        $membersRows = $membersSql->fetchAll(PDO::FETCH_ASSOC);

        foreach ($membersRows as $membersRows) {
          $productQuery = "SELECT * FROM products WHERE id='" . $membersRows['product'] . "' LIMIT 1";
          $productSql = $db->prepare($productQuery);
          $productSql->execute();
          $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

          foreach ($productRows as $productRows) {
            echo '<td>' . $productRows['name'] . '</td>';
            echo '<td>' . $productRows['registration_number'] . '</td>';
          }

          echo "<td>{$membersRows['fullname']} - {$membersRows['id_no']} - {$membersRows['contact_no']}</td>";

          $saleAmount = $paymentRows['amount'];
          $max_discount = $paymentRows['max_discount'];
          $amount = $saleAmount - $max_discount;

          echo "<td style='text-align:right;'>" . number_format($saleAmount, 2) . '</td>';
          echo "<td style='text-align:right;'>" . number_format($max_discount, 2) . '</td>';
          echo "<td style='text-align:right;'>" . number_format($amount, 2) . '</td>';

          $staffQuery = "SELECT * FROM sales_staff WHERE id='" . $paymentRows['taken_by'] . "'";
          $staffSql = $db->prepare($staffQuery);
          $staffSql->execute();
          $staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
          foreach ($staffRows as $staffRows) {
            echo '<td>' . $staffRows['fullname'] . '</td>';
          }
        }
      }
      echo '</tr>';
    }
    echo '</table>';

    $sumquery = "SELECT SUM(amount) as total, SUM(max_discount) as max_discount FROM payments WHERE payment_date BETWEEN :from_date AND :to_date AND type = 'final' ORDER by type ASC";
    $sumsql = $db->prepare($sumquery);
    $sumsql->execute([':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']]);
    $sumrows = $sumsql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($sumrows as $sumrows) {
      $grandtotal = $sumrows['total'] - $sumrows['max_discount']; ?>
        <table>
            <tr>
                <td>SALE TOTAL</td>
                <td>:</td>
                <td style="text-align: right;"><?php echo '' . number_format($sumrows['total'], 2) . ''; ?></td>
            </tr>
            <tr>
                <td>max_discount TOTAL</td>
                <td>:</td>
                <td style="text-align: right;"><?php echo '' . number_format($sumrows['max_discount'], 2) . ''; ?></td>
            </tr>
            <tr>
                <td>GRAND TOTAL</td>
                <td>:</td>
                <td style="text-align: right;"><?php echo '' . number_format($grandtotal, 2) . ''; ?></td>
            </tr>
        </table>
    <?php
    }
    echo '</div>';
    ?>
</body>

</html>
