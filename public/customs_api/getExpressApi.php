<?php

   header('Content-Type: text/html; charset=UTF-8');

    $input = file_get_contents("php://input");
    $array = json_decode($input, true);
    $con = new mysqli("127.0.0.1", "root", "c07b09e8f009f8d0", "yingsun");
    if($con -> connect_error)
    {
        die("连接失败：". $con->connect_error);
    }
      
        $orderid = $array['ordersn'];   //订单号
        $delivery_name = $array['delivery_name'];  //快递公司名称
        $delivery_code = $array['delivery_code'];   //快递公司编码 如zhongtong
        $delivery_type = 'express';         
        $delivery_id = $array['delivery_id'];    //快递单号
        $change_time = $array['sendtime'];    //发货时间
        $order  = "UPDATE eb_store_order SET status=1, delivery_name='$delivery_name', delivery_code='$delivery_code', 
              delivery_type ='$delivery_type', delivery_id = '$delivery_id'  WHERE  order_id = '$orderid'";
        $orders = "select id from eb_store_order where order_id = '$orderid'";
        $product_results = mysqli_query($con, $orders);
        while ($rows = mysqli_fetch_assoc($product_results)) {
            $oid = $rows['id'];
            $inst = "INSERT INTO  eb_store_order_status(oid, change_type, change_message,change_time) VALUES ('$oid', 'delivery_goods', '已发货 快递公司：$delivery_name 快递单号：$delivery_id','$change_time')";
          $product_sqls = mysqli_query($con, $inst);
        }
               
    
        $product_result = mysqli_query($con, $order);
       
        $orders  = "SELECT * FROM eb_store_order where order_id='$orderid'";
        $product_results = mysqli_query($con, $orders);
        $row = mysqli_fetch_assoc($product_results);
        $uid = $row['uid'];
        $user  = "SELECT * FROM eb_wechat_user where uid='$uid'";
        $product_resultss = mysqli_query($con, $user);
        $rows = mysqli_fetch_assoc($product_resultss);
        
        $oid = $row['id'];
        $product_name = "SELECT o.oid AS order_id,p.store_name AS product_name FROM eb_store_order_cart_info o JOIN eb_store_product p ON o.product_id = p.id where o.oid='$oid'";
        $product_names = mysqli_query($con, $product_name);
        $row_product = mysqli_fetch_assoc($product_results);
        
        
        
     //   var_dump($rows['openid']);die;
       
        // 获取access_token
      $url = "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid=wx58babcc4f6be7e6e&secret=fd0cbebb5c7912dce97b8426a7d151b6";
        $response = json_decode(file_get_contents($url), true);
        $access_token = $response['access_token'];
        
   
    
        // 示例数据
        $data = [
            'order_key' => ['transaction_id' => $row['trade_no'],"mchid"=>"1615453175","out_trade_no"=>$orderid],
            'logistics_type' => 1,
            'delivery_mode' =>1,
            'shipping_list' => [['tracking_no' => $delivery_id, 'express_company' => 'SF','item_desc'=>$row_product['store_name']]],
            'upload_time' => date('Y-m-d\TH:i:sP'),
            'payer'=>['openid'=>$rows['openid']]
        ];
        
        
        
        
        $postData = json_encode($data);
      //  var_dump($postData);die;
       $result = sendDeliverys($postData, $access_token);
            $path = 'spipping_' . date("Ymd", time());
            if (!is_dir('./custom_api_log/' . $path)) {
                mkdir('./custom_api_log/' . $path, 0777, true);
          }
          file_put_contents("custom_api_log/" . $path . "/" . $orderid . ".txt", "---" . json_encode($result) . "---" . PHP_EOL, FILE_APPEND);
      //response('0',$result);
        
          // 发送发货信息
     function sendDeliverys($postData, $access_token)
    {
            $postUrl = "https://api.weixin.qq.com/wxa/sec/order/upload_shipping_info?access_token=" . $access_token;
            $postHeader = array(
                "content-type: application/json; charset=UTF-8",
            );
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $postUrl);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $postHeader);
            $result = curl_exec($ch);
            curl_close($ch);
            return $result;
        }
       
       
       
     
     

      if($product_result){
                   response('00','回写成功');
               }else{
                   response('01','回写失败');
         }
         
    

     mysqli_close($con);
      

    function response($code,$str) {
        $array = array('code'=>$code,'str'=>$str);
        $json =  json_encode($array, JSON_UNESCAPED_UNICODE);
        echo $json;
        exit();
    }


