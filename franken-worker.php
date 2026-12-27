<?php
/**
 * --------------------------------------------------------
 *  |                  █   █ ▀▀█▀▀                        |
 *  |                  █▄▄▄█   █                          |
 *  |                                                     |
 *  |    Author: Huang Hui                                |
 *  |    Repository 1: https://gitee.com/usualtool        |
 *  |    Repository 2: https://github.com/usualtool       |
 *  |    Applicable to Apache 2.0 protocol.               |
 *  --------------------------------------------------------
 * ut-franken：UT 框架 FrankenPHP 常驻 Worker 桥接入口
 */
if(!function_exists('frankenphp_handle_request')){
    fwrite(STDERR,"[ut-franken] This script must be loaded by FrankenPHP as a worker (php_server { worker ... }).".PHP_EOL);
    exit(1);
}
/**
 * 定位框架根
 */
$root=__DIR__;
for($i=0;$i<8;$i++){
    if(is_file($root.'/autoload.php') && is_file($root.'/bootstrap.php')){
        break;
    }
    $parent=dirname($root);
    if($parent===$root){
        $root='';
        break;
    }
    $root=$parent;
}
if($root==='' || !is_file($root.'/bootstrap.php')){
    fwrite(STDERR,"[ut-franken] bootstrap.php not found. Install ut-franken via composer inside a UT framework project.".PHP_EOL);
    exit(1);
}
require_once $root.'/autoload.php';
use usualtool\Lib\Kernel;
extract(Kernel::Bootstrap());
/**
 * 常驻循环
 */
do {
    $ok=frankenphp_handle_request(function(){
        $out=Kernel::Handle(array(
            'server'=>$_SERVER,
            'get'=>$_GET,
            'post'=>$_POST,
            'cookie'=>$_COOKIE,
            'files'=>$_FILES
        ));
        http_response_code((int)($out['status'] ?? 200));
        if(!empty($out['headers']) && is_array($out['headers'])){
            foreach($out['headers'] as $header){
                header($header,false);
            }
        }
        echo $out['output'] ?? '';
    });
} while($ok);