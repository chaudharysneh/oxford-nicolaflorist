<?php include_once 'header.php'; ?>


<br/><br/>
<section>
    <?php
    require_once './include/Bookings.php';
    $dbobj = new ConnectDb();
    $custObj = new CustomFunctions();
    $paymentObj = new Bookings();

    $item_number = $_REQUEST["order_id"];
    $payment_amount = $_REQUEST["total_amount"];
    $payment_currency = $_REQUEST["currency"];
    $paymentObj->mailTemplate($item_number, $payment_amount, $payment_currency);

    unset($_SESSION["cart"]["products"]);
    unset($_SESSION["cart"]["gift"]);
    unset($_SESSION['c_code']);
    ?>
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-12">
                <div class="aboutSec text-center">
                    <div class="aboutContent">
                        <span style="font-size:24px; font-weight:bold">Thank you for your order..</span>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>
<?php include_once 'footer.php'; ?>
