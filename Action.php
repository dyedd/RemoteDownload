<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

class RemoteDownload_Action extends Widget_Abstract_Contents implements Widget_Interface_Do
{

    public function __construct($request, $response, $params = NULL)
    {
        parent::__construct($request, $response, $params);
    }
    
     public function execute() 
    {
    }

    
    public function action(){
        if($this->request->url) {
            $url = $this->request->url;
            // 构建 Base64 数据
            $imageInfo = getimagesize($url);
            $base_64 = base64_encode(file_get_contents($url));
            $base64 = "data:{$imageInfo['mime']};base64,{$base_64}";
            $data = array(
                "base64"=>$base64,
                "type"=>$imageInfo['mime']);
            echo json_encode($data);
        }
    }
}