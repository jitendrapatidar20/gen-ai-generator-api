<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1\AI;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class GenerateLongFormContent extends BaseController
{
    use ResponseTrait;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $getData        = $this->request->getVar();
        $user_id        = $getData['user_id'] ?? '';
        $isLoginFirst   = $getData['isLoginFirst'] ?? '';
        $service_id     = 7;
        $service        = 'Generate AI-powered long-form content creation with structured optimization';
        $this->checkAccess($user_id, $service_id, $response, $service,$isLoginFirst);
    }
    public function generateAILongFormContent()
    {
        $postData = $this->request->getVar();
        $user_id = $postData['user_id'] ?? '';
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $rules = [
                'keywords'            => 'required',
                'topic'               => 'required',
                'tone'                => 'required',
                'length'              => 'required|numeric',
            ];
            $errors = [
                'keywords' => [
                    'required' => 'keywords is required',
                ],
                'topic' => [
                    'required' => 'Topic is required',
                ],
                'tone' => [
                    'required' => 'Tone is required',
                ],
                'length' => [
                    'required' => 'length is required',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $keywords              = $postData['keywords'] ?? '';
                $topic                 = $postData['topic'] ?? '';
                $tone                  = $postData['tone'] ?? 'engaging';
                $length                = $postData['length'] ?? '';
            
                $response              = $this->generateLongFormContent($topic, $keywords, $tone, $length);
              
                $requestData = [];
                $model = new ApplicationModel('ai_powered_long_form_content', 'id');

                $requestData['request_id']             = hexdec(uniqid());
                $requestData['user_id']                = $user_id;
                $requestData['status']                 = 1;
                $requestData['keywords']               = $postData['keywords'] ?? '';
                $requestData['topic']                  = $postData['topic'] ?? '';
                $requestData['tone']                   = $postData['tone'] ?? '';
                $requestData['length']                 = $postData['length'] ?? '';
                $requestData['request_data']           = json_encode($postData);
                $requestData['optimize_content']       = ($response['content']) ? convertArrayToSring($response['content'])  : '' ;                ;
                $requestData['remark']                 = @$response['message'] ?? '';
                $requestData['created_at']             = $this->currentDate();
                $x = $model->insert($requestData);
                if($x){
                    $data['status']     = true;
                    $data['optimize_content']   = @$response['content'] ?? '';
                    $data['msg']                = checkErrorMsg($response['message'],$response['status']);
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
        $filter_column_name = array('Request id', 'userId', 'Date', 'keywords', 'Topic', 'Tone','Length','Optimize Content','Remark');
        $filter_column_key = array('ai_powered_long_form_content.request_id', 'users.user_name', 'ai_powered_long_form_content.created_at', 'ai_powered_long_form_content.keywords','ai_powered_long_form_content.topic', 'ai_powered_long_form_content.tone','ai_powered_long_form_content.length','ai_powered_long_form_content.optimize_content','ai_powered_long_form_content.remark');
        $column_name = array('Request id', 'userId', 'Date', 'keywords', 'Topic', 'Tone','Length','Optimize Content','Remark');
        $column = [
            "ai_powered_long_form_content.request_id",
            "users.user_name as user_id",
            "DATE_FORMAT(ai_powered_long_form_content.created_at,'%d-%m-%Y %H:%i') as `date`",
            "ai_powered_long_form_content.keywords",
            "ai_powered_long_form_content.topic",
            "ai_powered_long_form_content.tone",
            "ai_powered_long_form_content.length",
            'ai_powered_long_form_content.optimize_content',
            "ai_powered_long_form_content.remark"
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
        $model = new ApplicationModel('ai_powered_long_form_content', 'id');
        $model->select($column)
            ->where('ai_powered_long_form_content.user_id', $user_id)
            ->where('ai_powered_long_form_content.status', 1)
            ->join('users', 'ai_powered_long_form_content.user_id = users.id', 'LEFT')
            ->orderBy('ai_powered_long_form_content.id', 'DESC');
        if (trim($search_keyword) != "") {
            $model->like($search_column, $search_keyword);
        }
        if ($from != "") {
            $from = date('Y-m-d', strtotime($from));
            $model->where('DATE(ai_powered_long_form_content.created_at)>=', $from);
        }
        if ($to != "") {
            $to = date('Y-m-d', strtotime($to));
            $model->where('DATE(ai_powered_long_form_content.created_at)<=', $to);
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
