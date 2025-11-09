<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1\AI;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class GetRealTimeTrendingTopics extends BaseController
{
    use ResponseTrait;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $getData        = $this->request->getVar();
        $user_id        = $getData['user_id'] ?? '';
        $isLoginFirst   = $getData['isLoginFirst'] ?? '';
        $service_id     = 12;
        $service        = 'Get Real-Time Trending Topics';
        $this->checkAccess($user_id, $service_id, $response, $service,$isLoginFirst);
    }
    public function getTrendingTopics()
    {
        $postData = $this->request->getVar();
        $user_id = $postData['user_id'] ?? '';
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $rules = [
                'category'  => 'required',
                'region'    => 'required',
            ];
            $errors = [
                'region' => [
                    'required' => 'Region Name is required',
                ],
                'category' => [
                    'required' => 'Category is required',
                ]
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $region                = $postData['region'] ?? 'India';
                $category              = $postData['category'] ?? '';
                $response              = $this->fetchTrendingTopics($category, $region);
              
                $requestData = [];
                $model = new ApplicationModel('ai_trending_topic_suggestions', 'id');

                $requestData['request_id']             = hexdec(uniqid());
                $requestData['user_id']                = $user_id;
                $requestData['status']                 = 1;
                $requestData['category']               = $postData['category'] ?? '';
                $requestData['region']                 = $postData['region'] ?? 'India';
                $requestData['request_data']           = json_encode($postData);
                $requestData['topic_suggestions']      = ($response['content']) ? convertArrayToSring($response['content'])  : '' ;
                $requestData['remark']                 = @$response['message'] ?? '';
                $requestData['created_at']             = $this->currentDate();
                $x = $model->insert($requestData);
                if($x){
                    $data['status']             = true;
                    $data['trending_topics']    = @$response['content'] ?? '';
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
        $filter_column_name = array('Request id', 'userId', 'Date', 'Trending Topic', 'Category', 'Region','Remark');
        $filter_column_key = array('ai_trending_topic_suggestions.request_id', 'users.user_name', 'ai_trending_topic_suggestions.created_at', 'ai_trending_topic_suggestions.topic_suggestions','ai_trending_topic_suggestions.category', 'ai_trending_topic_suggestions.Region','ai_trending_topic_suggestions.remark');
        $column_name = array('Request id', 'userId', 'Date', 'Trending Topic', 'Category', 'Region','Remark');
        $column = [
            "ai_trending_topic_suggestions.request_id",
            "users.user_name as user_id",
            "DATE_FORMAT(ai_trending_topic_suggestions.created_at,'%d-%m-%Y %H:%i') as `date`",
            "ai_trending_topic_suggestions.topic_suggestions",
            "ai_trending_topic_suggestions.category",
            "ai_trending_topic_suggestions.Region",
            "ai_trending_topic_suggestions.remark"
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
        $model = new ApplicationModel('ai_trending_topic_suggestions', 'id');
        $model->select($column)
            ->where('ai_trending_topic_suggestions.user_id', $user_id)
            ->where('ai_trending_topic_suggestions.status', 1)
            ->join('users', 'ai_trending_topic_suggestions.user_id = users.id', 'LEFT')
            ->orderBy('ai_trending_topic_suggestions.id', 'DESC');
        if (trim($search_keyword) != "") {
            $model->like($search_column, $search_keyword);
        }
        if ($from != "") {
            $from = date('Y-m-d', strtotime($from));
            $model->where('DATE(ai_trending_topic_suggestions.created_at)>=', $from);
        }
        if ($to != "") {
            $to = date('Y-m-d', strtotime($to));
            $model->where('DATE(ai_trending_topic_suggestions.created_at)<=', $to);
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
