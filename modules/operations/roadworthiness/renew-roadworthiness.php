<!DOCTYPE html>
<head>
    <script type="text/javascript" src="https://unpkg.com/xlsx@0.15.1/dist/xlsx.full.min.js"></script>
</head>

<body>
    <div class="row print">
        <h4>ROADWORTHINESS RENEWALS</h4>

        <div class="large-12 columns panel">
            <form action="" method="post">
                <label for="">From Date:</label>
                <input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('Y-m-d H:i:s'); ?>">
                <label for="">To Date:</label>
                <input class="date" type="text" id="to_date" name="to_date" value="<?php echo date('Y-m-d H:i:s'); ?>">

                <button name="submit" class="button small warning" type="submit">Generate</button>
                <button type="button" class="button small success" id="export_button">Export</button>
            </form>
        </div>
        <?php if (isset($_POST['submit'])) {
          echo '<h4>DATE RANGE : ' . $_POST['from_date'] . ' - ' . $_POST['to_date'] . '</h4>';
        } ?>
    </div>

    <script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
    <script type="text/javascript">
        $(document).ready(function() {

            $('*[name=from_date]').appendDtpicker({
                current: new Date(),
                dateFormat: "YYYY-MM-DD",
                dateOnly: true,
                closeOnSelected: true,
            });

            $('*[name=to_date]').appendDtpicker({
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
            var fileName = "Expired_Roadworthiness_" + $("#from_date").val() + "_" + $("#to_date").val() + '.';
            XLSX.writeFile(file, fileName + type);
        }
        document.getElementById('export_button').addEventListener('click', () => {
            fnExcelReport('xlsx');
        });
    </script>

    <?php
    echo "<div class='row print'>";
    echo "<table class='large-12 columns' style= 'padding-left: 10px; padding-right: 10px;' id='datatable'>";
    echo '<thead>';
    echo '<tr>';
    echo "<td>Created:</td>
    <td>Created By:</td>
    <td>Model:</td>
    <td>Engine #:</td>
    <td>Owner:</td>
    <td>Reg #:</td>
    <td>From:</td>
    <td>To:</td>
    <td>Countdown:</td>
    <td>Amount:</td>
    <td>Type:</td>
    <td>Status:</td>
    <td>Remarks:</td>
    </tr></thead>";

    $anualQuery = "SELECT roadworthiness.*, pro.engine_no, pro.frame_no, pro.name, pro.registration_number, mem.fullname, mem.id_no, mem.contact_no FROM roadworthiness, (select fullname, id_no, contact_no, product from members group by product) as mem, (select engine_no, frame_no, name, registration_number, id from products group by id) as pro
		WHERE product_id = mem.product AND product_id = pro.id AND sticker_status = 'expired' AND created_date BETWEEN :from_date AND :to_date  ORDER BY created_date DESC";

    $anualSql = $db->prepare($anualQuery);
    $anualSql->execute();
    $anualRows = $anualSql->fetchAll(PDO::FETCH_ASSOC);

    foreach ($anualRows as $anualRows) {
      echo '<tr>';
      echo '<td>' . $anualRows['created_date'] . '</td>';
      echo '<td>' . $anualRows['created_by'] . '</td>';
      echo '<td>' . $anualRows['name'] . '</td>';
      echo '<td>' . $anualRows['engine_no'] . '</td>';
      echo "<td>{$anualRows['fullname']} - {$anualRows['id_no']} - {$anualRows['contact_no']}</td>";

      echo "<td><span class='radius primary label'>" . $anualRows['registration_number'] . '</span></td>';
      echo "<td style='color:blue;'>" . $anualRows['from_date'] . '</td>';
      echo "<td style='color:blue;'>" . $anualRows['to_date'] . '</td>';

      $toDate = date_create_from_format('Y-m-d', $anualRows['to_date']);
      $nowDate = date_create_from_format('Y-m-d', date('Y-m-d H:i:s'));
      $difDays = (array) date_diff($toDate, $nowDate);
      echo '<td>' . $difDays['days'] . '</td>';
      echo '<td>' . $anualRows['fee_amount'] . '</td>';

      if ($anualRows['sticker_type'] == 'new') {
        echo "<td><span class='radius success label'>New</span></td>";
      } else {
        echo "<td><span class='radius alert label'>Renewal</span></td>";
      }

      if ($anualRows['sticker_status'] == 'active') {
        echo "<td><span class='radius success label'>Active</span></td>";
      } elseif ($anualRows['sticker_status'] == 'expired') {
        echo "<td><span class='radius alert label'>Expired</span></td>";
      } else {
        echo "<td><span class='radius black label'>Deactivated</span></td>";
      }
      echo '<td>' . $anualRows['remarks'] . '</td>';
      echo '</tr>';
    }

    echo '</table>';

    $sumquery = "SELECT SUM(fee_amount) as total FROM roadworthiness WHERE sticker_status = 'expired' AND created_date BETWEEN :from_date AND :to_date ORDER BY created_date DESC";
    $sumsql = $db->prepare($sumquery);
    $sumsql->execute([':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']]);
    $sumrows = $sumsql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($sumrows as $sumrows) { ?>
        <table>
            <tr>
                <td>TOTAL</td>
                <td>:</td>
                <td style="text-align: right;"><?php echo '' . number_format($sumrows['total'], 2) . ''; ?></td>
            </tr>
        </table>
    <?php }
    echo '</div>';
    ?>
</body>

</html>
