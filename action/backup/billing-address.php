<?php
session_start();
include_once '../include/class-library.php';
include_once '../include/init.php';
$obj = new CustomFunctions();
$dbobj = new ConnectDb();

if ($obj->is_ajax()) {



    $count_cart = $obj->countProduct();

    $user_id = $_SESSION['user_id'];
    $customer_id = $_SESSION['customer_id'];
    $user_key = $_SESSION['key'];
    $json = json_decode(file_get_contents("php://input"));
    $action = $json->action; //update_detail

    switch ($action) {
        case "update_detail":

            $bill_address = htmlspecialchars($json->bill_address, ENT_QUOTES, 'UTF-8');
            $active_address = htmlspecialchars($json->active_address, ENT_QUOTES, 'UTF-8');
            $submit_val = htmlspecialchars($json->submit_val, ENT_QUOTES, 'UTF-8');
            $site_id = intval($json->site_id);
            $billing_address = htmlspecialchars($json->billing_address, ENT_QUOTES, 'UTF-8');
            $user_prefix = htmlspecialchars($json->user_prefix, ENT_QUOTES, 'UTF-8');
            $user_fname = htmlspecialchars($json->user_fname, ENT_QUOTES, 'UTF-8');
            $user_lname = htmlspecialchars($json->user_lname, ENT_QUOTES, 'UTF-8');
            $post_code = htmlspecialchars($json->post_code, ENT_QUOTES, 'UTF-8');
            $primary_address = htmlspecialchars($json->primary_address, ENT_QUOTES, 'UTF-8');
            $secondary_address = htmlspecialchars($json->secondary_address, ENT_QUOTES, 'UTF-8');
            $user_city = htmlspecialchars($json->user_city, ENT_QUOTES, 'UTF-8');
            $user_country = htmlspecialchars($json->user_country, ENT_QUOTES, 'UTF-8');
            $user_pcode = htmlspecialchars($json->user_pcode, ENT_QUOTES, 'UTF-8');
            $user_phone = htmlspecialchars($json->user_phone, ENT_QUOTES, 'UTF-8');
            $user_emailid = filter_var($json->user_emailid, FILTER_VALIDATE_EMAIL);

            $addressID = $obj->DecryptClientId($active_address);

            $update_args = array( 'user_prefix' => $user_prefix, 'user_first_name' => $user_fname, 'user_last_name' => $user_lname, 'user_postcode' => $post_code, 'primary_address' => $primary_address,
                'secondary_address' => $secondary_address, 'user_city' => $user_city, 'user_country' => $user_country, 'user_pcode' => $user_pcode, 'user_phone' => $user_phone, 'user_emailid' => $user_emailid,
            );


            if(isset($json->default_address)){
                if($json->default_address == 1){
                    $change_staus = array('default_address' => 0);
                    $con = array('user_id' => $user_id);
                    $changeStmt = $dbobj->update_record('op2mro9899_customers_billing_address', $change_staus, $con);
                    if($changeStmt){
                        $update_args['default_address'] = 1;
                    }
                }
            }

            $condition = array('id' => $addressID);
            $updateStmt = $dbobj->update_record('op2mro9899_customers_billing_address', $update_args, $condition);
            if($updateStmt['status'] = 'true'){
                if($count_cart == 0){
                    echo json_encode(array('status' => 'true', 'cart_val' => 'null', 'message' => '<font face="verdana" color="green">Record has been updated successfully</font>'));
                }else{
                    echo json_encode(array('status' => 'true', 'cart_val' => 'true', 'message' => 'review'));
                }
            }else{
                echo json_encode(array('status' => 'false', 'message' => '<font face="verdana" color="red">Something went wrong please try again later</font>'));
            }

            break;

        case "change_pass":

            $siteid = $json->siteid;
            $email_id = $json->email_id;
            $user_password = hash('sha256', $json->user_password);
            $array_args = array('user_email' => $email_id, 'user_password' => $user_password, 'site_id' => SITE_ID);
            $condition = array('id' => $user_id);
            $upStmt = $dbobj->update_record('op2mro9899_customers_login', $array_args, $condition);
            if($upStmt['status'] == 'true'){
                echo json_encode(array('status' => 'true', 'message' => '<font face="verdana" color="green">Password change successfully</font>'));
            }else{
                echo json_encode(array('status' => 'false', 'message' => '<font face="verdana" color="red">Something went wrong please try again later</font>'));
            }
            break;


    }



}




