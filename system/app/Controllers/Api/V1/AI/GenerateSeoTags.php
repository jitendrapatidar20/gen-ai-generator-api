<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1\AI;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class GenerateSeoTags extends BaseController
{
    use ResponseTrait;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $getData        = $this->request->getVar();
        $user_id        = $getData['user_id'] ?? '';
        $isLoginFirst   = $getData['isLoginFirst'] ?? '';
        $service_id     = 8;
        $service        = 'SEO Tag Generation for Long-Form Content';
        $this->checkAccess($user_id, $service_id, $response, $service,$isLoginFirst);
    }
    public function generateAiSeoTags()
    {
        $postData = $this->request->getVar();
        $user_id = $postData['user_id'] ?? '';
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $rules = [
                'content'  => 'required',
            ];
            $errors = [
                'content' => [
                    'required' => 'content is required',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $contents               = $postData['content'] ?? '';
                $response               = $this->generateSEOTags($contents);
                // prd($response);
                $requestData = [];
                $model = new ApplicationModel('ai_seo_tag_generation', 'id');

                $requestData['request_id']             = hexdec(uniqid());
                $requestData['user_id']                = $user_id;
                $requestData['status']                 = 1;
                $requestData['request_contents']       = $postData['content'] ?? '';
                $requestData['seo_title']              = isset($response['content']['seo_tags']['title']) ? convertArrayToSring($response['content']['seo_tags']['title']) : '';
                $requestData['seo_description']        = isset($response['content']['seo_tags']['description']) ? convertArrayToSring($response['content']['seo_tags']['description']) : '';
                $requestData['seo_tag']                = isset($response['content']['seo_tags']['tags']) ? convertArrayToSring($response['content']['seo_tags']['tags']) : '';
                $requestData['request_data']           = json_encode($postData);
                $requestData['remark']                 = @$response['message'] ?? '';
                $requestData['created_at']             = $this->currentDate();
                $x = $model->insert($requestData);
                if($x){
                    $data['status']             = true;
                    $data['generate_content']   = @$response['content'] ?? '';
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
        $filter_column_name = array('Request id', 'userId', 'Date', 'Request Contents', 'SEO Title', 'SEO Description','SEO Tags','Remark');
        $filter_column_key = array('ai_seo_tag_generation.request_id', 'users.user_name', 'ai_seo_tag_generation.created_at', 'ai_seo_tag_generation.request_contents','ai_seo_tag_generation.seo_title', 'ai_seo_tag_generation.seo_description','ai_seo_tag_generation.seo_tag','ai_seo_tag_generation.remark');
        $column_name = array('Request id', 'userId', 'Date', 'Request Contents', 'SEO Title', 'SEO Description','SEO Tags','Remark');
        $column = [
            "ai_seo_tag_generation.request_id",
            "users.user_name as user_id",
            "DATE_FORMAT(ai_seo_tag_generation.created_at,'%d-%m-%Y %H:%i') as `date`",
            "ai_seo_tag_generation.request_contents",
            "ai_seo_tag_generation.seo_title",
            "ai_seo_tag_generation.seo_description",
            "ai_seo_tag_generation.seo_tag",
            "ai_seo_tag_generation.remark"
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
        $model = new ApplicationModel('ai_seo_tag_generation', 'id');
        $model->select($column)
            ->where('ai_seo_tag_generation.user_id', $user_id)
            ->where('ai_seo_tag_generation.status', 1)
            ->join('users', 'ai_seo_tag_generation.user_id = users.id', 'LEFT')
            ->orderBy('ai_seo_tag_generation.id', 'DESC');
        if (trim($search_keyword) != "") {
            $model->like($search_column, $search_keyword);
        }
        if ($from != "") {
            $from = date('Y-m-d', strtotime($from));
            $model->where('DATE(ai_seo_tag_generation.created_at)>=', $from);
        }
        if ($to != "") {
            $to = date('Y-m-d', strtotime($to));
            $model->where('DATE(ai_seo_tag_generation.created_at)<=', $to);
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
