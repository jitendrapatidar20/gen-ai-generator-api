<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1\AI;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class GenerateBusinessName extends BaseController
{
    use ResponseTrait;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $getData        = $this->request->getVar();
        $user_id        = $getData['user_id'] ?? '';
        $isLoginFirst   = $getData['isLoginFirst'] ?? '';
        $service_id     = 13;
        $service        = 'Business Name Generation Based on Niche and Keywords';
        $this->checkAccess($user_id, $service_id, $response, $service,$isLoginFirst);
    }
    public function generateAiBusinessName()
    {
        $postData = $this->request->getVar();
        $user_id = $postData['user_id'] ?? '';
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $rules = [
                'niche'             => 'required',
                'keywords'          => 'required',
                'business_style'    => 'required',
            ];
            $errors = [
                'niche' => [
                    'required' => 'Niche is required',
                ],
                'keywords' => [
                    'required' => 'keyword is required',
                ],
                'business_style' => [
                    'required' => 'Business style is required',
                ]
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $niche                  = $postData['niche'] ?? '';
                $keywords               = $postData['keywords'] ?? '';
                $business_style         = $postData['business_style'] ?? '';

                $response               = $this->generateBusinessNames($niche, $keywords, $business_style);
                // prd($response);
                $requestData = [];
                $model = new ApplicationModel('ai_business_name_generator', 'id');

                $requestData['request_id']             = hexdec(uniqid());
                $requestData['user_id']                = $user_id;
                $requestData['status']                 = 1;
                $requestData['niche']                  = $postData['niche'] ?? '';
                $requestData['keywords']               = $postData['keywords'] ?? '';
                $requestData['business_style']         = $postData['business_style'] ?? '';
                $requestData['business_names']         = isset($response['content']['business_names']) ? convertArrayToSring($response['content']['business_names']) : '';
                $requestData['request_data']           = json_encode($postData);
                $requestData['remark']                 = @$response['message'] ?? '';
                $requestData['created_at']             = $this->currentDate();
                $x = $model->insert($requestData);
                if($x){
                    $data['status']     = true;
                    $data['business_names']     = @$response['content'] ?? '';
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
        $filter_column_name = array('Request id', 'userId', 'Date', 'Business Names', 'keywords', 'Niche','Remark');
        $filter_column_key = array('ai_business_name_generator.request_id', 'users.user_name', 'ai_business_name_generator.created_at', 'ai_business_name_generator.business_names','ai_business_name_generator.keywords','ai_business_name_generator.niche','ai_business_name_generator.remark');
        $column_name = array('Request id', 'userId', 'Date', 'Business Names', 'keywords', 'Niche','Remark');
        $column = [
            "ai_business_name_generator.request_id",
            "users.user_name as user_id",
            "DATE_FORMAT(ai_business_name_generator.created_at,'%d-%m-%Y %H:%i') as `date`",
            "ai_business_name_generator.business_names",
            "ai_business_name_generator.keywords",
            "ai_business_name_generator.niche",
            "ai_business_name_generator.remark"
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
        $model = new ApplicationModel('ai_business_name_generator', 'id');
        $model->select($column)
            ->where('ai_business_name_generator.user_id', $user_id)
            ->where('ai_business_name_generator.status', 1)
            ->join('users', 'ai_business_name_generator.user_id = users.id', 'LEFT')
            ->orderBy('ai_business_name_generator.id', 'DESC');
        if (trim($search_keyword) != "") {
            $model->like($search_column, $search_keyword);
        }
        if ($from != "") {
            $from = date('Y-m-d', strtotime($from));
            $model->where('DATE(ai_business_name_generator.created_at)>=', $from);
        }
        if ($to != "") {
            $to = date('Y-m-d', strtotime($to));
            $model->where('DATE(ai_business_name_generator.created_at)<=', $to);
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
