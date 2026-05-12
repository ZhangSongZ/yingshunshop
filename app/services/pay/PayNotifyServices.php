<?php
// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2023 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------

namespace app\services\pay;

use app\services\order\OtherOrderServices;
use app\services\order\StoreOrderSuccessServices;
use app\services\user\UserRechargeServices;
use think\facade\Db;
/**
 * 支付成功回调 所有的异步通知回调都会走下面的三个方法,不在取分微信/支付宝支付回调
 * Class PayNotifyServices
 * @package app\services\pay
 */
class PayNotifyServices
{

    /**
     * 订单支付成功之后
     * @param string|null $order_id 订单id
     * @param string|null $trade_no
     * @param string $payType
     * @return bool
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    public function wechatProduct(string $order_id = null, string $trade_no = null, string $payType = PayServices::WEIXIN_PAY)
    {
        try {
            /** @var StoreOrderSuccessServices $services */
            $services = app()->make(StoreOrderSuccessServices::class);
            $orderInfo = $services->getOne(['order_id' => $order_id]);
            if (!$orderInfo) return true;
            if ($orderInfo->paid) return true;
            
            //报关开始 2023/7/27
        $order = Db::name('store_order')->where('order_id',$order_id)->find();
        $user_address = $order['user_address'];
        $city = explode(" ", $user_address);
       // $user = Db::name('user_address')->where('uid',$order['uid'])->find();
        $goodss = Db::name('store_order_cart_info')->where('oid',$order['id'])->select();
        $memb = json_decode($order['custom_form'],true);
        foreach ($goodss as $key => $val) {
          $product = Db::name('store_product')->where('id',$val['product_id'])->find();
          $products = Db::name('store_product_attr_value')->where('product_id',$val['product_id'])->order('id', 'desc')->find();
          $item['sku'] = $products['bar_code'];
          $item['price'] = $product['price'];
          $item['qty'] = $val['cart_num'];
          $itemList[] = $item;
          }
           
          $dataa['userId'] = '360';
          $orders['orderId'] = $order['order_id'];
          $orders['acturalPaid'] = $order['pay_price'];
          $orders['payTransactionId'] =$trade_no;
          $orders['buyerName'] = $memb[0]['value'];
          $orders['buyerIdNumber'] = $memb[1]['value'];
          $orders['buyerPhone'] = $order['user_phone'];
          $orders['receiveName'] = $order['real_name'];
          $orders['buyerAddr'] = $user_address;
          $orders['province'] = $city[0];
          $orders['city'] = $city[1];
          $orders['district'] = $city[2];
          $orders['freight'] = $order['freight_price'];
          $orders['paymenTime'] = date('YmdHis',time());
          $orders['itemList'] = $itemList;
          $dataa['orderList'][] = $orders;
          $dataa = json_encode($dataa);
         $path = 'api' . date("Ymd", time());
        if (!is_dir('notify_log/' . $path)) {
            mkdir('notify_log/' . $path, 0777, true);
        }
        // file_put_contents("notify_log/" . $path . "/" . $path . ".txt", "--" . $dataa . "--" . PHP_EOL, FILE_APPEND);
        
          $postUrl = 'http://www.lncbe.com/index.php/api-createOrder.html';
          $result = $this->posts($postUrl, $dataa);
          file_put_contents("notify_log/" . $path . "/" . $path . ".txt", "--" . $result . "--" . PHP_EOL, FILE_APPEND);
          // 报关结束
            
            
            return $services->paySuccess($orderInfo->toArray(), $payType, ['trade_no' => $trade_no]);
        } catch (\Exception $e) {
            return false;
        }
    }


function posts($postUrl,$postDate){
    $header = array(
        "content-type: application/x-www-form-urlencoded; charset=UTF-8",
    );
    if (is_array($postDate)) {
        $postDate = http_build_query($postDate);
    }
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $postUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postDate);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}
    /**
     * 充值成功后
     * @param string|null $order_id 订单id
     * @return bool
     */
    public function wechatUserRecharge(string $order_id = null, string $trade_no = null, string $payType = PayServices::WEIXIN_PAY)
    {
        try {
            /** @var UserRechargeServices $userRecharge */
            $userRecharge = app()->make(UserRechargeServices::class);
            if ($userRecharge->be(['order_id' => $order_id, 'paid' => 1])) return true;
            return $userRecharge->rechargeSuccess($order_id, ['trade_no' => $trade_no, 'pay_type' => $payType]);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 购买会员
     * @param string|null $order_id
     * @return bool
     */
    public function wechatMember(string $order_id = null, string $trade_no = null, string $payType = PayServices::WEIXIN_PAY)
    {
        try {
            /** @var OtherOrderServices $services */
            $services = app()->make(OtherOrderServices::class);
            $orderInfo = $services->getOne(['order_id' => $order_id]);
            if (!$orderInfo) return true;
            if ($orderInfo->paid) return true;
            return $services->paySuccess($orderInfo->toArray(), $payType, ['trade_no' => $trade_no]);
        } catch (\Exception $e) {
            return false;
        }
    }

}
