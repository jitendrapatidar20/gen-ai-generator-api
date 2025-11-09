<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1\AI;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class GenerateAIDrivenCaptions extends BaseController
{
    use ResponseTrait;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $getData        = $this->request->getVar();
        $user_id        = $getData['user_id'] ?? '';
        $isLoginFirst   = $getData['isLoginFirst'] ?? '';
        $service_id     = 5;
        $service        = 'Generate AI-Driven Captions';
        $this->checkAccess($user_id, $service_id, $response, $service,$isLoginFirst);
    }
    public function generateAICaption()
    {
        $postData = $this->request->getVar();
        $user_id = $postData['user_id'] ?? '';
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $rules = [
                'platform'            => 'required',
                'topic'               => 'required',
                'tone'                => 'required',
                'hashtags'            => 'required',
            ];
            $errors = [
                'platform' => [
                    'required' => 'Platform is required',
                ],
                'topic' => [
                    'required' => 'Topic is required',
                ],
                'tone' => [
                    'required' => 'Tone is required',
                ],
                'hashtags' => [
                    'required' => 'Hashtag is required',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $platform              = $postData['platform'] ?? '';
                $topic                 = $postData['topic'] ?? '';
                $tone                  = $postData['tone'] ?? 'engaging';
                $hashtags              = $postData['hashtags'] ?? '';

                $response              = $this->generateCaption($topic,$tone, $platform , $hashtags);

                $requestData = [];
                $model = new ApplicationModel('ai_generate_driven_captions', 'id');

                $requestData['request_id']             = hexdec(uniqid());
                $requestData['user_id']                = $user_id;
                $requestData['status']                 = 1;
                $requestData['platform']               = $postData['platform'] ?? '';
                $requestData['topic']                  = $postData['topic'] ?? '';
                $requestData['tone']                   = $postData['tone'] ?? '';
                $requestData['hashtags']               = $postData['hashtags'] ?? '';
                $requestData['request_data']           = json_encode($postData);
                $requestData['generate_caption']       = ($response['content']) ? convertArrayToSring($response['content'])  : '' ;
                $requestData['remark']                 = @$response['message'] ?? '';
                $requestData['created_at']             = $this->currentDate();
                $x = $model->insert($requestData);
                if($x){
                    $data['status']             = true;
                    $data['generate_caption']   = @$response['content'] ?? '';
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
        $filter_column_name = array('Request id', 'userId', 'Date', 'Platform', 'Topic', 'Tone','Hashtags','Generate Caption','Remark');
        $filter_column_key = array('ai_generate_driven_captions.request_id', 'users.user_name', 'ai_generate_driven_captions.created_at', 'ai_generate_driven_captions.platform','ai_generate_driven_captions.topic', 'ai_generate_driven_captions.tone','ai_generate_driven_captions.hashtags','ai_generate_driven_captions.generate_caption','ai_generate_driven_captions.remark');
        $column_name = array('Request id', 'userId', 'Date', 'Platform', 'Topic', 'Tone','Hashtags','Generate Caption','Remark');
        $column = [
            "ai_generate_driven_captions.request_id",
            "users.user_name as user_id",
            "DATE_FORMAT(ai_generate_driven_captions.created_at,'%d-%m-%Y %H:%i') as `date`",
            "ai_generate_driven_captions.platform",
            "ai_generate_driven_captions.topic",
            "ai_generate_driven_captions.tone",
            "ai_generate_driven_captions.hashtags",
            'ai_generate_driven_captions.generate_caption',
            "ai_generate_driven_captions.remark"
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
        $model = new ApplicationModel('ai_generate_driven_captions', 'id');
        $model->select($column)
            ->where('ai_generate_driven_captions.user_id', $user_id)
            ->where('ai_generate_driven_captions.status', 1)
            ->join('users', 'ai_generate_driven_captions.user_id = users.id', 'LEFT')
            ->orderBy('ai_generate_driven_captions.id', 'DESC');
        if (trim($search_keyword) != "") {
            $model->like($search_column, $search_keyword);
        }
        if ($from != "") {
            $from = date('Y-m-d', strtotime($from));
            $model->where('DATE(ai_generate_driven_captions.created_at)>=', $from);
        }
        if ($to != "") {
            $to = date('Y-m-d', strtotime($to));
            $model->where('DATE(ai_generate_driven_captions.created_at)<=', $to);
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
