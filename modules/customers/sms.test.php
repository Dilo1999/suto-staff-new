<?php 
$mobile = "9609998518";
$message = "Dear Haab, Your Installment is Due, Please pay today to avoid fine";

    $url = 'http://sms.smsmv.com:8080/bulksms/bulksms?username=msmv-mahloof&password=haab2014&type=0&dlr=1&destination='.$mobile.'&source=Litus&message='.urlencode($message).'';


$agent = 'Mozilla/4.0 (compatible; MSIE 6.0; Windows NT 5.1; SV1)';
  
  

// 1. initialize
$ch = curl_init();
 curl_setopt($ch, CURLOPT_USERAGENT, $agent);
 curl_setopt($ch, CURLOPT_REFERER, 'http://localhost');
// 2. set the options, including the url
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HEADER, 0);
 
// 3. execute and fetch the resulting HTML output
$output = curl_exec($ch);
 
// 4. free up the curl handle
curl_close($ch);

var_dump($output);