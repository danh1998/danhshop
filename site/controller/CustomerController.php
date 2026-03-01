<?php

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class CustomerController
{
    // hiển thị thông tin tài khoản
    function show()
    {
        $email = $_SESSION['email'];
        $customerRepository = new CustomerRepository();
        $customer = $customerRepository->findEmail($email);
        require ABSPATH_SITE . 'view/customer/show.php';
    }

    function updateInfo()
    {
        $email = $_SESSION['email'];
        $customerRepository = new CustomerRepository();
        $customer = $customerRepository->findEmail($email);

        // cập nhật thông ti vào đối tượng  customer
        $name = $_POST['fullname'];
        $mobile = $_POST['mobile'];

        $customer->setName($name);
        $customer->setMobile($mobile);

        // Kiểm tra người dùng có nhu cầu đổi mật khẩu không
        $current_password = $_POST['current_password'];
        $password = $_POST['password'];
        if ($current_password && $password) {
            // Người dùng thật sự có nhu cầu đổi mật khẩu
            // Kiểm tra mật khẩu hiện tại đúng không
            if (!password_verify($current_password, $customer->getPassword())) {
                $_SESSION['error'] = 'Error: Mật khẩu hiện tại không đúng.';
                // về lại trang thông tin tài khoản
                header('location: /index.php?c=customer&a=show');
                exit;
            }

            // Mật khẩu hiện tại đã đúng
            // 123456aA@1 => $2y$10$Mni83IZLHgbkFiHUgSwn.OAHmSWiVkGUuHEqIoYZT5JHXaEK7qDsm
            $new_password_hash = password_hash($password, PASSWORD_BCRYPT);
            $customer->setPassword($new_password_hash);
        }

        // update đối tượn customer xuống database
        if (!$customerRepository->update($customer)) {
            $_SESSION['error'] = $customerRepository->getError();
            // về lại trang thông tin tài khoản
            header('location: /index.php?c=customer&a=show');
            exit;
        }

        // cập nhật session name
        $_SESSION['name'] = $name;
        $_SESSION['success'] = 'Đã cập nhật thông tin tài khoản thành công';
        // về lại trang thông tin tài khoản
        header('location: /index.php?c=customer&a=show');
        exit;
    }

    // hiển thị địa chỉ giao hàng mặc định
    function shippingDefault()
    {
        $email = $_SESSION['email'];
        $customerRepository = new CustomerRepository();
        $customer = $customerRepository->findEmail($email);
        require ABSPATH_SITE . 'layout/variable_address.php';
        require ABSPATH_SITE . 'view/customer/shippingDefault.php';
    }

    function updateShippingDefault()
    {
        $email = $_SESSION['email'];
        $customerRepository = new CustomerRepository();
        $customer = $customerRepository->findEmail($email);
        $customer->setShippingName($_POST['fullname']);
        $customer->setShippingMobile($_POST['mobile']);
        $customer->setWardId($_POST['ward']);
        $customer->setHousenumberStreet($_POST['address']);

        // update đối tượn customer xuống database
        if (!$customerRepository->update($customer)) {
            $_SESSION['error'] = $customerRepository->getError();
            // về lại trang thông tin tài khoản
            header('location: /index.php?c=customer&a=shippingDefault');
            exit;
        }

        // cập nhật session name
        $_SESSION['success'] = 'Đã cập nhật địa chỉ giao hàng mặc định thành công';
        // về lại trang thông tin tài khoản
        header('location: /index.php?c=customer&a=shippingDefault');
        exit;
    }

    // hiển thị danh sách đơn hàng
    function orders()
    {
        // Lấy thông tin của khách hàng
        $email = $_SESSION['email'];
        $customerRepository = new CustomerRepository();
        $customer = $customerRepository->findEmail($email);

        // Lấy orders của khách hàng login
        $customer_id = $customer->getId();
        $orderRepository = new OrderRepository();
        $orders = $orderRepository->getByCustomerId($customer_id);
        require ABSPATH_SITE . 'view/customer/orders.php';
    }

    // hiển thị trang chi tiết  đơn hàng
    function orderDetail()
    {
        $id = $_GET['id'];
        $orderRepository = new OrderRepository();
        $order = $orderRepository->find($id);
        require ABSPATH_SITE . 'view/customer/orderDetail.php';
    }

    function notExistingEmail()
    {
        // true: không lỗi
        $email = $_GET['email'];
        $customerRepository = new CustomerRepository();
        $customer = $customerRepository->findEmail($email);
        if (empty($customer)) {
            echo 'true';
            exit;
        }
        echo 'false';
    }

    function register()
    {
        // Verify google recaptcha
        $secret = GOOGLE_RECAPTCHA_SECRET;
        $recaptcha = new \ReCaptcha\ReCaptcha($secret);
        $hostname = get_host_name();
        $remoteIp = '127.0.0.1'; //thường là vậy
        $gRecaptchaResponse = $_POST['g-recaptcha-response'];
        $resp = $recaptcha->setExpectedHostname($hostname)
            ->verify($gRecaptchaResponse, $remoteIp);
        if (!$resp->isSuccess()) {
            $errors = $resp->getErrorCodes();
            $_SESSION['error'] = implode('<br>', $errors);
            // về lại trang trang chủ
            header('location: /');
            exit;
        }

        // Tạo account
        $customerRepository = new CustomerRepository();
        $data = [];
        $password = $_POST['password'];
        $data["name"] = $_POST['fullname'];
        $data["password"] = password_hash($password, PASSWORD_BCRYPT);
        $data["mobile"] = $_POST['mobile'];
        $data["email"] = $_POST['email'];
        $data["login_by"] = 'form';
        $data["shipping_name"] = $_POST['fullname'];
        $data["shipping_mobile"] = $_POST['mobile'];
        $data["is_active"] = 0;
        $data["housenumber_street"] = '';


        // lưu đối tượng customer xuống database
        if (!$customerRepository->save($data)) {
            $_SESSION['error'] = $customerRepository->getError();
            // về lại trang trang chủ
            header('location: /');
            exit;
        }

        // cập nhật session name
        $_SESSION['success'] = 'Đã tạo tài khoản thành công, vui lòng check email để kích hoạt tài khoản';

        // Gởi mail verify account
        $subject = 'Godashop - Active Account';
        $website = get_domain();
        $name = $data["name"];
        $to = $data["email"];

        $key = JWT_KEY;
        $payload = [
            'email' => $to,
        ];
        $jwt = JWT::encode($payload, $key, 'HS256');

        $token  = $jwt;
        $link = get_domain_site() . '?c=customer&a=active&token=' . $token;
        $content = "
        Xin chào $name, <br>
        Vui lòng click vào link bên dưới để kích hoạt tài khoản <br>
        <a href='$link'>Active Account</a> <br>
        -----------------------------<br>
        Được gởi từ trang web $website
        ";
        $emailService = new EmailService();
        $emailService->send($to, $subject, $content);

        // về lại trang trang chủ
        header('location: /');
        exit;
    }

    function active()
    {
        // set is_active lên 1
        $token = $_GET['token'];
        // giải mã
        $key = JWT_KEY;
        $jwt = $token;
        $decoded = JWT::decode($jwt, new Key($key, 'HS256'));
        $email = $decoded->email;
        $customerRepository = new CustomerRepository();
        $customer = $customerRepository->findEmail($email);
        $customer->setIsActive(1);

        // update đối tượn customer xuống database
        if (!$customerRepository->update($customer)) {
            $_SESSION['error'] = $customerRepository->getError();
            // về lại trang chủ
            header('location: /');
            exit;
        }

        // cập nhật session name
        $_SESSION['email'] = $email;
        $_SESSION['name'] = $customer->getName();
        // về lại trang thông tin tài khoản
        header('location: /index.php?c=customer&a=show');
        exit;
    }

    function test1()
    {
        // mã hóa
        $key = 'con gà ăn con giun';
        $payload = [
            'email' => 'abc@gmail.com',
        ];
        $jwt = JWT::encode($payload, $key, 'HS256');
        echo $jwt;
    }

    function test2()
    {
        // giải mã
        $key = 'con gà ăn con giun';
        $jwt = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJlbWFpbCI6ImFiY0BnbWFpbC5jb20ifQ.gF_WaEnjFFHsDuZk51y1GY54Xa4a0_tsez4pjyQTtHk';
        $decoded = JWT::decode($jwt, new Key($key, 'HS256'));
        print_r($decoded);
    }

    function forgotPassword()
    {
        $email = $_POST['email'];
        $customerRepository = new CustomerRepository();
        $customer = $customerRepository->findEmail($email);
        if (empty($customer)) {
            $_SESSION['error'] = "Email $email không tồn tại";
            header('location: /');
            exit;
        }

        // Gởi mail reset password
        $to = $_POST['email'];
        $subject = 'Godashop - Reset password';
        $name = $customer->getName();
        $website = get_domain();

        $key = JWT_KEY;
        $payload = [
            'email' => $to,
        ];
        $jwt = JWT::encode($payload, $key, 'HS256');

        $token  = $jwt;
        $link = get_domain_site() . '?c=customer&a=resetPassword&token=' . $token;
        $content = "
        Xin chào $name, <br>
        Vui lòng click vào link bên dưới để kích reset mật khẩu <br>
        <a href='$link'>ResetPassword</a> <br>
        -----------------------------<br>
        Được gởi từ trang web $website
        ";
        $emailService = new EmailService();
        $emailService->send($to, $subject, $content);

        // về lại trang trang chủ
        $_SESSION['success'] = 'Vui lòng check email để reset password';
        header('location: /');
        exit;
    }

    function resetPassword()
    {
        $token = $_GET['token'];
        require ABSPATH_SITE . 'view/customer/resetPassword.php';
    }

    function updatePassword()
    {
        $token = $_POST['token'];
        $key = JWT_KEY;
        $jwt = $token;
        $decoded = JWT::decode($jwt, new Key($key, 'HS256'));
        $email = $decoded->email;
        $customerRepository = new CustomerRepository();
        $customer = $customerRepository->findEmail($email);

        // Mã hóa mật khẩu
        $encode_password = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $customer->setPassword($encode_password);
        $customerRepository->update($customer);
        $_SESSION['success'] = 'Đã reset password thành công';
        header('location: /');
    }
}
