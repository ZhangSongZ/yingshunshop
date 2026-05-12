<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

mb_internal_encoding('UTF-8');


     $input = file_get_contents("php://input");
  
     
     $path = 'ceshi_' . date("Ymd", time());
    if (!is_dir('./custom_api_log/' . $path)) {
        mkdir('./custom_api_log/' . $path, 0777, true);
    }
   
    file_put_contents("custom_api_log/" . $path . "/"  .date('Ymd',time()). ".txt", "---" . $input . "---" . PHP_EOL, FILE_APPEND);
    

die;
$con = new mysqli("127.0.0.1", "root", "c07b09e8f009f8d0", "crmeb");
//$con = new mysqli("1.116.63.124", "root", "9fd6fbc76ed86bec", "yingsun");
if($con -> connect_error)
{
    die("连接失败：". $con->connect_error);
}
$con->set_charset("utf8"); // 设置字符集为utf8
var_dump($con);die;