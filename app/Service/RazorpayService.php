<?php

namespace App\Service;

use Razorpay\Api\Api as RazorpayAPI;
use Exception;

/**
 * This MailService class for manage globally -
 * mail service in application.
 *---------------------------------------------------------------- */
class RazorpayService
{
    /**
     * @var configData - configData
     */
    protected $configData;

    /**
     * @var configItem - configItem
     */
    protected $configItem;

    /**
     * @var Razorpay - Razorpay Service
     */
    protected $razorpayAPI;

    /**
     * Constructor.
     *
     *-----------------------------------------------------------------------*/
    public function __construct()
    {
        $this->configData = configItem();

        //collect razorpay data in config array
        $configItem = getArrayItem($this->configData, 'payments.gateway_configuration.razorpay', []);

        //check test mode or product mode set razorpaykeyId or razorpaySecretkey,
        if (!empty($configItem)) {
            if ($configItem['testMode'] == true) {
                $razorpaykeyId = $configItem['razorpayTestingkeyId'];
                $razorpaySecretkey = $configItem['razorpayTestingSecretkey'];
            } else {
                $razorpaykeyId = $configItem['razorpayLivekeyId'];
                $razorpaySecretkey = $configItem['razorpayLiveSecretkey'];
            }

            //create razorpay Api Key object for capture payment request using this parameters
            $this->razorpayAPI = new RazorpayAPI($razorpaykeyId, $razorpaySecretkey);
        }
    }

    /** The client with the test or live keys of the payment page. */
    public function api()
    {
        return $this->razorpayAPI;
    }

    /**

     * @param  string $ordderData - Order ID
     * @param  string -$stripeToken - Stripe Token

     * request to Stripe checkout
     *---------------------------------------------------------------- */
    public function processRazorpayRequest($request)
    {
        $razorpayData = [];
        //capture payment request data in try catch block
        try {
            // fetch a payment data using razorpay Payment Id
            $payment  = $this->razorpayAPI->payment->fetch($request['razorpayPaymentId']);

            // Take the money only when it covers the amount due; the browser does not decide the amount
            $due = \App\Models\UserModel\Payment::where('paymentStatus', 'pending')->find((int) ($request['pay_id'] ?? 0));
            if (!$due || (int) $payment->amount < (int) round((float) $due->amount * 100)) {
                throw new Exception('The payment does not match the amount due.');
            }

            // Captures a payment request (Razorpay may have captured it already)
            $paymentRecieved = $payment->status === 'captured' ? $payment : $payment->capture(array('amount' => (int) $payment->amount));

            //return payment request array
            // return $paymentRecieved;

            return (array) $paymentRecieved;
        } catch (Exception $e) {
            //if payment failed set failed message
            $errorMessage['message'] = 'failed';

            //set error message if payment failed
            $errorMessage['errorMessage'] = $e->getMessage();

            //return error message array
            return (array) $errorMessage;
        }
    }
}
