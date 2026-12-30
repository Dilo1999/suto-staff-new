<?php

if (!defined('direct')) {
    die('Sorry');
}


function calculateInstallment(int $member_id, string $payment_date): array {
    include 'config.php';
    $after_discount = 0;
    $paidTotal = 0;     
    $subTotal = 0;
    $installmentCharge = 0;
    $finalPrice = 0;
    $monthlyPaymentFinal = 0;
    $totalInstallmentCharge=0;
    $financial_charge = true;
    $installment_duration = 0;          


    $memberQuery = "SELECT loc.name as locationName, 
    mem.booked_date, mem.id_no, mem.fullname, mem.contact_no, mem.address, mem.type, mem.sale_type, mem.conditions, mem.zone, mem.sale_price, mem.max_discount, mem.max_discount, mem.installment_duration, mem.financial_charge,
	pro.id as product_id, pro.name as model, pro.engine_no, pro.frame_no, pro.color, pro.registration_number,
    modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id        
    FROM members as mem        
    LEFT JOIN member_products as mempro on mem.id=mempro.member_id
    LEFT JOIN products as pro on mempro.product_id=pro.id
    LEFT JOIN locations as loc on mem.agent_id = loc.id
    LEFT JOIN models as modl on mem.model_id = modl.model_id 
    WHERE mem.id=:member_id 
	LIMIT 1";

    $memberSql = $db->prepare($memberQuery);    
    $memberSql->execute(array(':member_id' => $member_id));    
    $memberCount = $memberSql->rowCount();      
   
    
    if ($memberCount == 0) {        
        echo "<div class='alert-box alert'>Record Not Found</div>";    
    } else {
        
        $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);        
        foreach ($memberRows as $memberRows) {
            
            $paySumQuery = "SELECT * FROM payments
            WHERE (type='first' OR type='bookingfee' OR type='additionaladvance') AND user=:member_id AND payment_date <= :payment_date
            ORDER BY payment_date";            
            
            $paySumSql = $db->prepare($paySumQuery);            
            $paySumSql->execute(array(':member_id' => $member_id, ':payment_date' => $payment_date));    
            $paySumCount = $paySumSql->rowCount();            
            
            if ($paySumCount == 1) {
                $paySumRows = $paySumSql->fetchAll(PDO::FETCH_ASSOC);                    
                foreach ($paySumRows as $paySumRows) {
                   
                    $paidTotal = (float)$paySumRows['amount'];
                }   
            }            
            else{
                $paySumRows = $paySumSql->fetchAll(PDO::FETCH_ASSOC);                    
                foreach ($paySumRows as $paySumRows) {
                   
                    $paidTotal += (float)$paySumRows['amount'];
                }   
            }      
            
            $after_discount = (float)$memberRows['sale_price'] - (float)$memberRows['max_discount'];            
            $subTotal = $after_discount - $paidTotal;           
                   
            $financial_charge = $memberRows['financial_charge'] == 'yes' ? true : false;
            $installment_duration = (int)$memberRows['installment_duration'];

            if ($financial_charge) {
                $financial_rate = 0.025; // 2.5%
                $installmentCharge = $subTotal * $financial_rate;
            } else {
                $financial_rate = 0;
            }                 
            
            $totalInstallmentCharge = $installmentCharge * $installment_duration;                
            
            $finalPrice = $totalInstallmentCharge + $subTotal;              
                          
            $monthlyPaymentFinal = $finalPrice / $installment_duration;    
        }
    }

     return [
                'after_discount'   => $after_discount,
                'paidTotal'          => $paidTotal,
                'subTotal' => $subTotal,
                'installmentCharge' => $installmentCharge,
                'finalPrice'    => $finalPrice,     
                'monthlyPaymentFinal'    => $monthlyPaymentFinal
            ];
}
