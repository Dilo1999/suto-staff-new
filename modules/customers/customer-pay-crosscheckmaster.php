<?php
if (!defined('direct')) {
  die('Sorry');
} ?>
<div class="row">
    <?php if (isset($_GET['id'])) {
      $checkMemQuery = 'SELECT * FROM members WHERE id=:member_id';
      $checkMemSql = $db->prepare($checkMemQuery);
      $checkMemSql->execute([':member_id' => $_GET['id']]);
      $memberRows = $checkMemSql->fetch(PDO::FETCH_ASSOC);

      if (!$memberRows) {
      } else {
        $sale_price = 0;
        $max_discount = 0;
        $special_discount = 0;
        $min_advance = 0;
        $financialChargeTotal = 0;
        $principle = 0;
        $finalDeal = 0;
        $monthly = 0;
        $balance = 0;
        $initialBalance = 0;

        echo '<hr>';
        echo "START CUSTOMER {$memberRows['id_no']}";
        echo '<hr>';

        $sale_price = $memberRows['sale_price'];
        $max_discount = $memberRows['max_discount'];
        $special_discount = $memberRows['special_discount'];
        $sale_type = $memberRows['sale_type'];

        if ($sale_type == 'installment') {
          $min_advance = $memberRows['min_advance'];
          $duration = $memberRows['installment_duration'];
          $financial_charge = $memberRows['financial_charge'];
          $principle = $sale_price - ($max_discount + $special_discount + $min_advance);

          if ($financial_charge == 'yes') {
            $financialChargeTotal = $principle * 0.025 * $duration;
          } else {
            $financialChargeTotal = 0;
          }

          $finalDeal = $principle + $financialChargeTotal;
          $monthly = $finalDeal / $duration;
          $balance = $finalDeal;

          $initialBalance = $sale_price - ($max_discount + $special_discount + $min_advance);

          $checkPayQuery = "SELECT id, installment_id, payment_date, taken_by, user, type, method, payment_of, referenceDate, referenceNumber, agent_id, payment_master_id, remarks, sum(amount) as amount
                    FROM payments
                    WHERE user=:member_id AND type IN ('first', 'bookingfee', 'additionaladvance', 'installment', 'final', 'cash', 'exchange')
                    GROUP BY payment_date
                    ORDER BY payment_date";

          $checkPaySql = $db->prepare($checkPayQuery);
          $checkPaySql->execute([':member_id' => $memberRows['id']]);
          $checkPayCount = $checkPaySql->rowCount();
          echo "checkPayCount : {$checkPayCount}<br><br><br>";

          if ($checkPayCount > 0) {
            $checkPayRows = $checkPaySql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($checkPayRows as $checkPayRows) {
              echo "sale_price : {$sale_price}<br>";
              echo "min_advance : {$min_advance}<br>";
              echo "special_discount : {$special_discount}<br>";
              echo "principle : {$principle}<br>";
              echo "finalDeal : {$finalDeal}<br>";
              echo '<hr>';

              echo "payment_date : {$checkPayRows['payment_date']} | taken_by : {$checkPayRows['taken_by']} | installment_id : {$checkPayRows['installment_id']} | amount : {$checkPayRows['amount']} | balance : {$balance}<br/>";

              if ($checkPayRows['type'] == 'first' || $checkPayRows['type'] == 'additionaladvance') {
                echo 'FIRST PAYMNENTS<br>';
                $payCheck = 'SELECT * FROM payment_master WHERE user=:member_id AND DATE(payment_date)=DATE(:payment_date) LIMIT 1;';
                $paySql = $db->prepare($payCheck);
                $paySql->execute([':member_id' => $memberRows['id'], ':payment_date' => $checkPayRows['payment_date']]);
                $payCount = $paySql->rowCount();
                echo "payCount : {$payCount}<br/>";

                if ($payCount == 0) {
                  echo 'No payment master records found<hr>';

                  $addPay = "INSERT into payment_master(user, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount, balance)
                                VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :balance)";

                  $addPaySql = $db->prepare($addPay);
                  $addPaySql->execute([
                    ':user' => $memberRows['id'],
                    ':referenceDate' => $checkPayRows['referenceDate'],
                    ':referenceNumber' => $checkPayRows['referenceNumber'],
                    ':type' => 'normal',
                    ':method' => $checkPayRows['method'],
                    ':payment_date' => $checkPayRows['payment_date'],
                    ':amount' => $checkPayRows['amount'],
                    ':balance' => $initialBalance,
                    ':taken_by' => $checkPayRows['taken_by'],
                    ':agent_id' => $checkPayRows['agent_id'],
                  ]);
                  $payment_master_id = $db->lastInsertId();

                  $updatePay = $db->prepare('UPDATE payments SET payment_master_id=:payment_master_id WHERE id=:payment_id LIMIT 1');
                  $updatePay->execute([
                    ':payment_master_id' => $payment_master_id,
                    ':payment_id' => $checkPayRows['id'],
                  ]);
                  echo 'Payment master records added<br>';

                  $checkInstQuery = 'SELECT * FROM installments WHERE balance > 0 AND user=:member_id';
                  $checkInstSql = $db->prepare($checkInstQuery);
                  $checkInstSql->execute([':member_id' => $memberRows['id']]);
                  $checkInstCount = $checkInstSql->rowCount();

                  if ($checkInstCount > 0) {
                    if ($special_discount > 0) {
                      $updateInstaQuery = 'UPDATE installments SET first_payment=:first_payment, balance=:balance, monthly_payment=:monthly_payment WHERE user=:member_id';
                      $updateInstaSql = $db->prepare($updateInstaQuery);
                      $updateInstaSql->execute([
                        ':member_id' => $memberRows['id'],
                        ':first_payment' => $special_discount,
                        ':balance' => $initialBalance,
                        ':monthly_payment' => $monthly,
                      ]);

                      echo 'Installment Schema Updated With Exchange Value<hr>';
                    } else {
                      $updateInstaQuery = 'UPDATE installments SET first_payment=:first_payment, balance=:balance, monthly_payment=:monthly_payment WHERE user=:member_id';
                      $updateInstaSql = $db->prepare($updateInstaQuery);
                      $updateInstaSql->execute([
                        ':member_id' => $memberRows['id'],
                        ':first_payment' => $min_advance,
                        ':balance' => $initialBalance,
                        ':monthly_payment' => $monthly,
                      ]);

                      echo 'Installment Schema Updated With Advance<hr>';
                    }
                  }
                } else {
                  $updatePay = 'UPDATE payment_master SET amount=:amount, balance=:balance WHERE user=:user AND payment_date=:payment_date';
                  $updateSql = $db->prepare($updatePay);
                  $updateSql->execute([
                    ':user' => $memberRows['id'],
                    ':payment_date' => $checkPayRows['payment_date'],
                    ':amount' => $checkPayRows['amount'],
                    ':balance' => $initialBalance,
                  ]);
                  echo 'Records found & Updated Balance<hr>';

                  $checkInstQuery = 'SELECT * FROM installments WHERE balance > 0 AND user=:member_id';
                  $checkInstSql = $db->prepare($checkInstQuery);
                  $checkInstSql->execute([':member_id' => $memberRows['id']]);
                  $checkInstCount = $checkInstSql->rowCount();

                  if ($checkInstCount > 0) {
                    if ($special_discount > 0) {
                      $updateInstaQuery = 'UPDATE installments SET first_payment=:first_payment, balance=:balance, monthly_payment=:monthly_payment WHERE user=:member_id';
                      $updateInstaSql = $db->prepare($updateInstaQuery);
                      $updateInstaSql->execute([
                        ':member_id' => $memberRows['id'],
                        ':first_payment' => $special_discount,
                        ':balance' => $initialBalance,
                        ':monthly_payment' => $monthly,
                      ]);

                      echo 'Installment Schema Updated With Exchange Value<hr>';
                    } else {
                      $updateInstaQuery = 'UPDATE installments SET first_payment=:first_payment, balance=:balance, monthly_payment=:monthly_payment WHERE user=:member_id';
                      $updateInstaSql = $db->prepare($updateInstaQuery);
                      $updateInstaSql->execute([
                        ':member_id' => $memberRows['id'],
                        ':first_payment' => $min_advance,
                        ':balance' => $initialBalance,
                        ':monthly_payment' => $monthly,
                      ]);

                      echo 'Installment Schema Updated With Advance<hr>';
                    }
                  }
                }
              } else {
                echo "{principle : $principle} | {finalDeal : $finalDeal} | {balance : $balance} | {monthly : $monthly}<br/>";

                $payCheck = 'SELECT * FROM payment_master WHERE user=:member_id AND DATE(payment_date)=DATE(:payment_date) LIMIT 1;';
                $paySql = $db->prepare($payCheck);
                $paySql->execute([':member_id' => $memberRows['id'], ':payment_date' => $checkPayRows['payment_date']]);
                $payCount = $paySql->rowCount();
                echo "payCount : {$payCount}<br/>";

                if ($payCount == 0) {
                  echo 'No payment master records found<hr>';
                  $balance -= $checkPayRows['amount'];

                  $addPay = "INSERT into payment_master(installment_id, user, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount, balance)
                                VALUES(:installment_id, :user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :balance)";

                  $addPaySql = $db->prepare($addPay);
                  $addPaySql->execute([
                    ':user' => $memberRows['id'],
                    ':installment_id' => $checkPayRows['installment_id'],
                    ':referenceDate' => $checkPayRows['referenceDate'],
                    ':referenceNumber' => $checkPayRows['referenceNumber'],
                    ':type' => 'normal',
                    ':method' => $checkPayRows['method'],
                    ':payment_date' => $checkPayRows['payment_date'],
                    ':amount' => $checkPayRows['amount'],
                    ':balance' => $balance,
                    ':taken_by' => $checkPayRows['taken_by'],
                    ':agent_id' => $checkPayRows['agent_id'],
                  ]);
                  $payment_master_id = $db->lastInsertId();

                  $updatePay = $db->prepare('UPDATE payments SET payment_master_id=:payment_master_id WHERE id=:payment_id LIMIT 1');
                  $updatePay->execute([
                    ':payment_master_id' => $payment_master_id,
                    ':payment_id' => $checkPayRows['id'],
                  ]);

                  echo 'Payment master records added<br>';
                } else {
                  $balance -= $checkPayRows['amount'];

                  $updatePay = 'UPDATE payment_master SET amount=:amount, balance=:balance WHERE user=:user AND installment_id=:installment_id AND payment_date=:payment_date';
                  $updateSql = $db->prepare($updatePay);
                  $updateSql->execute([
                    ':user' => $memberRows['id'],
                    ':installment_id' => $checkPayRows['installment_id'],
                    ':payment_date' => $checkPayRows['payment_date'],
                    ':amount' => $checkPayRows['amount'],
                    ':balance' => $balance,
                  ]);

                  echo 'Records found & Updated Balance<hr>';
                }

                $checkInstQuery = 'SELECT * FROM installments WHERE balance > 0 AND user=:member_id AND id=:installment_id';
                $checkInstSql = $db->prepare($checkInstQuery);
                $checkInstSql->execute([':member_id' => $memberRows['id'], ':installment_id' => $checkPayRows['installment_id']]);
                $checkInstCount = $checkInstSql->rowCount();

                if ($checkInstCount > 0) {
                  $updateInstaQuery = 'UPDATE installments SET balance=:balance WHERE user=:member_id AND id=:installment_id';
                  $updateInstaSql = $db->prepare($updateInstaQuery);
                  $updateInstaSql->execute([
                    ':member_id' => $memberRows['id'],
                    ':installment_id' => $checkPayRows['installment_id'],
                    ':balance' => $balance,
                  ]);
                  echo 'Installment Schema Updated<hr>';
                }
              }
            }
          } else {
            echo 'No payment records found in installment sales';
          }
        } else {
          $checkPayQuery = "SELECT id, installment_id, payment_date, taken_by, user, type, method, payment_of, referenceDate, referenceNumber, agent_id, payment_master_id, remarks, sum(amount) as amount
                    FROM payments
                    WHERE user=:member_id AND type = 'cash'
                    GROUP BY payment_date
                    ORDER BY payment_date";

          $checkPaySql = $db->prepare($checkPayQuery);
          $checkPaySql->execute([':member_id' => $memberRows['id']]);
          $checkPayCount = $checkPaySql->rowCount();
          echo "checkPayCount : {$checkPayCount}<br><br><br>";

          if ($checkPayCount > 0) {
            $initialBalance = 0;

            $checkPayRows = $checkPaySql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($checkPayRows as $checkPayRows) {
              $final_price = $sale_price - $max_discount;

              if ($checkPayRows['method'] == 'exchange') {
                $initialBalance = $final_price - $special_discount;
              } else {
                $initialBalance -= $checkPayRows['amount'];
              }

              echo "payment : {$checkPayRows['id']} | {$checkPayRows['payment_date']} | {$checkPayRows['amount']}<br>";
              echo "sale_price : {$sale_price}<br>";
              echo "max_discount : {$max_discount}<br>";
              echo "special_discount : {$special_discount}<br>";
              echo "final_price : {$final_price}<br>";
              echo "initialBalance : {$initialBalance}<br>";
              echo "payment_date : {$checkPayRows['payment_date']} | taken_by : {$checkPayRows['taken_by']} | amount : {$checkPayRows['amount']} | balance : {$balance}<br/>";
              echo '<hr>';

              echo 'FIRST PAYMNENTS<br>';
              $payCheck = 'SELECT * FROM payment_master WHERE user=:member_id AND DATE(payment_date)=DATE(:payment_date) LIMIT 1;';
              $paySql = $db->prepare($payCheck);
              $paySql->execute([':member_id' => $memberRows['id'], ':payment_date' => $checkPayRows['payment_date']]);
              $payCount = $paySql->rowCount();
              echo "payCount : {$payCount}<br/>";

              if ($payCount == 0) {
                $addPay = "INSERT into payment_master(user, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount, balance)
                                VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :balance)";

                $addPaySql = $db->prepare($addPay);
                $addPaySql->execute([
                  ':user' => $memberRows['id'],
                  ':referenceDate' => $checkPayRows['referenceDate'],
                  ':referenceNumber' => $checkPayRows['referenceNumber'],
                  ':type' => 'normal',
                  ':method' => $checkPayRows['method'],
                  ':payment_date' => $checkPayRows['payment_date'],
                  ':amount' => $checkPayRows['amount'],
                  ':balance' => $initialBalance,
                  ':taken_by' => $checkPayRows['taken_by'],
                  ':agent_id' => $checkPayRows['agent_id'],
                ]);
                $payment_master_id = $db->lastInsertId();

                $updatePay = $db->prepare('UPDATE payments SET payment_master_id=:payment_master_id, balance=:balance WHERE id=:payment_id LIMIT 1');
                $updatePay->execute([
                  ':payment_master_id' => $payment_master_id,
                  ':balance' => $initialBalance,
                  ':payment_id' => $checkPayRows['id'],
                ]);

                echo 'Records not found & Added payment and payment master<hr>';
              } else {
                $updatePayMaster = 'UPDATE payment_master SET amount=:amount, balance=:balance WHERE user=:user AND id=:payment_master_id';
                $updatePaySql = $db->prepare($updatePayMaster);
                $updatePaySql->execute([
                  ':user' => $memberRows['id'],
                  ':payment_master_id' => $checkPayRows['payment_master_id'],
                  ':amount' => $checkPayRows['amount'],
                  ':balance' => $initialBalance,
                ]);

                $updatePay = $db->prepare('UPDATE payments SET payment_master_id=:payment_master_id, balance=:balance WHERE id=:payment_id LIMIT 1');
                $updatePay->execute([
                  ':payment_master_id' => $checkPayRows['payment_master_id'],
                  ':balance' => $initialBalance,
                  ':payment_id' => $checkPayRows['id'],
                ]);

                echo 'Records found & Updated Balance in payment and payment master<hr>';
              }
            }
          } else {
            echo 'No payment records found in full cash sales';
          }
        }

        echo '<hr>';
        echo "END CUSTOMER {$memberRows['id_no']}";
        echo '<hr>';
        echo '<br><br>';
      }
    } ?>
</div>
