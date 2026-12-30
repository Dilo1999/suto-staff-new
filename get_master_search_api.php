<?php

session_start();
ob_start();
error_reporting(E_ALL);

define('direct', 'true');
if (!isset($_SESSION['staff_id'])) {
  header('location: login.php');
  exit();
}
include 'config.php';

if (!empty($_POST['id'])) {
  $id = $_POST['id'];

  try {
    $proQuery =
      "SELECT pro.*, loc.name as locationName
        FROM products as pro
        JOIN locations as loc on pro.agent_id = loc.id
        WHERE pro.engine_no LIKE '%" .
      $id .
      "%' OR
        pro.frame_no LIKE '%" .
      $id .
      "%' OR
        pro.registration_number LIKE '%" .
      $id .
      "%'
        LIMIT 50";

    $proSql = $db->prepare($proQuery);
    $proSql->execute();
    $proCount = $proSql->rowCount();

    if ($proCount > 0) {
      $proRows = $proSql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($proRows as $proRows) {
        if ($proRows['status'] == 'available') {
          echo "<div class='list'>";
          echo "<span style='font-size: large; color:green; font-weight:bold;'>{$proRows['name']} | {$proRows['engine_no']}";
          if (!empty($proRows['registration_number'])) {
            echo " (Reg # :{$proRows['registration_number']})";
          }
          echo '<br></span>';

          echo "<div style='float:left; font-size: small;'>
                        Color : {$proRows['color']} <br>
                        Remarks : {$proRows['remarks']}<br>
                        Location : {$proRows['locationName']}<br>
                        </div>";

          echo "<div style='float:right; font-size: small; text-align: end;'>
                        Status : <b>{$proRows['status']}</b><br>
                        Condition : <b>{$proRows['conditions']}</b><br>
                        Built Year : <b>{$proRows['built_year']}</b><br>
                        </div>";

          echo '</div>';
        }

        $memQuery =
          "SELECT mem.id, mem.fullname, mem.id_no, mem.address, mem.status, mem.type, mem.sale_type, mem.booked_date, mem.booking_expire_date, pro.name, pro.engine_no, pro.frame_no, pro.registration_number,
                        modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, CONCAT('CUS-', LPAD(mem.id, 6, 0)) as customerCode
                        FROM members as mem
                        LEFT JOIN member_products as mempro on mem.id=mempro.member_id
                        LEFT JOIN products as pro on mempro.product_id=pro.id
                        LEFT JOIN models as modl on mem.model_id = modl.model_id
                        WHERE mempro.product_id LIKE '%" .
          $proRows['id'] .
          "%' OR
                        CONCAT('CUS-', LPAD(mem.id, 6, 0)) LIKE '%" .
          $id .
          "%' OR
                        mem.fullname LIKE '%" .
          $id .
          "%' OR
                        mem.contact_no LIKE '%" .
          $id .
          "%' OR
                        mem.id_no LIKE '%" .
          $id .
          "%'
                        ORDER BY mem.id DESC
                        LIMIT 50";

        $memSql = $db->prepare($memQuery);
        $memSql->execute();
        $memCount = $memSql->rowCount();
        if ($memCount > 0) {
          $memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
          foreach ($memRows as $memRows) {
            if (empty($memRows['member_product_id'])) {
              echo "<div class='list'>";
              echo "<a style='font-size: large;' href='" . $siteurl . 'customer/' . $memRows['id'] . "'>{$memRows['customerCode']} | {$memRows['fullname']} <b>({$memRows['id_no']})</b>";

              if (!empty($memRows['registration_number'])) {
                echo " <b>({$memRows['registration_number']})</b> | ";
              }

              echo "<br>
                                <div style='float:left; font-size: small;'>
                                Product : {$memRows['model_name']} | {$memRows['model_name']} | * NO PRODUCT ASSIGNED YET *<br>
                                Booked Date : " .
                date('Y-m-d H:i:s', strtotime($memRows['booked_date'])) .
                ' | Expire Date : ' .
                date('Y-m-d', strtotime($memRows['booking_expire_date'])) .
                "<br>
                                Address : {$memRows['address']}
                                </div>

                                <div style='float:right; font-size: small; text-align: end;'>
                                Status : <b>{$memRows['status']}</b><br>
                                Type : {$memRows['type']}<br>
                                Sub-Type : {$memRows['sale_type']}
                                </div>
                                </a>";
              echo '</div>';
            } else {
              echo "<div class='list'>";
              echo "<a style='font-size: large;' href='" . $siteurl . 'customer/' . $memRows['id'] . "'>{$memRows['customerCode']} | {$memRows['fullname']} <b>({$memRows['id_no']})</b>";

              if (!empty($memRows['registration_number'])) {
                echo " <b>({$memRows['registration_number']})</b> | ";
              }

              echo "<br>
                                <div style='float:left; font-size: small;'>
                                Product : {$memRows['name']} | <b>{$memRows['engine_no']}</b> | <b>{$memRows['frame_no']}</b><br>
                                Booked Date : " .
                date('Y-m-d H:i:s', strtotime($memRows['booked_date'])) .
                ' | Expire Date : ' .
                date('Y-m-d', strtotime($memRows['booking_expire_date'])) .
                "<br>
                                Address : {$memRows['address']}
                                </div>

                                <div style='float:right; font-size: small; text-align: end;'>
                                Status : <b>{$memRows['status']}</b><br>
                                Type : {$memRows['type']}<br>
                                Sub-Type : {$memRows['sale_type']}
                                </div>
                                </a>";
              echo '</div>';
            }
          }
        }
      }
    } else {
      $memQuery =
        "SELECT mem.id, mem.fullname, mem.id_no, mem.address, mem.status, mem.type, mem.sale_type, mem.booked_date, mem.booking_expire_date, pro.name, pro.engine_no, pro.frame_no, pro.registration_number,
                modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, CONCAT('CUS-', LPAD(mem.id, 6, 0)) as customerCode
                FROM members as mem
                LEFT JOIN member_products as mempro on mem.id=mempro.member_id
                LEFT JOIN products as pro on mempro.product_id=pro.id
                LEFT JOIN models as modl on mem.model_id = modl.model_id
                WHERE CONCAT('CUS-', LPAD(mem.id, 6, 0)) LIKE '%" .
        $id .
        "%' OR
                mem.fullname LIKE '%" .
        $id .
        "%' OR
                mem.contact_no LIKE '%" .
        $id .
        "%' OR
                mem.id_no LIKE '%" .
        $id .
        "%'
                ORDER BY mem.id DESC
                LIMIT 50";

      $memSql = $db->prepare($memQuery);
      $memSql->execute();
      $memCount = $memSql->rowCount();
      if ($memCount > 0) {
        $memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($memRows as $memRows) {
          if (empty($memRows['member_product_id'])) {
            echo "<div class='list'>";
            echo "<a style='font-size: large;' href='" . $siteurl . 'customer/' . $memRows['id'] . "'>{$memRows['customerCode']} | {$memRows['fullname']} <b>({$memRows['id_no']})</b>";

            if (!empty($memRows['registration_number'])) {
              echo " <b>({$memRows['registration_number']})</b> | ";
            }

            echo "<br>
                            <div style='float:left; font-size: small;'>
                            Product : {$memRows['model_name']} | {$memRows['model_name']} | * NO PRODUCT ASSIGNED YET *<br>
                            Booked Date : " .
              date('Y-m-d H:i:s', strtotime($memRows['booked_date'])) .
              ' | Expire Date : ' .
              date('Y-m-d', strtotime($memRows['booking_expire_date'])) .
              "<br>
                            Address : {$memRows['address']}
                            </div>

                            <div style='float:right; font-size: small; text-align: end;'>
                            Status : <b>{$memRows['status']}</b><br>
                            Type : {$memRows['type']}<br>
                            Sub-Type : {$memRows['sale_type']}
                            </div>
                            </a>";
            echo '</div>';
          } else {
            echo "<div class='list'>";
            echo "<a style='font-size: large;' href='" . $siteurl . 'customer/' . $memRows['id'] . "'>{$memRows['customerCode']} | {$memRows['fullname']} <b>({$memRows['id_no']})</b>";

            if (!empty($memRows['registration_number'])) {
              echo " <b>({$memRows['registration_number']})</b> | ";
            }

            echo "<br>
                            <div style='float:left; font-size: small;'>
                            Product : {$memRows['name']} | <b>{$memRows['engine_no']}</b> | <b>{$memRows['frame_no']}</b><br>
                            Booked Date : " .
              date('Y-m-d H:i:s', strtotime($memRows['booked_date'])) .
              ' | Expire Date : ' .
              date('Y-m-d', strtotime($memRows['booking_expire_date'])) .
              "<br>
                            Address : {$memRows['address']}
                            </div>

                            <div style='float:right; font-size: small; text-align: end;'>
                            Status : <b>{$memRows['status']}</b><br>
                            Type : {$memRows['type']}<br>
                            Sub-Type : {$memRows['sale_type']}
                            </div>
                            </a>";
            echo '</div>';
          }
        }
      } else {
        echo "<div class='list'>";
        echo "{$id} : No records found in system...!";
        echo '</div>';
      }
    }
  } catch (PDOException $e) {
    echo "<div class='alert-box'>" . $e . '</div>';
  }
}
