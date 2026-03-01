<?php
class PolicyController
{
    // chính sách thanh toán
    function payment()
    {
        require ABSPATH_SITE . 'view/policy/payment.php';
    }

    // chính sách đổi trả
    function return()
    {
        require ABSPATH_SITE . 'view/policy/return.php';
    }

    // chính sách giao hàng
    function delivery()
    {
        require ABSPATH_SITE . 'view/policy/delivery.php';
    }
}