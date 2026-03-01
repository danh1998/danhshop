<?php
class AuthController
{
    function login()
    {
        $email = $_POST['email'];
        $password = $_POST['password'];

        // 1. Kiểm tra email này có tồn tại trong hệ thống không?
        $customerRepository = new CustomerRepository();
        $customer = $customerRepository->findEmail($email);
        if (!$customer) {
            $_SESSION['error'] = "Error: Không tồn tại email $email trong hệ thống. Vui lòng nhập email khác";
            // về trang chủ
            header('location: /');
            exit;
        }

        // 2. Kiểm tra mật khẩu có đúng không?
        // Tham số 1 là mật khẩu chưa mã hóa
        // Tham số 2 là mật khẩu đã mã hóa
        // password_verify trả về true nếu password đã mã hóa từ tham số thứ 1
        // ngược lại trả về false
        if (!password_verify($password, $customer->getPassword())) {
            $_SESSION['error'] = "Error: Sai mật khẩu, vui lòng nhập mật khẩu khác.";
            // về trang chủ
            header('location: /');
            exit;
        }

        // 3. Kiểm tra tài khoản đã được kích hoạt chưa
        if (!$customer->getIsActive()) {
            $_SESSION['error'] = "Error: Tài khoản chưa được kích hoạt. Vui lòng active account";
            // về trang chủ
            header('location: /');
            exit;
        }

        $_SESSION['email'] = $customer->getEmail();
        $_SESSION['name'] = $customer->getName();
        // về trang thông tin tài khoản
        header('location: /index.php?c=customer&a=show');
    }

    function logout()
    {
        // xóa hết session
        session_destroy();
        // về trang chủ
        header('location: /');
    }

    function loginGoogle()
    {
        try {
            $clientID = GOOGLE_CLIENT_ID;
            $clientSecret = GOOGLE_CLIENT_SECRET;
            $redirectUri = get_domain() . "/index.php?c=auth&a=loginGoogle";

            // create Client Request to access Google API
            $client = new Google_Client();
            $client->setClientId($clientID);
            $client->setClientSecret($clientSecret);
            $client->setRedirectUri($redirectUri);
            $client->addScope("email");
            $client->addScope("profile");

            if (isset($_GET['code'])) {
                $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

                $client->setAccessToken($token['access_token']);

                // get profile info
                $google_oauth = new Google_Service_Oauth2($client);
                $google_account_info = $google_oauth->userinfo->get();
                $email =  $google_account_info->email;
                $name =  $google_account_info->name;
                $this->createCustomerBySocial($email, $name, "google");
                $this->setupLoginEnv($email, $name);
                header("location: index.php");
            }
        } catch (Exception $e) {
            echo $e->getMessage();
        }
    }

    function createCustomerBySocial($email, $name, $type)
    {
        $customerRepository = new CustomerRepository();
        $customer = $customerRepository->findEmail($email);

        if (empty($customer)) {
            //create new customer
            $data = array(
                "name" => $name,
                "mobile" => "",
                "password" => "",
                "email" => $email,
                "shipping_name" => $name,
                "shipping_mobile" => "",
                "ward_id" => null,
                "housenumber_street" => null,
                "login_by" => $type,
                "is_active" => 1
            );
            $customerRepository->save($data);
        }
    }

    function setupLoginEnv($email, $name, $remember_me = null)
    {
        $_SESSION["email"] = $email;
        $_SESSION["name"] = $name;
    }
}
