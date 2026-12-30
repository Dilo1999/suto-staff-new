<?php
session_start();
ob_start();
error_reporting(E_ALL);

if (isset($_GET['id'])) {
    $id = strip_tags($_GET['id']);
    $type = strip_tags($_GET['type']);

    define('direct', 'true');

    if (!isset($_SESSION['staff_id'])) {
        header("location: login.php");
        exit();
    }
    include 'config.php';

    if ($type == "getModelById") {
        $model_array = array();

        $modelQuery = "SELECT modl.model_id, modl.model_name, modl.built_year, modl.color, modlp.sale_price, modlp.min_advance, modlp.max_discount
        FROM models as modl
        LEFt JOIN model_prices as modlp on modl.model_id = modlp.model_id AND modlp.status = 1
        WHERE modl.model_id=:model_id 
        LIMIT 1";

        $modelSql = $db->prepare($modelQuery);
        $modelSql->execute(array(':model_id' => $id));
        $modelRows = $modelSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($modelRows as $modelRows) {
            array_push($model_array, $modelRows);
        }
        echo json_encode($model_array);
    }

    if ($type == "getProductById") {
        $product_array = array();

        $productQuery = "SELECT * FROM products WHERE id=:product_id LIMIT 1";
        $productSql = $db->prepare($productQuery);
        $productSql->execute(array(':product_id' => $id));
        $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($productRows as $productRows) {
            array_push($product_array, $productRows);
        }
        echo json_encode($product_array);
    }

    if ($type == "getMemberById") {
        $member_array = array();

        $memberQuery = "SELECT mem.*, mempro.product_id FROM members as mem JOIN member_products as mempro on mem.id = mempro.member_id WHERE mem.id=:member_id LIMIT 1";
        $memberSql = $db->prepare($memberQuery);
        $memberSql->execute(array(':member_id' => $id));
        $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($memberRows as $memberRows) {
            array_push($member_array, $memberRows);
        }
        echo json_encode($member_array);
    }

    if ($type == "getPromotionById") {
        $promotion_array = array();

        $promotionQuery = "SELECT * FROM promotions WHERE promotion_id=:promotion_id LIMIT 1";
        $promotionSql = $db->prepare($promotionQuery);
        $promotionSql->execute(array(':promotion_id' => $id));
        $promotionRows = $promotionSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($promotionRows as $promotionRows) {
            array_push($promotion_array, $promotionRows);
        }
        echo json_encode($promotion_array);
    }


    if ($type == "getFinancerById") {
        $financer_array = array();

        $financerQuery = "SELECT * FROM financer WHERE financer_id=:financer_id LIMIT 1";
        $financerSql = $db->prepare($financerQuery);
        $financerSql->execute(array(':financer_id' => $id));
        $financerRows = $financerSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($financerRows as $financerRows) {
            array_push($financer_array, $financerRows);
        }
        echo json_encode($financer_array);
    }
}
