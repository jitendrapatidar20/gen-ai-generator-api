<?php
namespace App\Controllers;
use App\Models\ApplicationModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Google\Cloud\Vision\V1\ImageAnnotatorClient;
use CodeIgniter\I18n\Time;


/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
  

    /**
     * Instance of the main Request object.
     *
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    /**
     * An array of helpers to be loaded automatically upon
     * class instantiation. These helpers will be available
     * to all other controllers that extend BaseController.
     *
     * @var array
     */
    protected $helpers = ['array', 'filesystem', 'cookie'];

    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */
    // protected $session;

    /**
     * Constructor.
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);
        helper('my_helper');
        // Preload any models, libraries, etc, here.

        // E.g.: $this->session = \Config\Services::session();
    }
    public function currentDate()
    {
        return date("Y-m-d H:i:s");
    }
    function checkAccess($user_id, $service_id, $response, $service,$isLoginFirst)
    {
        
        if ($user_id) {
            
            $memberServiceModal = new ApplicationModel('user_subcription_plan_service_mappig', 'id');
            $serviceCount = $memberServiceModal->where(['user_subcription_plan_service_mappig.user_id' => $user_id, 'user_subcription_plan_service_mappig.service_id' => $service_id, 'sub_services_category.status' => 1, 'sub_services_category.is_deleted' => 0,'user_subcription_plan_service_mappig.status'=>1])->join('sub_services_category', 'sub_services_category.id = user_subcription_plan_service_mappig.service_id', 'LEFT')->countAllResults();
            if ($serviceCount == 0 && $isLoginFirst==1) {
                $this->response->setJSON(['message' => $service . ' service not active/availabe in your subcription plan ! Please contact admin.', 'status' => false]);
                print_r($this->response->getJSON());
                exit;
            }
            $serviceModal = new ApplicationModel('sub_services_category', 'id');
            $count = $serviceModal->where(['id' => $service_id, 'status' => 1, 'is_deleted' => 0])->countAllResults();
            if ($count == 0) {
                $this->response->setJSON(['message' => $service . ' service not active! Please contact admin.', 'status' => false]);
                print_r($this->response->getJSON());
                exit;
            }
        }
    }

    protected function getAttemptsStatus($ip, $agent, $email)
    {
        $result = ['status' => true, 'permanent_block' => 0];
        $current_time = Time::now();
        $unblock_time = Time::now()->subMinutes(15);

        $blockUserModel = new ApplicationModel('block_users', 'id');
        $userModel = new ApplicationModel('users', 'id');
        $session = session();

        // Check if the IP is permanently blocked
        // if (($blockUserModel->where('ip_address', $ip)->where('permanent_block', 1)->countAllResults()) > 0) {
        //     return ['status' => false, 'permanent_block' => 1];
        // }
        // Check if the IP is temporarily blocked
        $is_blocked = $blockUserModel->where('ip_address', $ip)
            ->where('created_at >=', $unblock_time->toDateTimeString())
            ->orderBy('id', 'desc')
            ->first();

        if ($is_blocked) {
            return ['status' => false, 'permanent_block' => 0];
        }
        // Handle session-based login restriction
        if ($session->has('RestrictLogin')) {
            $restrictLogin = $session->get('RestrictLogin') + 1;
            $session->set('RestrictLogin', $restrictLogin);
        } else {
            $session->set('RestrictLogin', 1);
        }
        if ($session->get('RestrictLogin') >= 5) {
            $user = $userModel->select('id')->where('email', $email)->first();
        
            $blockUserModel->insert([
                'ip_address' => $ip,
                'user_agent' => $agent,
                'user_id' => $user ? $user['id'] : null,
                'created_at' => $current_time->toDateTimeString()
            ]);

            $session->set('RestrictLogin', 0);
            return ['status' => false, 'permanent_block' => 0];
        }
       return $result;
    }

    protected function sendWhatsAppMessage($mobile, $message)
    {
        $access_token = $_ENV['CI_WHATSAPP_ACCESS_TOKEN']; // Whatsapp api access token
        $instance_id = $_ENV['CI_WHATSAPP_INSTANCE_ID']; //Whatsapp api instance id
        $mobile = '91' . "$mobile";
        $msg = urlencode($message);
        $curl = curl_init();
        curl_setopt_array(
            $curl,
            array(
                CURLOPT_URL => "https://www.whatsautobot.in/send?instance_id=" . $instance_id . "&access_token=" . $access_token . "&type=text&number=" . $mobile . "&message=" . $msg . "",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_SSL_VERIFYPEER => 0,
            )
        );
        $response = curl_exec($curl);
        curl_close($curl);
        $resp = json_decode($response ?? '[]', true);
        if (($resp['status'] ?? '') == 'success')
            return true;
        return false;
    }
    public function sendMail($emailAddress, $emailSubject, $emailBody, $attachment = false, $ccMail = "")
    {
        $fromEmailAddress = 'info@pinwallet.in';
        $fromAddressName = 'Pinwallet';
        $replyToEmail = 'info@pinwallet.in';

        $email = \Config\Services::email();
        $config = [
            'protocol' => 'smtp', //
            'SMTPHost' => 'smtp.office365.com', // example.host.name
            'SMTPUser' => 'info@pinwallet.in', // admin_mailer
            'SMTPPass' => 'mwvzdzyrpbtyczvg', // Password
            'SMTPPort' => '587', // 465, 587
            'wordWrap' => 'true', // true
            'mailType' => 'html', // html or text
            'SMTPCrypto' => 'tls', // tls,ssl
            'charset' => 'utf-8',
            'newline' => "\r\n",
            'priority' => 3, // Email Priority. 1 = highest. 5 = lowest. 3 = normal.
        ];
        $email->initialize($config);
        $email->setFrom($fromEmailAddress, $fromAddressName, $replyToEmail);
        $email->setTo($emailAddress);
        if ($ccMail != "") {
            $email->setCC($ccMail);
        }
        //$email->setCC('another@another-example.com');
        //$email->setBCC('them@their-example.com');

        $email->setSubject($emailSubject);
        $email->setMessage($emailBody);
        // $email->clear(); used in loop
        if ($attachment) {
            $email->attach($attachment);
            //$email->attach('filename.pdf', 'attachment', 'report.pdf');
            //$email->attach($buffer, 'attachment', 'report.pdf', 'application/pdf');
        }
        if ($email->send()) {
            //echo "Senyt";
            //$email->printDebugger(['headers', 'subject', 'body']);
            return true;
        };
        return false;
    }
    public function sendSms($mobile, $message)
    {
        $url = 'http://api.msg91.com/api/sendhttp.php?authkey=198296AFda5tMRgn5a854e41&route=4&sender=EZULIX&DLT_TE_ID=1207165874660872045&mobiles=91' . $mobile . '&message=' . urlencode($message);
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL =>   $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HEADER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_HTTPHEADER => array(
                'Cookie: ASP.NET_SessionId=hewdszf45v2acuttc5115ph4'
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        return $response;
    }
    protected function saveLog($transaction_id, $type='', $response=array())
    {
        $logstoreModel = new ApplicationModel('log_store', 'id');
        $log_response = [];
        $log_response['transaction_id'] = $transaction_id;
        $log_response['response']       = json_encode(@$response);
        $log_response['type']           = @$type;
        $log_response['created_at']     = $this->currentDate();
        $logstoreModel->insert($log_response);
    }
    protected function curlPost($url, $formData)
    {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_POSTFIELDS => $formData,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Cookie: ASP.NET_SessionId=hewdszf45v2acuttc5115ph4'
            ),
        ));
        $response = curl_exec($curl);
        curl_close($curl);
        return json_decode($response);
    }
    protected function openAPICallCurl($method, $request)
    {
        $token = getenv('OPENAI_API_KEY');
       
        $request = json_encode($request);
        $url = 'https://api.openai.com/v1/chat/completions';
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL =>   $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_POSTFIELDS => $request,
            CURLOPT_HEADER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ),
        ));
        $response = curl_exec($curl);
        curl_close($curl);
        return json_decode($response, true);
    }

    public function createUniqueSlug($name, $table, $slug_column)
    {
        // Generate initial slug from the name
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/', '-', $name), '-'));
        $model = new ApplicationModel($table, 'id');
        $result = $model->select('COUNT(*) as count,id')->where($slug_column, $slug)->first();
        // If slug already exists, append a number to make it unique
        if ($result['count'] > 0) {
            $baseSlug = $slug;
            $suffix = rand(11, 99).$result['id'];
            $slug = $baseSlug . '-' . $suffix;
        }
        return $slug;
    }
    protected function generateUserId()
    {
        $UserModel = new ApplicationModel('users', 'id');
        generate:
        $prefix = "USR";
        $six_digit_random_number = random_int(100000, 999999);
        $user_name = $prefix . $six_digit_random_number;
        $user_ex = $UserModel->select('user_name')->where('user_name', $user_name)->first();
        if ($user_ex) {
            goto generate;
        } else {
            return $user_name;
        }
        
    }
    protected function activeSubcriptionPlan($subcrptionPlanServiceDetails=array(),$user_id,$plan_id){
       $planData = [];
       $userServicesModel = new ApplicationModel('user_subcription_plan_service_mappig', 'id');
       foreach($subcrptionPlanServiceDetails as $key=> $value){
            $service_id = $value['id'] ?? '';
            $exists = $userServicesModel->where('service_id', $service_id)->countAllResults();
            if ($exists==0) {
                $planData['user_id']    = $user_id ;
                $planData['service_id'] = $service_id;
                $planData['plan_id']    = $plan_id;
                $planData['status']     = 1;
                $planData['created_at'] =  $this->currentDate();
                $userServicesModel->insert($planData);
            }
       }

    }
    
    protected function WalletBalance($user_id)
    {
        $model = new ApplicationModel('wallet', 'id');
        $balance = $model->select("SUM(CASE WHEN amount_type='Cr' THEN amount ELSE 0.00 END) - SUM(CASE WHEN amount_type='Dr' THEN amount ELSE 0.00 END) as balance")->where('user_id', $user_id)->first();
        return $balance['balance'] ?? 0.00;
    }
    protected function WalletCapping($user_id)
    {
        $model = new ApplicationModel('users', 'id');
        $wallet_capping = $model->select("wallet_capping")->where('id', $user_id)->first();
        return $wallet_capping['wallet_capping'] ?? 0.00;
    }
    protected function WalletDebit($user_id, $amount, $service_id, $remark, $transaction_id, $type = 'Dr')
    {
        $modelWallet = new ApplicationModel('wallet', 'id');
        $exTxn = $modelWallet->select('id')->where(['transaction_id' => $transaction_id, 'amount_type' => $type, 'remark' => $remark])->findAll();
        if (count($exTxn) > 0) {
            return true;
        } else {
            $walletBalance = $this->WalletBalance($user_id);
            $walletCapping = $this->WalletCapping($user_id);
            if (($walletBalance - $walletCapping) < $amount) {
                return false;
            } else {
                $modelWallet = new ApplicationModel('wallet', 'id');
                $wallerData = array(
                    'user_id' => $user_id,
                    'amount' => $amount,
                    'amount_type' => $type,
                    'service_id' => $service_id,
                    'remark' => $remark,
                    'transaction_id' => $transaction_id,
                    'created_at' => $this->currentDate(),
                );
                $res = $modelWallet->insert($wallerData);
                if ($res) {
                    return true;
                } else {
                    return false;
                }
            }
        }
    }
    protected function WalletCredit($user_id, $amount, $service_id, $remark, $transaction_id, $type = 'Cr')
    {
        $modelWallet = new ApplicationModel('wallet', 'id');
        $exTxn = $modelWallet->select('id')->where(['transaction_id' => $transaction_id, 'amount_type' => $type, 'remark' => $remark])->findAll();
        if (count($exTxn) > 0) {
            return true;
        } else {
            $wallerData = array(
                'user_id' => $user_id,
                'amount' => $amount,
                'amount_type' => $type,
                'service_id' => $service_id,
                'remark' => $remark,
                'transaction_id' => $transaction_id,
                'created_at' => $this->currentDate(),
            );
            $res = $modelWallet->insert($wallerData);
            if ($res) {
                return true;
            } else {
                return false;
            }
        }
    }
  
    protected function generateContent($section, $businessType = "general", $keywords = "")
    {
        $prompt = "Generate a professional and engaging '$section' page content for a '$businessType' business.
                   Use these keywords naturally: $keywords. Keep it SEO-friendly and structured.";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 500,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;
    }

    protected function generateOptimizeKeywords($keywords, $target_conten)
    {
        $prompt = "Optimize the following content for better SEO ranking by naturally integrating these keywords: $keywords. 
        Maintain readability and avoid keyword stuffing.\n\n$target_conten";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 500,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;
    }

    protected function generateMetaDescriptions($content)
    {

        if (!$content) {
            return $this->response->setJSON(['error' => 'Content is required']);
        }
        $prompt = "Generate an SEO-optimized meta description (under 160 characters) for the following content:\n\n$content";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 50,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;
    }

    protected function generateAltText($imageDescription)
    {

        if (!$imageDescription) {
            return $this->response->setJSON(['error' => 'image Description is required']);
        }
        $prompt = "Generate an SEO-friendly alt text for an image that shows: $imageDescription";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 30,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;
    }

    protected function generateTags($content)
    {

        if (!$content) {
            return $this->response->setJSON(['error' => 'Content is required']);
        }
        $prompt = "Generate a list of SEO-friendly tags (comma-separated) based on the following content:\n\n$content";
        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 50,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;
    }

    
    protected function generatePost($platform, $topic, $tone = "engaging", $hashtags = "")
    {
        
        $prompt = "Generate a social media post for $platform about '$topic'. 
        The tone should be $tone. 
        Include relevant hashtags: $hashtags.";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 100,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;
    }

    protected function generateHashtags($topic)
    {

        $prompt = "Generate trending and relevant hashtags for a post about '$topic'.";
        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 50,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;
    }

    protected function generateCaption($topic, $tone = "engaging", $platform = "Instagram", $hashtags = "")
    {

        $prompt = "Generate a $tone caption for a $platform post about '$topic'. 
        Include relevant hashtags: $hashtags.";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 100,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;
    }

    protected function generatePlatformHashtag($topic, $platform = "Instagram", $maxHashtags = 10)
    {

        $prompt = "Generate up to $maxHashtags trending and SEO-friendly hashtags for $platform about '$topic'. Ensure relevance and engagement.";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 50,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;
    }

    protected function generateLongFormContent($topic, $keywords, $tone = 'informative', $length = 1500)
    {

        $prompt = "Write a detailed, SEO-optimized, and structured article on '$topic'.
        Include these keywords: $keywords.
        Use a $tone tone. Length: $length words.
        Ensure a structured format with an engaging introduction, subheadings, bullet points, and a conclusion.
        Optimize it for search engines with proper keyword placement, meta description, and readability.";


        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => $length / 2,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;

    }

    protected function generateSEOTitle($content)
    {

        $prompt = "Generate an SEO-friendly title for the following content:
            '$content'.
            The title should be engaging, keyword-rich, and optimized for search engines.
            Limit the title to 60 characters.";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 20,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;

    }

    protected function generateSEOTags($content)
    {
        $prompt = "Extract the best SEO-optimized meta title, meta description, and relevant keyword tags from the following content: 
        '$content'. 
        Provide the output in the format: 
        Title: [Your Title] 
        Description: [Your Meta Description] 
        Tags: [Comma-separated keywords]";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 200,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;

    }

    protected function generateMetaDescription($content)
    {
        $prompt = "Generate an SEO-friendly meta description for the following content:
            '$content'.
            The description should be engaging, keyword-rich, and optimized for search engines.
            Limit the description to 150 characters.";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 50,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;
    }


    protected function generateArticle($topic, $keywords, $tone, $length)
    {

        $prompt = "Write a detailed, SEO-optimized blog article on '$topic'.
        Naturally integrate these keywords: $keywords.
        Use a $tone tone. Length: $length words.
        Ensure a keyword density of 1-2% and provide a structured format.";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => $length / 2,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;

    }


    protected function fetchTrendingTopics($category, $region)
    {

        $prompt = "Provide the top 5 trending topics in the category of '$category' for the region '$region'. 
        Make sure they are relevant and currently popular.";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 150,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;

    }

    protected function generateBusinessNames($niche, $keywords, $style){

        $prompt = "Generate 5 unique, creative, and catchy business names for a company in the '$niche' industry.
        The names should include or relate to these keywords: $keywords.
        Use a $style naming style (e.g., modern, professional, fun, luxury, tech-inspired). 
        Avoid generic names and ensure they are brandable.";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 100,  // Adjust max tokens for longer responses
            'temperature' => 0.8
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;

    }

    protected function generateDomainSuggestions($keyword){

        $prompt = "Generate 5 available domain names based on the keyword: {$keyword}";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 50,  // Adjust max tokens for longer responses
            'temperature' => 0.7
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = isset($response['choices'][0]['text']) ? explode("\n", trim($response['choices'][0]['text'])) : [];
        }
        return $resposeData;
    }
    
    protected function isDomainAvailable($domain)
    {
        $whoisServer = "whois.verisign-grs.com"; // Whois server for .com domains
        $conn = fsockopen($whoisServer, 43);
        if (!$conn) {
            return false;
        }
        fwrite($conn, $domain . "\r\n");
        $response = "";
        while (!feof($conn)) {
            $response .= fgets($conn, 128);
        }
        fclose($conn);
        return (strpos($response, "No match for") !== false);
    }

    protected function generateAdCopy($product, $audience, $tone, $platform){

        $prompt = "Write a compelling, high-converting ad copy for '$product'. 
        Target audience: $audience.
        Tone: $tone (e.g., persuasive, friendly, luxury, professional).
        Platform: $platform (e.g., Facebook, Instagram, Google Ads, LinkedIn).
        Ensure it's engaging, SEO-friendly, and includes a strong call-to-action.";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 150,  // Adjust max tokens for longer responses
            'temperature' => 0.8
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;
    }

    public function analyzeImage($imagePath)
    {
        // Set up the Google credentials
        putenv('GOOGLE_APPLICATION_CREDENTIALS=' . WRITEPATH . 'ai-content-generate-454111-fb8513a8fd6f.json');

        // Instantiate the ImageAnnotatorClient
        $client = new ImageAnnotatorClient();

        // Read the image file
        $image = file_get_contents($imagePath);

       
        
        // Perform label detection to identify image content
        $response = $client->labelDetection($image);

        $labels = $response->getLabelAnnotations();

        // Store results
        $results = [];
        foreach ($labels as $label) {
            $description = $label->getDescription();
            // Convert encoding and filter any invalid characters
            $description = mb_convert_encoding($description, 'UTF-8', 'auto');
            $description = preg_replace('/[\x00-\x1F\x7F]/u', '', $description);
            $results[] = $description;
        }

        // Optionally close the client
        $client->close();

        // Return results as JSON
        return json_encode($results, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_IGNORE);
    }
    protected function generateAnalyzeImagContent($keywords){

        $prompt = "Analyze these keywords extracted from an image: " . implode(", ", $keywords) . ".
        Suggest:
        - A blog topic
        - A social media caption
        - An SEO-friendly description";

        $data = [
            'model' => OPENAI_MODEL,
            'prompt' => $prompt,
            'max_tokens' => 200,  // Adjust max tokens for longer responses
            'temperature' => 0.8
        ];
        $response = $this->openAPICallCurl('POST', $data);
        $resposeData = [];
        $resposeData['status'] = false;
        if($response['error']){
            $resposeData['status'] = false;
            $resposeData['message'] = $response['error']['message'] ?? [];
            $resposeData['content'] = '';
           
        }else{
            $resposeData['status'] = true;
            $resposeData['message'] = "success";
            $resposeData['content'] = ($response['choices'][0]['text']) ? trim($response['choices'][0]['text']) : '';
        }
        return $resposeData;
    }

    

    
    
}
