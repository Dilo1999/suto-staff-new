<?php
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no cache');
session_start();
ob_start();
define('direct', 'true');

if (!isset($_SESSION['staff_id'])) {
    header("location: login.php");
    exit();
}
include 'config.php';

if (!empty($_POST["id_no"])) {
    $id_no = $_POST['id_no'];
    
    $memQuery = "SELECT mem.id, mem.id_no, mem.fullname, mem.sale_type, pro.id as product_id, pro.engine_no, pro.registration_number
    FROM members as mem
    JOIN member_products as mempro on mem.id=mempro.member_id
    JOIN products as pro on mempro.product_id=pro.id
    WHERE 
    CONCAT('CUS-', LPAD(mem.id, 6, 0)) LIKE '%" . $id_no . "%' OR
    mem.id_no LIKE '%" . $id_no . "%' OR    
    pro.engine_no LIKE '%" . $id_no . "%' OR
    pro.registration_number LIKE '%" . $id_no . "%'
    ORDER by mem.id LIMIT 0,10";

    $memSql = $db->prepare($memQuery);
    $memSql->execute(array());
    $memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
?>
    <ul id="country-list">
        <?php
        foreach ($memRows as $memRows) {
        ?>
            <li onClick="selectMember('<?php echo $memRows["id"]; ?>', '<?php echo $memRows["id_no"]; ?>', '<?php echo $memRows["product_id"]; ?>');">
                <?php
                if ($memRows['registration_number'] != NULL) {
                    echo "CUS-" . sprintf("%06d", $memRows['id']) . " | {$memRows['fullname']} [{$memRows['id_no']}] | {$memRows['engine_no']} [{$memRows['registration_number']}]";
                } else {
                    echo "CUS-" . sprintf("%06d", $memRows['id']) . " | {$memRows['fullname']} [{$memRows['id_no']}] | {$memRows['engine_no']}";
                }
                ?>
            </li>
        <?php
        }
        ?>
    </ul>
<?php

}
?>