<?php

require_once '../vendor/autoload.php';

class Stripe
{
    private $apiKey;
    private $stripeService;

    private array $param = [
        'testmode' => 'on',
        'private_live_key' => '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',
        'public_live_key' => 'pk_live_51IvKIcApZHpZmYpSGd0wX4s033OMCllQFRXv2QGQC5DYbY2HawzqNYhx14b8syOhXuKE4ltDrmJMzej6oCuwGmhu001HfIfYNK',
        'private_test_key' => 'sk_test_51Iv0gOIZy4UgEr3aQ96MEW0ldusj7EC7z7uvhn17LUFBJ0mopLeOknkke2fT0dgcANNNA0BGYquVuIjTtnbZTOoF00veFAtT4g',
        'public_test_key' => 'pk_test_51Iv0gOIZy4UgEr3acWGF5H9K6lB5p6eO1MWvBvLO1Yp49Dc638UNSIXmUXlZdv03uLR1iIB2zH11S2MO7I7fcxAV00gqp3yUjS'
    ];

    /**
     * Stripe constructor.
     * @param $apiKey
     * @param $stripeService
     */
    public function __construct()
    {
        $this->stripeService = new \Stripe\Stripe();
        $this->stripeService->setVerifySslCerts(false);
        if ($this->$param['testmode'] == "on") {
            $this->stripeService->setApiKey($this->$param['private_live_key']);
        } else {
            $this->stripeService->setApiKey($this->$param['private_test_key']);
        }

    }

    /**
     * @throws \Stripe\Exception\ApiErrorException
     */
    public function addCustomerDetail($customerArray): \Stripe\Customer
    {
        return \Stripe\Customer::create($customerArray);
    }

    /**
     * @throws \Stripe\Exception\ApiErrorException
     */
    public function chargeAmountFromCard($cardDetails)
    {
        $customerDetailsAry = array(
            'email' => $cardDetails['email'],
            'source' => $cardDetails['token']
        );
        try {
            $customerResult = $this->addCustomerDetail($customerDetailsAry);
            $charge = new \Stripe\Charge();
            $cardDetailsAry = array(
                'customer' => $customerResult->id,
                'amount' => $cardDetails['amount'] * 100,
                'currency' => $cardDetails['currency_code'],
                'description' => $cardDetails['item_name'],
                'metadata' => array(
                    'order_id' => $cardDetails['item_number']
                )
            );
            $result = $charge->create($cardDetailsAry);
        } catch (\Stripe\Exception\ApiConnectionException | Exception $e) {
            return ['status' => 'false', 'message' => $e->getMessage()];
        }
    }

}