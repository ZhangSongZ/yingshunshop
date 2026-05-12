<?php
/**
 * Created by PhpStorm.
 * User: pc-20171030
 * Date: 2018/12/19
 * Time: 下午 13:38
 */


function sessionid()
{
    if (function_exists('com_create_guid')) {
        return com_create_guid();
    } else {
        mt_srand((double)microtime() * 10000);//optional for php 4.2.0 and up.
        $charid = strtoupper(md5(uniqid(rand(), true)));
        $hyphen = chr(45);// "-"
        $uuid = substr($charid, 0, 6) . $hyphen
            . substr($charid, 6, 8) . $hyphen
            . substr($charid, 14, 8);
        return $uuid;
    }
}

$guid = sessionid();

function post($postUrl, $postDate)
{
    $postHeader = array(
        "content-type: multipart/form-data; charset=UTF-8",
    );
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $postUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postDate);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $postHeader);
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

function getMillisecond()
{
    list($t1, $t2) = explode(' ', microtime());
    return (float)sprintf('%.0f', (floatval($t1) + floatval($t2)) * 1000);
}

$serviceTime = getMillisecond();

function dispose_recv($str)
{
    $openReq = explode(',', substr($str, 1, strlen($str) - 2));
    $recv_arr = array();
    foreach ($openReq as $key => $val) {
        $val = explode(':', $val);
        $recv_arr[substr($val[0], 1, strlen($val[0]) - 2)] = substr($val[1], 1, strlen($val[1]) - 2);
    }
    return $recv_arr;
}

function json_encode_no_escape($array)
{
    if (version_compare(PHP_VERSION, '5.4.0', '<')) {
        $str = json_encode($array);
        $str = preg_replace_callback("#\\\u([0-9a-f]{4})#i", function ($matchs) {
            return iconv('UCS-2BE', 'UTF-8', pack('H4', $matchs[1]));
        }, $str);
//        return $str;
        return str_replace("\\/", "/", $str);
    } else {
        return json_encode($array, JSON_UNESCAPED_UNICODE);
    }
}


$arrayss = $_POST;
$goods = json_decode($arrayss['goodsInfo'],true);


$data = array(
    'sessionID' => $arrayss['sessionID'],
    'payExchangeInfoHead' =>
        array(
            'guid' =>$guid,
            'initalRequest' => urlencode($arrayss['initalRequest']),
            'initalResponse' => urlencode($arrayss['initalResponse']),
            'ebpCode' => $arrayss['ebpCode'],   //企业十位代码

            //支付企业海关代码
            'payCode' => $arrayss['payCode'],

            'payTransactionId' => $arrayss['payTransactionId'],
            'totalAmount' => (float)$arrayss['totalAmount'],
            'currency' => $arrayss['currency'],//'142',
            'verDept' => $arrayss['verDept'], //'1',
            'tradingTime' => $arrayss['tradingTime'],
        ),
    'payExchangeInfoLists' => array(
        array(
            'orderNo' => $arrayss['orderNo'],
            'goodsInfo' => $goods,
            //收款账号 待定
            'recpAccount' => $arrayss['recpAccount'],
            //信用代码
            'recpCode' => $arrayss['recpCode'],
            //企业名称
            'recpName' => urlencode($arrayss['recpName']),
        ),
    ),
    'serviceTime' => $serviceTime
);


$initData = "";

foreach ($data as $key => $value) {
    $initData .= json_encode($key) . ':"' . urldecode(json_encode_no_escape($value)) . '"||';
}

$con = new mysqli("localhost", "root", "9fd6fbc76ed86bec", "yingsun");

if($con -> connect_error)
{
    die("连接失败：". $con->connect_error);
}

$initData = substr($initData, 0, -2);
$initData = str_replace('""', '"', $initData);
$ordersNo =  $arrayss['orderNo'];
$time = date('Y-m-d H:i:s',time());
$web  = "INSERT INTO eb_signvalue (orderNo, initData,time) VALUES ( '$ordersNo', '$initData','$time');"; 


$product = mysqli_query($con, $web); //添加数据db
 

$webs  = "select * from eb_signvalue where orderNo='$ordersNo' order by id desc limit 1"; 

$prod = mysqli_query($con, $webs);
$rowss = mysqli_fetch_assoc($prod);


while (!$rowss['certNo']) {
   $prod = mysqli_query($con, $webs);
   $rowss = mysqli_fetch_assoc($prod);
    if ($rowss['certNo']) {
        break; // 退出循环
    }else{
       sleep(1); 
    }
}

    $data['certNo'] = $rowss['certNo'];
    $data['signValue'] = $rowss['signValue'];
    
//关闭连接数据库
mysqli_close($con);

$data = urldecode(str_replace("\\/", "/", json_encode($data)));

$payExInfo = array('payExInfoStr' => $data);

$url = 'https://customs.chinaport.gov.cn/ceb2grab/grab/realTimeDataUpload';
$ret = "";
while ($ret == "") {
     $ret = post($url, $payExInfo);
    $path = 'ysi_' . date("Ymd", time());
    if (!is_dir('./custom_api_log/' . $path)) {
        mkdir('./custom_api_log/' . $path, 0777, true);
    }
   
    file_put_contents("custom_api_log/" . $path . "/" . $ordersNo . ".txt", "---" . $initData . "---" . PHP_EOL, FILE_APPEND);
    file_put_contents("custom_api_log/" . $path . "/" . $ordersNo . ".txt", "---" . $ret . "---" . PHP_EOL, FILE_APPEND);
}
 echo $ret;
