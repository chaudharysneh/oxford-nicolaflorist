<?php
require_once '../vendor/autoload.php';
require_once '../include/class-library.php';
require_once '../include/init.php';
require_once '../include/Bookings.php';

$dbObj = new ConnectDb();
$customObj = new CustomFunctions();
$paymentObj = new Bookings();

session_start();
$param = [
    'testmode' => 'on',
    'private_live_key' => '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',
    'public_live_key' => 'pk_live_51IvKAADllx0HGHrIRylFwn3DZd1ZEViT8nqXAEcB3YuBnm2sZGWB14TIcl9bAlNK4tlKh2MhOgf2cmioMliIa5Bc00dQv6S7OY',
    'private_test_key' => 'sk_test_51IvKAADllx0HGHrI8FfAlAo8jqksnRlcJwcK0q2dbtugI4pmI5sDaK9jK7p1kwnKwf3tC8RPysGbA7dmCt6Onxgg00Cq4aZUNy',
    'public_test_key' => 'pk_test_51IvKAADllx0HGHrIZn7DARDNCmYg77nmGDv4lQaEyJoR6wkRT3MM5E0bAcJrTGKoMFlPrZTtEFGq0xBXT9D80Kjr00PkaUPOqp'
];

// if($_POST['test']){
//     $param = [
//         'testmode' => 'off',
//         'private_test_key' => 'sk_test_51Mp3sVH3z9jiRVAKpEBmLnv4ViybTFSivSCwsFCCPwNGqr8pWR9N4RgkREecSRKQ0ra3TPYgIGEYJg84ojKQShKy00Xb7XDIIy',
//         'public_test_key' => 'pk_test_51Mp3sVH3z9jiRVAKUVXj8vvJW5kM0zV6QXlxZeluYV00wTbxRhsTa9Qe5RCiHTVTEJDqtckmVE1GwLkDkNUeVkZZ004BvHvhbr',
//     ];
// }



if ($customObj->is_ajax()) {

    $Browser = new foroco\BrowserDetection();
    $useragent = $_SERVER['HTTP_USER_AGENT'];
    $deviceInfo = $Browser->getAll($useragent, 'JSON');

    $resp = ['status' => 'fail', 'message' => 'OOPS!!! Something went wrong.'];
    $errors = [];
    $payment_type = $_POST['payment_type'];
    $token = $_POST['token']['id'];
    if (empty($_POST['orderid'])) {
        echo json_encode($resp);
        die;
    }
    if (empty($token)) {
        echo json_encode($resp);
        die;
    }
    // print_r($_POST['orderid']);
    $orderid = $customObj->DecryptClientId($_POST['orderid']);
    // print_r($orderid);die;
    
    //$amount = (int)$_POST['amount'];
    $amount = number_format($_POST['amount'], 2);
    if (empty($payment_type)) {
        $errors['message'] = 'Please select payment type';
    }
    if (empty($token)) {
        $errors['message'] = 'Stripe token is missing.';
    }
    if (empty($amount)) {
        $errors['message'] = 'Amount is missing';
    }

    if (!empty($errors)) {
        echo json_encode(['statUS' => 'fail', 'message' => $errors]);
        die;
    }

    $log_args = [
        "error_message" => empty($_POST) ? "POST data empty" : "Post Data Found",
        "error_code" => "Charge Page",
        "shop_id" => SITE_ID,
        "user_id" => $_SESSION['user_id'] ?? 0,
        "order_id" => $orderid,
        "delivery_address" => empty($_POST) ? "NOT Found" : json_encode($_POST),
        "product_infio" => json_encode($_POST ?? "not found"),
        "device_type" => $deviceInfo
    ];
    $dbObj->errorLogInfo($log_args);

    if ($param['testmode'] == 'on') {
        \Stripe\Stripe::setApiKey($param['private_live_key']);
    } else {
        \Stripe\Stripe::setApiKey($param['private_test_key']);
    }

    try {
        $charge = \Stripe\Charge::create(
            [
                'amount' => $amount * 100,
                'currency' => 'GBP',
                'source' => $token,
                'description' => $_SESSION['default_email'],
                'metadata' => [
                    'order_id' => $orderid
                ]
            ]
        );
        if ($charge->status == 'succeeded') {
            $item_name = 'Flowers';
            $item_number = $orderid;
            $payment_status = 'Paid';
            $payment_date = date("Y-m-d");
            $receiver_email = 'NULL';
            $payer_email = 'NULL';
            $txn_id = $charge->source->id;;
            $payment_amount = $amount;
            $payment_type = $charge->balance_transaction;
            $payment_currency = $charge->currency ?? 'GBP';
            $updatePaymentStatus = $paymentObj->updatePaymentStatus($payment_status, $txn_id, $payment_type, $payer_email, $payment_date, $item_number);
            if ($updatePaymentStatus) {
                unset($_SESSION["cart"]["products"]);
                unset($_SESSION["cart"]["gift"]);
                unset($_SESSION['c_code']);
                echo json_encode(['status' => 'true', 'message' => 'Your payment has been done successfully.',
                    "order_id" => $item_number, "total_amount" => $payment_amount, "currency" => $payment_currency]);
                die();
                //$paymentObj->mailTemplate($item_number, $payment_amount, $payment_currency);
            }
        } else {
            $charge_args = [
                "error_message" => empty($charge) ? "data empty" : "Post Data Found",
                "error_code" => "Payment Rsponses",
                "shop_id" => SITE_ID,
                "user_id" => $_SESSION['user_id'] ?? 0,
                "order_id" => $orderid,
                "delivery_address" => empty($charge) ? "NOT Found" : json_encode($charge),
                "product_infio" => json_encode($charge ?? "not found"),
                "device_type" => $deviceInfo
            ];
            $dbObj->errorLogInfo($charge_args);
            $dbObj->rollbackOrder($orderid);
            echo json_encode($resp);
        }

    } catch (\Stripe\Exception\ApiErrorException | Exception $e) {
        $charge_args = [
            "error_message" => $e->getMessage(),
            "error_code" => $e->getCode(),
            "error_file" => $e->getFile(),
            "shop_id" => SITE_ID,
            "user_id" => $_SESSION['user_id'] ?? 0,
            "order_id" => $orderid,
            "delivery_address" => "Exception Found",
            "product_infio" => "Exception",
            "device_type" => $deviceInfo
        ];
        $dbObj->errorLogInfo($charge_args);

        $dbObj->rollbackOrder($orderid);
        echo json_encode(['status' => 'fail', 'message' => $e->getMessage()]);
        die;
    }
}