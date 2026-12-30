<?php
session_start();
ob_start();
error_reporting(E_ALL);
define('direct', 'true');
if (!isset($_SESSION['staff_id'])) {
    header("location: login.php");
    exit();
}
include 'config.php';

if (!empty($_POST["term"])) {
    $term = $_POST['term'];

    $memQuery = "SELECT pro.*, mem.fullname, mem.id_no, mem.id as member_id
    FROM products as pro
    JOIN member_products as mempro on pro.id = mempro.product_id
    JOIN members as mem on mempro.member_id = mem.id
    WHERE ISNULL(pro.registration_number) AND
    CONCAT('CUS-', LPAD(mem.id, 6, 0)) LIKE '%" . $term . "%' OR
    mem.id_no LIKE '%" . $term . "%' OR    
    pro.engine_no LIKE '%" . $term . "%'    
    ORDER by mem.id LIMIT 0,10";

    $memSql = $db->prepare($memQuery);
    $memSql->execute(array());
    $memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
  ?>
    <ul id="country-list">
        <?php

        foreach ($memRows as $memRows) {
        ?>
            <li onClick="selectMember('<?php echo $memRows["id"]; ?>', '<?php echo $memRows["engine_no"]; ?>');">
                <?php            
                    echo "{$memRows['fullname']} [{$memRows['id_no']}] | {$memRows['engine_no']}";                
                ?>
            </li>
        <?php
        } // end for
        ?>
    </ul>
<?php
}
?>