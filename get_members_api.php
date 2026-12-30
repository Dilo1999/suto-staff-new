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

if (!empty($_POST["id_no"])) {
    $memQuery = "SELECT mem.*, pro.engine_no, pro.registration_number
    FROM members as mem
    JOIN member_products as mempro on mem.id=mempro.member_id
    JOIN products as pro on mempro.product_id=pro.id
    WHERE (id_no LIKE :id_no)
    ORDER by mem.id_no LIMIT 0,50";

    $memSql = $db->prepare($memQuery);
    $memSql->execute(array(':id_no' => "%{$_POST['id_no']}%"));
    $memCount = $memSql->rowCount();
    $memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
?>
    <ul id="country-list">
        <?php

        foreach ($memRows as $memRows) {
        ?>
            <li onClick="selectMember('<?php echo $memRows["id"]; ?>', '<?php echo $memRows["id_no"]; ?>');">
                <?php
                if ($memRows['registration_number'] != NULL) {
                    echo "{$memRows['fullname']} [{$memRows['id_no']}] | {$memRows['engine_no']} [{$memRows['registration_number']}]";
                } else {
                    echo "{$memRows['fullname']} [{$memRows['id_no']}] | {$memRows['engine_no']}";
                }
                ?>
            </li>
        <?php
        } // end for
        ?>
    </ul>
<?php

}
?>