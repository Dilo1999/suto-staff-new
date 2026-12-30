<?php
if (!defined('direct')) {
  die('Sorry');
} ?>

<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="row">
	<h3>AUTO VERIFY BANK STATEMENT:</h3>
	<?php
 $matched = [];
 $not_matched = [];

 if (isset($_POST['autoverify'])) {
   try {
     $from_date = $_POST['from_date'];
     $to_date = $_POST['to_date'];

     // GET BANK STATEMENTS
     $bankQuery = "SELECT *
     FROM bank_statements
     WHERE is_verified = 'no' AND DATE(posted_date) BETWEEN DATE(:from_date) AND DATE(:to_date)
     ORDER BY posted_date";
     $bankSql = $db->prepare($bankQuery);
     $bankSql->execute([':from_date' => $from_date, ':to_date' => $to_date]);

     $bankRows = $bankSql->fetchAll(PDO::FETCH_ASSOC);
     $bankCount = count($bankRows);

     if ($bankCount > 0) {
       foreach ($bankRows as $bankRows) {
         // Normalize the bank credit amount (strip thousands separators like "2,100.00")
         $creditAmount = (float) str_replace(',', '', (string) $bankRows['credit_amount']);

         // -----------------------------------------------
         //   INDIVIDUAL ERROR CHECKS
         // -----------------------------------------------
         // Check Reference
         $checkRef = $db->prepare('SELECT id FROM payment_master WHERE CONVERT(referenceNumber USING utf8) = :referenceNumber');
         $checkRef->execute([':referenceNumber' => $bankRows['reference_number']]);
         $refExists = $checkRef->fetchAll(PDO::FETCH_ASSOC);

         // Check Amount
         $checkAmount = $db->prepare('SELECT id FROM payment_master WHERE amount = :amount');
         $checkAmount->execute([':amount' => $bankRows['credit_amount']]);
         $amountExists = $checkAmount->fetchAll(PDO::FETCH_ASSOC);

         // Check Date
         $checkDate = $db->prepare('SELECT id FROM payment_master WHERE DATE(referenceDate)=DATE(:postedDate)');
         $checkDate->execute([':postedDate' => $bankRows['posted_date']]);
         $dateExists = $checkDate->fetchAll(PDO::FETCH_ASSOC);

         // -----------------------------------------------
         //   MAIN MATCH QUERY (with ±5 day tolerance)
         //   A receipt can be matched to only ONE bank statement row,
         //   so skip receipts that a verified row already points to.
         //   (A receipt verified manually before its statement was
         //   uploaded has no row yet, so it can still be matched.)
         // -----------------------------------------------
         $payQuery = "SELECT pm.*,
         (SELECT COUNT(*) FROM bank_statements bs
           WHERE bs.is_verified = 'yes'
           AND CONVERT(bs.verified_remark USING utf8) LIKE CONCAT('%[Receipt : R-', pm.id, ']%')) AS linkedRows
         FROM payment_master pm
         WHERE CONVERT(pm.referenceNumber USING utf8) = :referenceNumber
         AND ABS(DATEDIFF(DATE(pm.referenceDate), DATE(:referenceDate))) <= 5
         AND pm.amount = :amount
         ORDER BY pm.id";

         $paySql = $db->prepare($payQuery);
         $paySql->execute([
           ':referenceNumber' => $bankRows['reference_number'],
           ':referenceDate' => $bankRows['posted_date'],
           ':amount' => $creditAmount,
         ]);

         // Take the first matching receipt that is not already linked
         $payResult = null;
         $usedReceipts = [];
         foreach ($paySql->fetchAll(PDO::FETCH_OBJ) as $candidate) {
           if ((int) $candidate->linkedRows === 0) {
             $payResult = $candidate;
             break;
           }
           $usedReceipts[] = 'R-' . $candidate->id;
         }

         // -----------------------------------------------
         //       MATCH NOT FOUND  → SHOW DETAILS
         // -----------------------------------------------

         if ($payResult === null) {
           $errors = [];

           // Check if reference number exists
           $refCheck = $db->prepare('SELECT * FROM payment_master WHERE CONVERT(referenceNumber USING utf8) = :referenceNumber');
           $refCheck->execute([':referenceNumber' => $bankRows['reference_number']]);
           $refResult = $refCheck->fetch(PDO::FETCH_ASSOC);

           if ($usedReceipts) {
             $errors[] = '❌ Already matched: receipt ' . implode(', ', $usedReceipts) . ' is linked to another bank statement row (check for a duplicate upload or a second transfer)';
           } elseif (!$refResult) {
             $errors[] = '❌ Reference # does not exist';
           } else {
             // If ref exists, check which fields mismatch
             if ((float) $refResult['amount'] != $creditAmount) {
               $errors[] = '❌ Amount mismatch (Bank: ' . number_format($creditAmount, 2, '.', ',') . ' | Payment : ' . number_format($refResult['amount'], 2, '.', ',') . ')';
             }
             if ($refResult['referenceDate'] != $bankRows['posted_date']) {
               $errors[] = '❌ Date mismatch (Bank : ' . formatDate($bankRows['posted_date']) . ' | Payment : ' . formatDate($refResult['referenceDate']) . ')';
             }
           }

           // If still no errors (should rarely happen)
           if (empty($errors)) {
             $errors[] = '❌ Ref, Date, Amount do not match any payment';
           }

           $errorDetails = implode('<br>', $errors);
           $not_matched[] =
             "<b>Bank Ref:</b> {$bankRows['reference_number']} | <b>Posted Date:</b> " . formatDate($bankRows['posted_date']) . ' | <b>Amount:</b> ' . number_format($bankRows['credit_amount'], 2, '.', ',') . "<br><b>Issues:</b>{$errorDetails}<hr>";
           continue;
         }
        // -----------------------------------------------
        //         MATCH FOUND (SUCCESS)
        // -----------------------------------------------
        $payRemarks = 'Payment [Receipt : R-' . $payResult->id . '] auto verified by ' . $_SESSION['staffname'] . ' on ' . date('Y-m-d') . ' with bank statement';
        $bankRemarks = 'Bank statement auto verified by ' . $_SESSION['staffname'] . ' on ' . date('Y-m-d') . ', with [Receipt : R-' . $payResult->id . '] | [Customer : CUS-' . sprintf('%06d', $payResult->user) . ']';
        
        
        //----------UPDATE PAYMENT MASTER----------//
        $updateSql = $db->prepare('UPDATE payment_master SET isVerified=:isVerified, verifiedBy=:verifiedBy, verifiedDate=:verifiedDate, remarks=:remarks, depositAccountId=:depositAccountId WHERE id=:paymasterId LIMIT 1');
        $updateSql->execute([
            ':isVerified' => 'yes',
            ':verifiedBy' => $_SESSION['staffname'],
            ':verifiedDate' => date('Y-m-d'),
            ':remarks' => $payRemarks,
            ':depositAccountId' => $bankRows['depositaccount_Id'],
            ':paymasterId' => $payResult->id]
        );
            
        //----------UPDATE BANK STATEMENT----------//
        $updateStatement = $db->prepare('UPDATE bank_statements SET is_verified=:is_verified, verified_remark=:verified_remark WHERE bankstatement_Id=:bankstatement_Id LIMIT 1');
        $updateStatement->execute([
            ':is_verified' => 'yes',
            ':verified_remark' => $bankRemarks,
            ':bankstatement_Id' => $bankRows['bankstatement_Id']
        ]);
            
        //Automatcally add a remarks//
        if ($payResult->isFirstPay == true) {
            $remarksQuery = 'INSERT INTO remarks(remarks, created_date, created_by, member_id) VALUES (:remarks, :created_date, :created_by, :member_id)';
            $remarksSql = $db->prepare($remarksQuery);
            $remarksSql->execute([
                ':remarks' => $payRemarks,
                ':created_date' => date('Y-m-d H:i:s'),
                ':created_by' => $_SESSION['staffname'],
                ':member_id' => $payResult->user]
            );
        }
        
        $matched[] = "✔ Bank statement reference <b>{$bankRows['reference_number']}</b> matched with receipt <b>R-{$payResult->id}</b>";
       }
     } else {
       echo "<div class='alert-box alert'>No bank statements found</div>";
     }
     // -----------------------------------------------
     //   SWEETALERT2 POPUP
     // -----------------------------------------------

     $summary_html =
       '<b>Matched (' .
       count($matched) .
       '):</b><br>' .
       (count($matched) ? implode('<br>', $matched) : 'None') .
       '<br><br>
       <b>Not Matched (' .
       count($not_matched) .
       '):</b><br>' .
       (count($not_matched) ? implode('', $not_matched) : 'None');

     echo "<script>
          Swal.fire({
              icon: 'info',
              title: " .
       json_encode("Bank Statement Verification ({$from_date} to {$to_date})") .
       ",
              html: " .
       json_encode($summary_html) .
       ",
              width: '1000px',
              scrollbarPadding: false
          });
      </script>";
   } catch (PDOException $e) {
     echo "<div class='alert-box alert'>" . $e->getMessage() . '</div>';
   }
 }

 function formatDate($datetimeStr, $longFormat = false)
 {
   $dateObj = new DateTime($datetimeStr);

   if ($longFormat) {
     // Long readable format: Tuesday, December 2, 2025
     return $dateObj->format('l, F j, Y');
   } else {
     // Simple Y-m-d
     return $dateObj->format('Y-m-d');
   }
 }
 ?>

	<form method="post">
		<div class='large-12 columns' id="info-box"></div>

		<div class="large-12 panel columns">
			<div class="large-6 columns">
				<label for="">Verify From:</label>
				<input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('Y-m-d'); ?>">
			</div>
			<div class="large-6 columns">
				<label for="">Verify To:</label>
				<input type="text" class="date" id="to_date" name="to_date" value="<?php echo date('Y-m-d'); ?>">
			</div>
			<hr>

			<div class="alert-box info radius">Are you sure you want to do auto verify bank statements?</div>
			<div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
			<button type="submit" name="autoverify" id="autoverify" class="button highlight radius">Verify</button>

		</div>
	</form>
</div>


<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">

    $(document).ready(function() {
        $('*[name=from_date], *[name=to_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
	});
</script>
