  <?php
/**
 * Created by PhpStorm.
 * User: Mrsong
 * Date: 2025/6/4
 * Time: 下午 13:38
 */
error_reporting(0);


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

$recv_arr = dispose_recv($_POST['openReq']);

//后改

$ordersNo = $recv_arr['orderNo'];
$con = new mysqli("127.0.0.1", "root", "c07b09e8f009f8d0", "crmeb");

if($con -> connect_error)
{
    die("连接失败：". $con->connect_error);
}

$order  = "select id,trade_no,total_price,pay_time from eb_store_order where order_id='$ordersNo'";


$product_result = mysqli_query($con, $order);

$goods_info = array();
$inner_data = array();
while ($row = mysqli_fetch_assoc($product_result)) {
    $id = $row['id'];
    $money = $row['total_price'];
    $pay_time = $row['pay_time'];
    $trade_no = $row['trade_no'];
    $cartinfo = "select product_id from eb_store_order_cart_info where oid='$id'";
    $orderinfo = mysqli_query($con, $cartinfo);
  while ($rows = mysqli_fetch_assoc($orderinfo)) {
       $total_price = $row['total_price'];
       $prod_id = $rows['product_id'];
       $product_sql = "SELECT store_name FROM eb_store_product where id='$prod_id'";
       $product_sqls = mysqli_query($con, $product_sql);
         while ($rowss = mysqli_fetch_assoc($product_sqls)) {
             //版本5.3 json_encode 没有不转义
            $inner_data['gname'] = urlencode($rowss['store_name']);
            $inner_data['itemLink'] = urlencode('https://silu.lncbe.com/pages/goods_details/index?id=' . $prod_id);
            array_push($goods_info, $inner_data);
         }
    }
}



$data = array(
    'sessionID' => $recv_arr['sessionID'],
    'payExchangeInfoHead' =>
        array(
            'guid' => $recv_arr['sessionID'],
            'initalRequest' => 'appId=wx58babcc4f6be7e6e&timeStamp=1656489405&nonceStr=mGlMfmizf7llJU2PA56lyqCPaumAwlj2&package=prepay_id=wx2915564628420180c92086e574c38a0000&signType=MD5&paySign=F58C9C4BC3C7648C086F38648C19701A',
            'initalResponse' => 'ok',
            'ebpCode' => '210166006F',//企业海关十位

            //支付企业海关代码
            'payCode' => '4403169D3W',

            'payTransactionId' => '41515121545456461',//$trade_no,//$jarr['pay_transaction_id'],
            'totalAmount' => (float)$money,
            'currency' => '142',
            'verDept' => '1',
            'tradingTime' => $pay_time,
        ),
    'payExchangeInfoLists' => array(
        array(
            'orderNo' => $recv_arr['orderNo'],
            'goodsInfo' => $goods_info,
            //收款账号 待定
            'recpAccount' => '288277210920',
            //信用代码
            'recpCode' => '91210103MA0YE26K1R',
            //企业名称
            'recpName' => urlencode('财付通支付科技有限公司'),
        ),
    ),
    'serviceTime' => $serviceTime
);



foreach ($data as $key => $value) {
    $initData .= json_encode($key) . ':"' . urldecode(json_encode_no_escape($value)) . '"||';
}


$initData = substr($initData, 0, -2);
$initData = str_replace('""', '"', $initData);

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



$data = urldecode(str_replace("\\/", "/", json_encode($data)));

$payExInfo = array('payExInfoStr' => $data);

$url = 'https://customs.chinaport.gov.cn/ceb2grab/grab/realTimeDataUpload';
$ret = "";
while ($ret == "") {
     $ret = post($url, $payExInfo);
    $path = 'silu_' . date("Ymd", time());
    if (!is_dir('./custom_api_log/' . $path)) {
        mkdir('./custom_api_log/' . $path, 0777, true);
    }
  //  file_put_contents("custom_api_log/" . $path . "/" . $recv_arr['orderNo'] . ".txt", "---" . $initData . "---" . PHP_EOL, FILE_APPEND);
    file_put_contents("custom_api_log/" . $path . "/" . $recv_arr['orderNo'] . ".txt", "---" . $ret . "---" . PHP_EOL, FILE_APPEND);
}
echo $ret;



