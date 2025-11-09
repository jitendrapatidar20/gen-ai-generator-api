<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1\AI;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class GenerateAdCopyright extends BaseController
{
    use ResponseTrait;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $getData        = $this->request->getVar();
        $user_id        = $getData['user_id'] ?? '';
        $isLoginFirst   = $getData['isLoginFirst'] ?? '';
        $service_id     = 15;
        $service        = 'AI-powered Ad Copywriting';
        $this->checkAccess($user_id, $service_id, $response, $service,$isLoginFirst);
    }
    public function generateAIAdCopy()
    {
        $postData = $this->request->getVar();
        $user_id = $postData['user_id'] ?? '';
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $rules = [
                'product'       => 'required',
                'audience'      => 'required',
                'tone'          => 'required',
                'platform'      => 'required',
            ];
            $errors = [
                'product' => [
                    'required' => 'Product is required',
                ],
                'audience' => [
                    'required' => 'traget audience is required',
                ],
                'tone' => [
                    'required' => 'tone is required',
                ],
                'platform' => [
                    'required' => 'platform is required',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $product        = $postData['product'] ?? '';
                $audience       = $postData['audience'] ?? '';
                $tone           = $postData['tone'] ?? 'persuasive';
                $platform       = $postData['platform'] ?? 'Facebook';

                $response       = $this->generateAdCopy($product,$audience, $tone, $platform);
                // prd($response);
                $requestData = [];
                $model = new ApplicationModel('ai_ad_copywriting', 'id');

                $requestData['request_id']             = hexdec(uniqid());
                $requestData['user_id']                = $user_id;
                $requestData['status']                 = 1;
                $requestData['product']                = $postData['product'] ?? '';
                $requestData['audience']               = $postData['audience'] ?? '';
                $requestData['tone']                   = $postData['tone'] ?? '';
                $requestData['platform']               = $postData['platform'] ?? '';
                $requestData['request_data']           = json_encode($postData);
                $requestData['ad_copy_content']        =($response['content']) ? convertArrayToSring($response['content'])  : '' ;
                $requestData['remark']                 = @$response['message'] ?? '';
                $requestData['created_at']             = $this->currentDate();
                $x = $model->insert($requestData);
                if($x){
                    $data['status']     = true;
                    $data['content']    = @$response['content'];
                    $data['msg']        = checkErrorMsg($response['message'],$response['status']);
                }else{
                    $data['status'] = true;
                    $data['msg']    = "Something went wrong !";
                }
                return $this->response->setJSON($data, true);  
            }
        }
    }
    public function report()
    {
        $postData = $this->request->getVar();
        $filter_column_name = array('Request id', 'userId', 'Date', 'Ad Copy Content', 'Product', 'Audience','Tone','Platform','Remark');
        $filter_column_key = array('ai_ad_copywriting.request_id', 'users.user_name', 'ai_ad_copywriting.created_at', 'ai_ad_copywriting.ad_copy_content','ai_ad_copywriting.product', 'ai_ad_copywriting.audience','ai_ad_copywriting.tone','ai_ad_copywriting.platform','ai_ad_copywriting.remark');
        $column_name = array('Request id', 'userId', 'Date', 'Ad Copy Content', 'Product', 'Audience','Tone','Platform','Remark');
        $column = [
            "ai_ad_copywriting.request_id",
            "users.user_name as user_id",
            "DATE_FORMAT(ai_ad_copywriting.created_at,'%d-%m-%Y %H:%i') as `date`",
            "ai_ad_copywriting.ad_copy_content",
            'ai_ad_copywriting.product',
            "ai_ad_copywriting.audience",
            "ai_ad_copywriting.tone",
            "ai_ad_copywriting.platform",
            "ai_ad_copywriting.remark"
        ];
        $user_id = $postData['user_id'];
        $per_page = $postData['per_page'] ?? 10;
        $page_no = $postData['page_no'] ?? 1;
        $search_column = $postData['search_column'] ?? '';
        $search_keyword = $postData['search_keyword'] ?? '';
        $startfrom = $per_page * ($page_no - 1);
        $data['status'] = true;
        $data['per_page'] = $per_page;
        $data['page_no'] = $page_no;
        $from = $postData['from_date'] ?? '';
        $to = $postData['to_date'] ?? '';
        $model = new ApplicationModel('ai_ad_copywriting', 'id');
        $model->select($column)
            ->where('ai_ad_copywriting.user_id', $user_id)
            ->where('ai_ad_copywriting.status', 1)
            ->join('users', 'ai_ad_copywriting.user_id = users.id', 'LEFT')
            ->orderBy('ai_ad_copywriting.id', 'DESC');
        if (trim($search_keyword) != "") {
            $model->like($search_column, $search_keyword);
        }
        if ($from != "") {
            $from = date('Y-m-d', strtotime($from));
            $model->where('DATE(ai_ad_copywriting.created_at)>=', $from);
        }
        if ($to != "") {
            $to = date('Y-m-d', strtotime($to));
            $model->where('DATE(ai_ad_copywriting.created_at)<=', $to);
        }
        $count = $model->countAllResults(false);
        $data['total'] = $count;
        $report_data = $model->findAll($per_page, $startfrom);

        $data['filter_column_name'] = $filter_column_name;
        $data['filter_column_key']  = $filter_column_key;
        $data['column']             = $column_name;
        $data['data']               = $report_data;

        return $this->response->setJSON($data, true);
    }
}
