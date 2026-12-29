<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserModel\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\UserModel\UserWallet;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Session\Session;

// for payment Response
use App\Components\Payment\CoingateResponse;
use App\Components\Payment\PaytmResponse;
use App\Components\Payment\PaystackResponse;
use App\Components\Payment\StripeResponse;
use App\Components\Payment\RazorpayResponse;
use App\Components\Payment\InstamojoResponse;
use App\Components\Payment\IyzicoResponse;
use App\Components\Payment\PaypalIpnResponse;
use App\Components\Payment\MercadopagoResponse;
use App\Components\Payment\PayUmoneyResponse;
use App\Components\Payment\MollieResponse;
use App\Components\Payment\RavepayResponse;
use App\Components\Payment\PagseguroResponse;
// use App\Models\Course;
// use App\Models\CourseOrder;
use App\Models\UserModel\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{

   public function payment(Request $req)
   {
      $user = Payment::where('payment.id',$req->payid)
      ->join('users','users.id','payment.userId')
      ->select('payment.*','payment.amount as rechargeAmount', 'users.id as userId','users.name','users.email','users.contactNo', 'users.countryCode')
      ->orderBy('payment.id','DESC')
      ->where('payment.paymentStatus','pending')
      ->first();

      // dd($user->countryCode == "+91" ? $user->rechargeAmount : $user->rechargeAmount/$user->inr_usd_conversion_rate);
      // Session::put('payid',$req->payid);
      // Using the Session facade to set a session variable
      $session = new Session();
      $session->set('pay_id',$req->payid);
      Log::info("Payment process initiated", ['pay_id' => $req->payid, 'userId' => $user->userId ?? 'unknown']);



      if($user){

         return view('payment.payment',compact('user'));
      }else{
         dd("Invalid Payment Id");
      }

   }

   public function paymentprocess()
   {

    return view('payment.payment-process');
   }


   public function paymentsresponse(Request $request)
   {

      $requestData = $_REQUEST;
      $payload = @file_get_contents('php://input');
      Log::info("Payment callback received (paymentsresponse)", ['requestData' => $requestData, 'payload' => $payload]);

      // Get Config Data
      $configData = configItem();


      if (isset($requestData['payment_source']) && $requestData['payment_source']=='payu'){
         $requestData['order_id']=$requestData['txnid'];
         $payUmoneyResponse = new PayUmoneyResponse();
         $payUmoneyResponseData = $payUmoneyResponse->getPayUmoneyPaymentResponse($requestData);

         [$requestData['udf5'],$pay_id] = explode('`',$requestData['udf5']);
         // dd($payUmoneyResponseData);
        $session = new Session();
        $session->set('pay_id',$pay_id);

         if ($payUmoneyResponseData['status'] == 'success') {
            $paymentResponseData = [
                  'status'    => true,
                  'order_id'  => $payUmoneyResponseData['raw_Data'],
                  'rawData'   => $payUmoneyResponseData['raw_Data'],
                  'data'      => $this->preparePaymentData($payUmoneyResponseData['order_id'], $payUmoneyResponseData['amount'], $payUmoneyResponseData['txn_id'], 'payumoney')
            ];
         } elseif ($payUmoneyResponseData['status'] == 'failed') {
            $paymentResponseData = [
                  'status'    => false,
                  'order_id'  => '',
                  'rawData'   => $payUmoneyResponseData['raw_Data'],
                  'data'      => $this->preparePaymentData($payUmoneyResponseData['order_id'], $payUmoneyResponseData['amount'], $payUmoneyResponseData['txn_id'], 'payumoney')
            ];
         }

         return redirect()->to($this->payment_Response($paymentResponseData));
      }

      // Get Request Data when payment success or failed
      // $requestData = $_REQUEST;
      // $payload = @file_get_contents('php://input');
      if (isset($requestData['paymentOption']) && $requestData['paymentOption'] == 'phonepe') {
         // dd($requestData,$_POST);
         $session = new Session();
         $session->set('pay_id', $requestData['pay_id']);
         $session->set('token', $requestData['logtoken']);

         // Get PhonePe credentials from database
         $phonepeMerchantId = DB::table('systemflag')
             ->where('name', 'phonepeMerchantId')
             ->select('value')
             ->first();

         $phonepeClientId = DB::table('systemflag')
             ->where('name', 'phonepeMerchantUserId')
             ->select('value')
             ->first();

         $phonepeClientSecret = DB::table('systemflag')
             ->where('name', 'phonepeSaltKey')
             ->select('value')
             ->first();

            $clientId = $phonepeClientId->value; // Your client ID
         $clientSecret = $phonepeClientSecret->value;
         $merchantId = $phonepeMerchantId->value;

         // Step 1: Get Access Token
         $authUrl = "https://api.phonepe.com/apis/identity-manager/v1/oauth/token"; // Sandbox: https://api-preprod.phonepe.com/apis/pg-sandbox/v1/oauth/token

         $authResponse = Http::asForm()->withHeaders([
             'Accept' => 'application/json'
         ])->post($authUrl, [
             'client_id' => $clientId,
             'client_secret' => $clientSecret,
             'grant_type' => 'client_credentials',
             'client_version' => '1'
         ]);

         if (!$authResponse->successful()) {
             $errorResponse = $authResponse->json();
             error_log("PhonePe Auth Error: " . json_encode($errorResponse));
             echo "Failed to authenticate with PhonePe. Error: " . ($errorResponse['message'] ?? 'Unknown error');
             return;
         }

         $authData = $authResponse->json();
         $accessToken = $authData['access_token'] ?? null;

         if (!$accessToken) {
             echo "Failed to get access token from PhonePe";
             return;
         }

         // Step 2: Check Payment Status using V2 Checkout API
         $orderId = $session->get('phonepe_merchant_order_id');


         if (!$orderId) {
             echo "No transaction ID provided";
             return;
         }

         // PhonePe V2 Status Check URL
         $phonePeStatusUrl = "https://api.phonepe.com/apis/pg/checkout/v2/order/{$orderId}/status";
         // Sandbox: https://api-preprod.phonepe.com/apis/pg-sandbox/checkout/v2/order/{$orderId}/status?details=false

         $statusResponse = Http::withHeaders([
             'Content-Type' => 'application/json',
             'Accept' => 'application/json',
             'Authorization' => 'O-Bearer ' . $accessToken
         ])->get($phonePeStatusUrl);
    //   dd($statusResponse->json());
         if ($statusResponse->successful()) {
             $api_response = $statusResponse->json();

             // Check payment status - response structure may vary in V2
             if (isset($api_response['state']) && $api_response['state'] == 'COMPLETED') {

                //  dd($api_response);
                 $paymentResponseData = [
                     'status' => true,
                      'data' => $this->preparePaymentData(
                          $api_response['orderId'] ?? $orderId,
                          ($api_response['amount'] ?? 0) / 100,
                          $api_response['paymentDetails'][0]['transactionId'] ?? $orderId,
                          'phonepe',
                          $requestData['pay_id'] ?? 0
                      )
                 ];

                 return redirect()->to($this->payment_Response($paymentResponseData));
             } else {
                 // Handle pending/failed transactions
                 $status = $api_response['state'] ?? 'UNKNOWN';

                 $paymentResponseData = [
                  'status'   => false,
                  'rawData'   => $requestData,
                  'data'     => $this->preparePaymentData( $api_response['orderId'], ($api_response['amount'] ?? 0) / 100, $api_response['paymentDetails'][0]['transactionId'], 'phonepe', $requestData['pay_id'] ?? 0)
                  ];
               return redirect()->to($this->payment_Response($paymentResponseData));
             }
         } else {
             $errorMsg = $statusResponse->body();
             error_log("PhonePe Status Check Error: " . $errorMsg);
             echo "Failed to check payment status. Status: " . $statusResponse->status();
         }
     }




      if ($requestData['paymentOption'] == 'coingate') {
         if ($requestData['status'] == 'success') {
            // Create payment success response data.
            $paymentResponseData = [
                  'status'   => true
            ];
            // Send data to payment response.
            return redirect()->to($this->payment_Response($paymentResponseData));
         } else if ($requestData['status'] == 'cancel') {
            // Create payment failed response data.
            $paymentResponseData = [
                  'status'   => false
            ];
            // Send data to payment response function
            return redirect()->to($this->payment_Response($paymentResponseData));
         }
      } else if ($requestData['paymentOption'] == 'coingate' && !empty($payload)) {

         if (isset($payload['status']) && $payload['status'] == 'paid') {
            // Then create a data for success paypal data
            $paymentResponseData = [
                  'status'    => true,
                  'rawData'   => (array) $payload,
                  'data'     => $this->preparePaymentData($payload['order_id'], $payload['price_amount'], $payload['id'], 'coingate', $requestData['pay_id'] ?? 0)
            ];
            // Send data to payment response function for further process
            return redirect()->to($this->payment_Response($paymentResponseData));

         }else{
            $paymentResponseData = [
                  'status'    => $payload['status'],
                  'rawData'   => (array) $payload,
                  'data'     => $this->preparePaymentData($payload['order_id'], $payload['price_amount'], $payload['id'], 'coingate', $requestData['pay_id'] ?? 0)
            ];
            // Send data to payment response function for further process
            return redirect()->to($this->payment_Response($paymentResponseData));
         }
      }



      // Check payment Method is paytm
      if ($requestData['paymentOption'] == 'paytm') {
         // Get Payment Response instance
         $paytmResponse  = new PaytmResponse();

         // Fetch payment data using payment response instance
         $paytmData = $paytmResponse->getPaytmPaymentData($requestData);

         // Check if payment status is success
         if ($paytmData['STATUS'] == 'TXN_SUCCESS') {
            // Create payment success response data.
            $paymentResponseData = [
                  'status'   => true,
                  'rawData'  => $paytmData,
                  'data'     => $this->preparePaymentData($paytmData['ORDERID'], $paytmData['TXNAMOUNT'], $paytmData['TXNID'], 'paytm', $requestData['pay_id'] ?? 0)
            ];
            // Send data to payment response.
            return redirect()->to($this->payment_Response($paymentResponseData));
         } else {
            // Create payment failed response data.
            $paymentResponseData = [
                  'status'   => false,
                  'rawData'  => $paytmData,
                  'data'     => $this->preparePaymentData($paytmData['ORDERID'], $paytmData['TXNAMOUNT'], $paytmData['TXNID'], 'paytm', $requestData['pay_id'] ?? 0)
            ];
            // Send data to payment response function
            return redirect()->to($this->payment_Response($paymentResponseData));
         }
         // Check payment method is instamojo
      } elseif ($requestData['paymentOption'] == 'instamojo') {
         // Check if payment successfully procced
         if ($requestData['payment_status'] == "Credit") {
            // Get Instance of instamojo response service
            $instamojoResponse  = new InstamojoResponse();

            // fetch payment data from instamojo response instance
            $instamojoData = $instamojoResponse->getInstamojoPaymentData($requestData);

            // Prepare data for payment response
            $paymentResponseData = [
                  'status'   => true,
                  'rawData'  => $instamojoData,
                  'data'     => $this->preparePaymentData($requestData['orderId'], $instamojoData['amount'], $instamojoData['payment_id'], 'instamojo', $requestData['pay_id'] ?? 0)
            ];
            // Send data to payment response
            return redirect()->to($this->payment_Response($paymentResponseData));
            // Check if payment failed then send failed response
         } else {
            // Prepare data for failed response data
            $paymentResponseData = [
                  'status'   => false,
                  'rawData'  => $requestData,
                  'data'     => $this->preparePaymentData($requestData['orderId'], $instamojoData['amount'], null, 'instamojo', $requestData['pay_id'] ?? 0)
            ];
            // Send data to payment response function
            return redirect()->to($this->payment_Response($paymentResponseData));
         }

         // Check if payment method is iyzico.
      } elseif ($requestData['paymentOption'] == 'iyzico') {
         // Check if payment status is success for iyzico.
         if ($requestData['status'] == 'success') {
            // Get iyzico response.
            $iyzicoResponse  = new IyzicoResponse();

            // fetch payment data using iyzico response instance.
            $iyzicoData = $iyzicoResponse->getIyzicoPaymentData($requestData);
            $rawResult = json_decode($iyzicoData->getRawResult(), true);

            // Check if iyzico payment data is success
            // Then create a array for success data
            if ($iyzicoData->getStatus() == 'success') {
                  $paymentResponseData = [
                     'status'   => true,
                     'rawData'  => (array) $iyzicoData,
                     'data'     => $this->preparePaymentData($requestData['orderId'], $rawResult['price'], $rawResult['conversationId'], 'iyzico', $requestData['pay_id'] ?? 0)
                  ];
                  // Send data to payment response
                  return redirect()->to($this->payment_Response($paymentResponseData));
                  // If payment failed then create data for failed
            } else {
                  // Prepare failed payment data
                  $paymentResponseData = [
                     'status'   => false,
                     'rawData'  => (array) $iyzicoData,
                     'data'     => $this->preparePaymentData($requestData['orderId'], $rawResult['price'], $rawResult['conversationId'], 'iyzico', $requestData['pay_id'] ?? 0)
                  ];
                  // Send data to payment response
                  return redirect()->to($this->payment_Response($paymentResponseData));
            }
            // Check before 3d payment process payment failed
         } else {
            // Prepare failed payment data
            $paymentResponseData = [
                  'status'   => false,
                  'rawData'  => $requestData,
                  'data'     => $this->preparePaymentData($requestData['orderId'], $rawResult['price'], null, 'iyzico', $requestData['pay_id'] ?? 0)
            ];
            // Send data to process response
            return redirect()->to($this->payment_Response($paymentResponseData));
         }

         // Check Paypal payment process
      }  elseif ($requestData['paymentOption'] == 'paypal') {



        //   dd($request->all());

        //  // Get instance of paypal
        //  $paypalIpnResponse  = new PaypalIpnResponse();

        //  // fetch paypal payment data
        //  $paypalIpnData = $paypalIpnResponse->getPaypalPaymentData();
        //  $rawData = json_decode($paypalIpnData, true);


          if (!isset($requestData['payment_status'])) {
              return redirect()->route("front.home");
          }

        $rawData = $requestData;

        $datapp = json_encode($rawData);
        if(isset($rawData['custom'])){
             $custom = json_decode($rawData['custom'],true);
        }


         // Note : IPN and redirects will come here
         // Check if payment status exist and it is success
         if (isset($requestData['payment_status']) and $requestData['payment_status'] == "Completed") {
            // Then create a data for success paypal data
            $paymentResponseData = [
                  'status'    => true,
                  'rawData'   => (array) $datapp,
                  'data'     => $this->preparePaymentData($rawData['invoice'], $rawData['payment_gross'], $rawData['txn_id'], 'paypal',$custom['pay_id'] ?? 0)
            ];

            // Send data to payment response function for further process
            return redirect()->to($this->payment_Response($paymentResponseData));
            // Check if payment not successful
         } else {
            // Prepare payment failed data
            $paymentResponseData = [
                  'status'   => false,
                  'rawData'  => [],
                  'data'     => $this->preparePaymentData($rawData['invoice'], $rawData['payment_gross'], null, 'paypal',$custom['pay_id'] ?? 0)
            ];
            // Send data to payment response function for further process
            return redirect()->to($this->payment_Response($paymentResponseData));
         }

         // Check Paystack payment process
      } elseif ($requestData['paymentOption'] == 'paystack') {
         $requestData = json_decode($requestData['response'], true);

         // Check if status key exists and payment is successfully completed
         if (isset($requestData['status']) and $requestData['status'] == "success") {

            // Create data for payment success
            $paymentResponseData = [
                  'status'   => true,
                  'rawData'   => $requestData,
                  'data'     => $this->preparePaymentData($requestData['data']['reference'], $requestData['data']['amount'] / 100, $requestData['data']['reference'], 'paystack', $requestData['payid'] ?? 0)
            ];
            // Send data to payment response for further process
            return redirect()->to($this->payment_Response($paymentResponseData));

            // If paystack payment is failed
         } else {

            // Prepare data for failed payment
            $paymentResponseData = [
                  'status'   => false,
                  'rawData'   => $requestData,
                  'data'     => $this->preparePaymentData($requestData['data']['reference'], $requestData['data']['amount'], $requestData['data']['reference'], 'paystack', $requestData['payid'] ?? 0)
            ];
            // Send data to payment response to further process
            return redirect()->to($this->payment_Response($paymentResponseData));
         }

         // Check Stripe payment process
      } elseif ($requestData['paymentOption'] == 'stripe') {
         $stripeResponse = new StripeResponse();

         $stripeData = $stripeResponse->retrieveStripePaymentData($requestData['stripe_session_id']);

         // Check if payment charge status key exist in stripe data and it success
         if (isset($stripeData['status']) and $stripeData['status'] == "succeeded") {
            // Prepare data for success
            $paymentResponseData = [
                  'status'   => true,
                  'rawData'   => $stripeData,
                  'data'     => $this->preparePaymentData($requestData['orderId'], $stripeData->amount, $stripeData->charges->data[0]['balance_transaction'], 'stripe', $requestData['pay_id'] ?? 0)
            ];

            // Check if stripe data is failed
         } else {
            // Prepare failed payment data
            $paymentResponseData = [
                  'status'   => false,
                  'rawData'   => $stripeData,
                  'data'     => $this->preparePaymentData($requestData['orderId'], $stripeData[0]->amount_total, null, 'stripe',$requestData['pay_id'] ?? 0)
            ];
         }

         // Send data to payment response for further process
         return redirect()->to($this->payment_Response($paymentResponseData));

         // Check Razorpay payment process
      } elseif ($requestData['paymentOption'] == 'razorpay') {

         $orderId = $requestData['orderId'];
         $pay_id = $requestData['payid'];

         $requestData = json_decode($requestData['response'], true);

         // Check if razorpay status exist and status is success
         if (isset($requestData['status']) and $requestData['status'] == 'captured') {
            // prepare payment data
            $paymentResponseData = [
                  'status'   => true,
                  'rawData'   => $requestData,
                  'data'     => $this->preparePaymentData($orderId, $requestData['amount'] / 100, $requestData['id'], 'razorpay', $pay_id)
            ];
            // send data to payment response
            return redirect()->to($this->payment_Response($paymentResponseData));
            // razorpay status is failed
         } else {
            // prepare payment data for failed payment
            $paymentResponseData = [
                  'status'   => false,
                  'rawData'   => $requestData,
                  'data'     => $this->preparePaymentData($orderId, $requestData['amount'], $requestData['id'], 'razorpay',$pay_id)
            ];
            // send data to payment response
            return redirect()->to($this->payment_Response($paymentResponseData));
         }
      } elseif ($requestData['paymentOption'] == 'authorize-net') {
         $orderId = $requestData['order_id'];

         $requestData = json_decode($requestData['response'], true);

         // Check if razorpay status exist and status is success
         if (isset($requestData['status']) and $requestData['status'] == 'success') {
            // prepare payment data
            $paymentResponseData = [
                  'status'   => true,
                  'rawData'   => $requestData,
                  'data'     => $this->preparePaymentData($orderId, $requestData['amount'], $requestData['transaction_id'], 'authorize-net', $requestData['pay_id'] ?? 0)
            ];
            // send data to payment response
            return redirect()->to($this->payment_Response($paymentResponseData));
            // razorpay status is failed
         } else {
            // prepare payment data for failed payment
            $paymentResponseData = [
                  'status'   => false,
                  'rawData'   => $requestData,
                  'data'     => $this->preparePaymentData($orderId, $requestData['amount'], $requestData['transaction_id'], 'authorize-net', $requestData['pay_id'] ?? 0)
            ];
            // send data to payment response
            return redirect()->to($this->payment_Response($paymentResponseData));
         }
      } elseif ($requestData['paymentOption'] == 'mercadopago') {
         if ($requestData['collection_status'] == 'approved') {
            $paymentResponseData = [
                  'status'   => true,
                  'rawData'   => $requestData,
                  'data'     => $this->preparePaymentData($requestData['order_id'], $requestData['amount'], $requestData['collection_id'], 'mercadopago', $requestData['pay_id'] ?? 0)
            ];
         } elseif ($requestData['collection_status'] == 'pending') {
            $paymentResponseData = [
                  'status'   => 'pending',
                  'rawData'   => $requestData,
                  'data'     => $this->preparePaymentData($requestData['order_id'], $requestData['amount'], $requestData['collection_id'], 'mercadopago', $requestData['pay_id'] ?? 0)
            ];
         } else {
            $paymentResponseData = [
                  'status'   => false,
                  'rawData'   => $requestData,
                  'data'     => $this->preparePaymentData($requestData['order_id'], $requestData['amount'], $requestData['collection_id'], 'mercadopago', $requestData['pay_id'] ?? 0)
            ];
         }
         return redirect()->to($this->payment_Response($paymentResponseData));
      } elseif ($requestData['paymentOption'] == 'mercadopago-ipn') {
         $mercadopagoResponse = new MercadopagoResponse();
         $mercadopagoIpnData = $mercadopagoResponse->getMercadopagoPaymentData($requestData);

         // Ipn data recieved here are as following
         //$mercadopagoIpnData['status'] = 'total_paid or not_paid';
         //$mercadopagoIpnData['message'] = 'Message';
         //$mercadopagoIpnData['raw_data'] = 'Raw Ipn Data';
      } elseif ($requestData['paymentOption'] == 'payumoney') {





         $payUmoneyResponse = new PayUmoneyResponse();
         $payUmoneyResponseData = $payUmoneyResponse->getPayUmoneyPaymentResponse($requestData);

         [$requestData['udf5'],$pay_id] = explode('`',$requestData['udf5']);

        $session = new Session();
        $session->set('pay_id',$pay_id);

         if ($payUmoneyResponseData['status'] == 'success') {
            $paymentResponseData = [
                  'status'    => true,
                  'order_id'  => $payUmoneyResponseData['raw_Data'],
                  'rawData'   => $payUmoneyResponseData['raw_Data'],
                  'data'      => $this->preparePaymentData($payUmoneyResponseData['order_id'], $payUmoneyResponseData['amount'], $payUmoneyResponseData['txn_id'], 'payumoney', $pay_id)
            ];
         } elseif ($payUmoneyResponseData['status'] == 'failed') {
            $paymentResponseData = [
                  'status'    => false,
                  'order_id'  => '',
                  'rawData'   => $payUmoneyResponseData['raw_Data'],
                  'data'      => $this->preparePaymentData($payUmoneyResponseData['order_id'], $payUmoneyResponseData['amount'], $payUmoneyResponseData['txn_id'], 'payumoney', $pay_id)
            ];
         }

         return redirect()->to($this->payment_Response($paymentResponseData));
      } elseif ($requestData['paymentOption'] == 'mollie') {
         $paymentResponseData = [
            'status'    => true,
            'order_id'  => $requestData['order_id'],
            'rawData'   => $requestData,
            'data'      => $this->preparePaymentData($requestData['order_id'], $requestData['amount'], null, 'mollie', $requestData['pay_id'] ?? 0)
         ];

         return redirect()->to($this->payment_Response($paymentResponseData));
      } elseif ($requestData['paymentOption'] == 'mollie-webhook') {
         $mollieResponse = new MollieResponse();
         $webhookData = $mollieResponse->retrieveMollieWebhookData($requestData);

         // mollie webhook data received here with following option
         // $webhookData['status']; - payment status (paid|open|pending|failed|expired|canceled|refund|chargeback)
         // $webhookData['raw_data']; - webhook all raw data
         // $webhookData['message']; - if payment failed then message

         // Check Ravepay payment process
      } elseif ($requestData['paymentOption'] == 'ravepay') {
         $requestData = json_decode($requestData['response'], true);

         //Check if status key exists and payment is successfully completed
         if (isset($requestData['body']['status']) and $requestData['body']['status'] == "success") {
            // Create data for payment success
            $paymentResponseData = [
                  'status'   => true,
                  'rawData'   => $requestData,
                  'data'     => $this->preparePaymentData($requestData['body']['data']['txref'], $requestData['body']['data']['amount'], $requestData['body']['data']['txid'], 'ravepay', $requestData['pay_id'] ?? 0)
            ];
            // Send data to payment response for further process
            return redirect()->to($this->payment_Response($paymentResponseData));
            // If ravepay payment is failed
         } else {
            // Prepare data for failed payment
            $paymentResponseData = [
                  'status'   => false,
                  'rawData'   => $requestData,
                  'data'     => $this->preparePaymentData($requestData['body']['data']['txref'], $requestData['body']['data']['amount'], $requestData['body']['data']['txid'], 'ravepay', $requestData['pay_id'] ?? 0)
            ];
            // Send data to payment response to further process
            return redirect()->to($this->payment_Response($paymentResponseData));
         }

         // Check Pagseguro payment process
      } elseif ($requestData['paymentOption'] == 'pagseguro') {
         // Get Payment Response instance
         $pagseguroResponse  = new PagseguroResponse();

         // Fetch payment data using payment response instance
         $pagseguroData = $pagseguroResponse->fetchTransactionByRefrenceId($requestData['reference_id']);

         //handling errors
         if (isset($pagseguroData['status']) and $pagseguroData['status'] == 'error') {
            //throw exception when generate errors
            throw new Exception($pagseguroData['message']);
         }

         //transaction status
         //1 - Awaiting payment, 2 - In analysis, 3 - Pay, 4 - Available, 5 - In dispute,
         //6 - Returned, 7 - Canceled
         $txnStatus = $pagseguroData['responseData']->getTransactions()[0]->getStatus();

         //collect transaction code
         $transactionCode = $pagseguroData['responseData']->getTransactions()[0]->getCode();

         // Fetch transaction data by transaction code
         $transactionData = $pagseguroResponse->fetchTransactionByTxnCode($transactionCode);

         // Check if payment status is success
         if ($transactionData['status'] == 'success' and $txnStatus == 3 and $transactionData['responseData']->getReference() == $requestData['reference_id']) {
            // Create payment success response data.
            $paymentResponseData = [
                  'status'   => true,
                  'rawData'  => $transactionData['responseData'],
                  'data'     => $this->preparePaymentData(
                     $transactionData['responseData']->getReference(),
                     $transactionData['responseData']->getGrossAmount(),
                     $transactionData['responseData']->getCode(),
                     'pagseguro',
                     $requestData['pay_id'] ?? 0
                  )
            ];
            // Send data to payment response.
            return redirect()->to($this->payment_Response($paymentResponseData));
         } else {
            // Create payment failed response data.
            $paymentResponseData = [
                  'status'   => false,
                  'rawData'  => $paytmData,
                  'data'     => $this->preparePaymentData(
                     $transactionData['responseData']->getReference(),
                     $transactionData['responseData']->getGrossAmount(),
                     $transactionData['responseData']->getCode(),
                     'pagseguro',
                     $requestData['pay_id'] ?? 0
                  )
            ];
            // Send data to payment response function
            return redirect()->to($this->payment_Response($paymentResponseData));
         }
      } else if ($requestData['paymentOption'] == 'paypal-checkout') {

         $rawData = json_decode($requestData['response'], true);
         $amount = $rawData['purchase_units'][0]['payments']['captures'][0]['amount']['value'];

         // Check if payment status exist and it is success
         if (isset($rawData['status']) and $rawData['status'] == "COMPLETED") {
            // Then create a data for success paypal data
            $paymentResponseData = [
                  'status'    => true,
                  'rawData'   => (array) $requestData,
                  'data'     => $this->preparePaymentData($requestData['orderId'], $amount, $rawData['id'], 'paypal-checkout', $requestData['pay_id'] ?? 0)
            ];
            // Send data to payment response function for further process
            return redirect()->to($this->payment_Response($paymentResponseData));
            // Check if payment not successful
         } else {
            // Prepare payment failed data
            $paymentResponseData = [
                  'status'   => false,
                  'rawData'  => [],
                  'data'     => $this->preparePaymentData($requestData['orderId'], $amount, null, 'paypal-checkout', $requestData['pay_id'] ?? 0)
            ];
            // Send data to payment response function for further process
            return redirect()->to($this->payment_Response($paymentResponseData));
            // return redirect()->to($this->payment_Response($paymentResponseData));
         }
      }


   //  return view('payment.payment-response',compact('requestData','payload'));
   }


   /*
 * This payment used for get Success / Failed data for any payment method.
 *
 * @param array $paymentResponseData - contains : status and rawData
 *
 */


  public function payment_Response($paymentResponseData)
  {
      $pay_id = $paymentResponseData['data']['pay_id'];
      Log::info("Payment response processing started", ['pay_id' => $pay_id, 'status' => $paymentResponseData['status']]);

      // payment status success
      if ($paymentResponseData['status'] === true) {
          if (empty($pay_id)) {
              $payment = Payment::where('payment.orderId', $paymentResponseData['data']['order_id'])
                  ->join('users', 'users.id', 'payment.userId')
                  ->select('payment.*', 'users.id as userId', 'users.name', 'users.email', 'users.contactNo')
                  ->where('payment.paymentStatus', 'pending')
                  ->first();
          } else {
              $payment = Payment::where('payment.id', $pay_id)
                  ->join('users', 'users.id', 'payment.userId')
                  ->select('payment.*', 'users.id as userId', 'users.name', 'users.email', 'users.contactNo')
                  ->where('payment.paymentStatus', 'pending')
                  ->first();
          }

          if (!$payment) {
              // If payment record not found or already success, it might have been processed by webhook.
              // We check if it is already success to avoid double processing.
              $existing = Payment::where('id', $pay_id)->orWhere('orderId', $paymentResponseData['data']['order_id'] ?? null)->first();
              if ($existing && $existing->paymentStatus === 'success') {
                  Log::info("Payment already processed as success. Redirecting. ID: " . ($pay_id ?: 'N/A'));
                  return getAppUrl('payment-success');
              }
              Log::warning("Payment record not found for update. ID: " . ($pay_id ?: 'N/A') . " OrderID: " . ($paymentResponseData['data']['order_id'] ?? 'N/A'));
              return getAppUrl('payment-success');
          }

          $user = \App\Models\User::find($payment->userId);
          $logtoken = \Illuminate\Support\Facades\Auth::guard('api')->login($user);
          $session = new Session();
          $session->set('token', $logtoken);
          $session->remove('phonepe_merchant_order_id');

          Log::info("Updating payment record to success", ['id' => $payment->id, 'pay_id' => $pay_id]);
          $payment->update([
              'paymentMode' => $paymentResponseData['data']['payment_gateway'],
              'paymentReference' => $paymentResponseData['data']['payment_reference_id'],
              'paymentStatus' => 'success',
              'orderId' => $paymentResponseData['data']['order_id'],
          ]);

          $gst_percent = DB::table('systemflag')->where('name', 'Gst')->first();
          $gst_val = $gst_percent ? floatval($gst_percent->value) : 0;
          $original_amount = $payment->amount / (1 + ($gst_val / 100));
          $gst_amount = $original_amount * ($gst_val / 100);

          $rechargeNetAmount = max(0.0, round((float) $payment->amount - (float) $gst_amount, 2));
          $rechargeCashbackAmount = max(0.0, round((float) ($payment->cashback_amount ?? 0), 2));

          $walletRes = \App\Services\WalletBalanceService::credit(
              (int) $payment->userId,
              $rechargeNetAmount,
              'customer',
              'recharge_credit',
              'recharge',
              (int) $payment->id,
              'Wallet Recharge #' . $payment->id,
              'recharge:' . $payment->id
          );
          if ($rechargeCashbackAmount > 0) {
              $walletRes = \App\Services\WalletBalanceService::credit(
                  (int) $payment->userId,
                  $rechargeCashbackAmount,
                  'cashback',
                  'cashback_credit',
                  'recharge',
                  (int) $payment->id,
                  'Recharge Cashback #' . $payment->id,
                  'recharge_cb:' . $payment->id
              );
          }

          Log::info("Wallet update calculation for userId: {$payment->userId}", [
              'rechargeAmount' => $payment->amount,
              'cashbackAmount' => $rechargeCashbackAmount,
              'gstAmount' => $gst_amount,
              'newAmount' => $walletRes['wallet_balance'] ?? null
          ]);

          $inr_usd_conv_rate = DB::table('systemflag')->where('name', 'UsdtoInr')->select('value')->first();
          $conv_rate = $inr_usd_conv_rate ? floatval($inr_usd_conv_rate->value) : 1;

          // Record the main recharge transaction in history
          DB::table('wallettransaction')->insert([
              'userId' => $payment->userId,
              'amount' => $payment->amount - $gst_amount,
              'isCredit' => true,
              "transactionType" => 'Wallet Recharge',
              'created_at' => Carbon::now(),
              'updated_at' => Carbon::now(),
              'inr_usd_conversion_rate' => $conv_rate,
          ]);

          // Record cashback transaction if applicable
          if ($payment->cashback_amount != null && $payment->cashback_amount > 0) {
              $transaction = array(
                  'userId' => $payment->userId,
                  'amount' => $payment->cashback_amount,
                  'isCredit' => true,
                  "transactionType" => 'Cashback',
                  'created_at' => Carbon::now(),
                  'updated_at' => Carbon::now(),
                  'inr_usd_conversion_rate' => $conv_rate,
              );
              DB::table('wallettransaction')->insert($transaction);
          }

          // Automatically process course orders when paid online
          if ($payment->payment_for == 'course' && !empty($payment->payment_order_info)) {
              $orderInfo = $payment->payment_order_info;
              $totalPayable = $payment->amount;
              $astrologerId = $orderInfo['astrologerId'] ?? 0;
              $course_id = $orderInfo['course_id'] ?? 0;

              // Deduct wallet for the course
              $currentWallet = DB::table('user_wallets')->where('userId', '=', $payment->userId)->first();
              if ($currentWallet && $currentWallet->amount >= $totalPayable) {
                  DB::table('user_wallets')->where('id', $currentWallet->id)->update([
                      'amount' => $currentWallet->amount - $totalPayable
                  ]);

                  $orderData = [
                      'astrologerId' => $astrologerId,
                      'course_id' => $course_id,
                      'course_price' => $totalPayable,
                      'course_total_price' => $totalPayable,
                      'payment_type' => 'online',
                      'course_order_status' => 'success',
                      'course_completion_status' => 'incomplete',
                      'inr_usd_conversion_rate' => $conv_rate,
                  ];
                  
                  $courseOrder = \App\Models\CourseOrder::create($orderData);

                  // Order Request
                  $orderRequest = array(
                      'userId' => $payment->userId,
                      'astrologerId' => $astrologerId,
                      'orderType' => 'course',
                      'course_id' => $course_id,
                      'payableAmount' => $totalPayable,
                      'totalPayable' => $totalPayable,
                      'orderStatus' => 'Complete',
                      'inr_usd_conversion_rate' => $conv_rate,
                      'created_at' => Carbon::now(),
                      'updated_at' => Carbon::now()
                  );
                  DB::table('order_request')->insert($orderRequest);
                  $Orderid = DB::getPdo()->lastInsertId();

                  // Wallet Transaction
                  DB::table('wallettransaction')->insert([
                      'userId' => $payment->userId,
                      'astrologerId' => $astrologerId,
                      'orderId' => $Orderid,
                      'amount' => $totalPayable,
                      'isCredit' => false,
                      'transactionType' => 'courseOrder',
                      'created_at' => Carbon::now(),
                      'updated_at' => Carbon::now(),
                      'inr_usd_conversion_rate' => $conv_rate,
                  ]);

                  // Commission
                  $commission = DB::table('commissions')
                      ->where('commissionTypeId', '=', '8')
                      ->where('astrologerId', '=', $astrologerId)
                      ->first();
                      
                  $adminCommission = $commission ? (($commission->commission * $totalPayable) / 100) : $totalPayable;
                  
                  DB::table('admin_get_commissions')->insert([
                      'commissionTypeId' => 8,
                      "amount" => $adminCommission,
                      "commissionId" => $commission ? $commission->id : null,
                      "orderId" => $Orderid,
                      "createdBy" => $payment->userId,
                      "modifiedBy" => $payment->userId,
                      'inr_usd_conversion_rate' => $conv_rate,
                      'created_at' => Carbon::now(),
                      'updated_at' => Carbon::now()
                  ]);
              }
          }

          // Automatically process report plan / PDF orders when paid online
          if ($payment->payment_for == 'report_plan' && !empty($payment->payment_order_info)) {
              $orderInfo = is_array($payment->payment_order_info) ? $payment->payment_order_info : json_decode($payment->payment_order_info, true);
              $planId = $orderInfo['plan_id'] ?? null;
              $totalPayable = $payment->amount;

              $user = DB::table('users')->where('id', $payment->userId)->first();
              $planTitle = $orderInfo['title'] ?? 'Report Plan';
              $planDuration = 'Standard Plan';
              $reportTypeStr = 'Remedies';
              $planDbId = null;
              $attachedFile = null;
              $product = null;

              if (is_string($planId) && (str_starts_with($planId, 'static_') || str_starts_with($planId, 'product_'))) {
                  $staticId = (int) str_replace(['static_', 'product_'], '', $planId);
                  $product = \App\Models\ReportProduct::where('id', $staticId)->first();
                  if ($product) {
                      $planTitle = $product->title;
                      $planDuration = 'PDF Report';
                      $reportTypeStr = 'Remedies';
                      $planDbId = $product->id;
                  }
              } else {
                  $plan = \App\Models\ReportPlan::where('id', $planId)->first();
                  if ($plan) {
                      $planTitle = $plan->title;
                      $planDuration = $plan->plan;
                      $reportTypeStr = ucfirst($plan->report_type);
                      $planDbId = $plan->id;
                      $attachedFile = !empty($plan->pdf_file) ? $plan->pdf_file : null;
                  }
              }

              if ($product) {
                  // Ready-made PDFs are kept in report_purchases, like the ones bought in the app
                  \App\Models\ReportPurchase::create([
                      'user_id' => $payment->userId,
                      'report_product_id' => $product->id,
                      'amount_paid' => $totalPayable,
                      'payment_status' => 'success',
                  ]);
              } else {
              \App\Models\UserModel\UserReport::create([
                  'userId' => $payment->userId,
                  'firstName' => $user->name ?? 'Valued Customer',
                  'lastName' => '',
                  'contactNo' => $user->contactNo ?? '',
                  'whatsapp_no' => $user->contactNo ?? null,
                  'email' => $user->email ?? null,
                  'gender' => 'Male',
                  'birthDate' => now()->format('Y-m-d'),
                  'birthTime' => '12:00',
                  'birthPlace' => 'India',
                  'country' => 'India',
                  'occupation' => 'N/A',
                  'maritalStatus' => 'Single',
                  'answerLanguage' => 'English',
                  'comments' => 'Report: ' . $planTitle . ' (' . $planDuration . ') | Type: ' . $reportTypeStr,
                  'reportType' => $planDbId,
                  'reportFile' => $attachedFile,
                  'reportRate' => $totalPayable,
                  'isActive' => 1,
                  'isDelete' => 0,
                  'created_at' => Carbon::now(),
                  'updated_at' => Carbon::now()
              ]);
              }
          }

          // Automatically process puja orders when paid online
          if ($payment->payment_for == 'puja' && !empty($payment->payment_order_info)) {
              $orderInfo = $payment->payment_order_info;
              $totalPayable = $payment->amount;
              $astrologerId = $orderInfo['astrologerId'] ?? 0;
              $pujaId = $orderInfo['pujaId'] ?? 0;

              // Deduct wallet for the puja
              $currentWallet = DB::table('user_wallets')->where('userId', '=', $payment->userId)->first();
              if ($currentWallet && $currentWallet->amount >= $totalPayable) {
                  DB::table('user_wallets')->where('id', $currentWallet->id)->update([
                      'amount' => $currentWallet->amount - $totalPayable
                  ]);
                  
                  $validPromoUsage = null;
                  if (!empty($orderInfo['promo_usage_id']) && \App\Services\PromoCodeService::isEnabled()) {
                      $candidateUsage = \App\Models\PromoCodeUsage::where('id', (int) $orderInfo['promo_usage_id'])
                          ->where('user_id', (int) $payment->userId)
                          ->where('service_type', 'puja')
                          ->where('status', \App\Models\PromoCodeUsage::STATUS_RESERVED)
                          ->first();
                      $expectedRef = $payment->paymentReference ?? ('pay_' . $payment->id);
                      if ($candidateUsage && (empty($candidateUsage->payment_reference) || (string) $candidateUsage->payment_reference === (string) $expectedRef)) {
                          $validPromoUsage = $candidateUsage;
                      }
                  }

                  $orderRequest = [
                      'userId' => $payment->userId,
                      'astrologerId' => $astrologerId,
                      'orderType' => 'puja',
                      'pujaId' => $pujaId,
                      'payableAmount' => $totalPayable,
                      'totalPayable' => $totalPayable,
                      'orderStatus' => 'Confirmed',
                      'inr_usd_conversion_rate' => $conv_rate,
                      'created_at' => Carbon::now(),
                      'updated_at' => Carbon::now()
                  ];
                  if ($validPromoUsage && \Illuminate\Support\Facades\Schema::hasColumn('order_request', 'promo_code')) {
                      $orderRequest['promo_code_id'] = $orderInfo['promo_code_id'] ?? $validPromoUsage->promo_code_id;
                      $orderRequest['promo_code'] = $orderInfo['promo_code'] ?? $validPromoUsage->promoCode?->code;
                      $orderRequest['original_amount'] = $orderInfo['original_amount'] ?? $validPromoUsage->original_amount;
                      $orderRequest['discount_amount'] = $orderInfo['discount_amount'] ?? $validPromoUsage->discount_amount;
                  }
                  DB::table('order_request')->insert($orderRequest);
                  $Orderid = DB::getPdo()->lastInsertId();

                  if ($validPromoUsage) {
                      app(\App\Services\PromoCodeService::class)->confirmUsage((int) $validPromoUsage->id, [
                          'order_id' => (int) $Orderid,
                          'payment_reference' => $payment->paymentReference ?? ('pay_' . $payment->id),
                      ]);
                  }

                  DB::table('wallettransaction')->insert([
                      'userId' => $payment->userId,
                      'astrologerId' => $astrologerId,
                      'orderId' => $Orderid,
                      'amount' => $totalPayable,
                      'isCredit' => false,
                      'transactionType' => 'puja',
                      'created_at' => Carbon::now(),
                      'updated_at' => Carbon::now(),
                      'inr_usd_conversion_rate' => $conv_rate,
                  ]);

                  $commission = DB::table('commissions')
                      ->where('commissionTypeId', '=', '7')
                      ->where('astrologerId', '=', $astrologerId)
                      ->first();

                  $adminCommission = $commission ? (($commission->commission * $totalPayable) / 100) : $totalPayable;

                  DB::table('admin_get_commissions')->insert([
                      'commissionTypeId' => 7,
                      "amount" => $adminCommission,
                      "commissionId" => $commission ? $commission->id : null,
                      "orderId" => $Orderid,
                      "createdBy" => $payment->userId,
                      "modifiedBy" => $payment->userId,
                      'inr_usd_conversion_rate' => $conv_rate,
                      'created_at' => Carbon::now(),
                      'updated_at' => Carbon::now()
                  ]);
              }
          }

          $session->remove('pay_id');
          $session->remove('phonepe_merchant_order_id');
          return getAppUrl('payment-success');

      } elseif ($paymentResponseData['status'] === 'pending') {
          return getAppUrl('payment-pending');
      } else {
          $payment = Payment::where('payment.id', $pay_id)
              ->join('users', 'users.id', 'payment.userId')
              ->select('payment.*', 'users.id as userId', 'users.name', 'users.email', 'users.contactNo')
              ->where('payment.paymentStatus', 'pending')
              ->first();

          if ($payment) {
              $user = \App\Models\User::find($payment->userId);
              \Illuminate\Support\Facades\Auth::guard('api')->login($user);
              $session = new Session();
              $session->set('token', $logtoken); // keep token

              $payment->update([
                  'paymentMode' => $paymentResponseData['data']['payment_gateway'],
                  'paymentReference' => $paymentResponseData['data']['payment_reference_id'],
                  'paymentStatus' => 'failed',
                  'orderId' => $paymentResponseData['data']['order_id'],
              ]);

              $failedInfo = is_array($payment->payment_order_info)
                  ? $payment->payment_order_info
                  : (json_decode((string) $payment->payment_order_info, true) ?: []);
              if ($payment->payment_for === 'puja' && !empty($failedInfo['promo_usage_id']) && \App\Services\PromoCodeService::isEnabled()) {
                  app(\App\Services\PromoCodeService::class)->releaseUsage(
                      (int) $failedInfo['promo_usage_id'],
                      (int) $payment->userId,
                      'puja'
                  );
              }
          }
          $session = new Session();
          $session->remove('pay_id');
          $session->remove('phonepe_merchant_order_id');
          return getAppUrl('payment-failed');
      }
  }

/*
* Prepare Payment Data.
*
* @param array $paymentData
*
*/
public function preparePaymentData($orderId, $amount, $txnId, $paymentGateway, $pay_id = 0)
{
    if ($pay_id == 0) {
        // Try getting payid from direct request parameters if not passed explicitly (helpful for some callbacks)
        $pay_id = $_REQUEST['payid'] ?? $_REQUEST['pay_id'] ?? 0;
    }

    if ($pay_id == 0) {
        $session = new Session();
        $pay_id = $session->get('pay_id');
    }

    return [
        'order_id' => $orderId,
        'amount' => $amount,
        'payment_reference_id' => $txnId,
        'payment_gateway' => $paymentGateway,
        'pay_id' => $pay_id
    ];
}


   public function paymentpending()
   {
    return view('payment.payment-pending');
   }

   public function paymentfailed()
   {
      $payment = Payment::where('userId',authcheck()['id'])
         ->where('payment_for','topupchat')->latest()->first();

      $paymentcall = Payment::where('userId',authcheck()['id'])
      ->where('payment_for','topupcall')->latest()->first();

      return view('payment.payment-failed',compact('payment','paymentcall'));
   }

   public function paymentsuccess(Request $req)
   {
         $payment = Payment::where('userId',authcheck()['id'])
         ->where('payment_for','topupchat')->latest()->first();

         if($payment && $payment->chatId){
            $addchatminute = Http::withoutVerifying()->post(url('/') . '/api/updatechatMinute', [
               'chat_duration' => $payment->durationchat,
               'chatId' => $payment->chatId,
               ])->json();
         }

         $paymentcall = Payment::where('userId',authcheck()['id'])
         ->where('payment_for','topupcall')->latest()->first();

         if($paymentcall && $paymentcall->callId){
            $addchatminute = Http::withoutVerifying()->post(url('/') . '/api/updatecallMinute', [
               'call_duration' => $paymentcall->durationcall,
               'callId' => $paymentcall->callId,
               ])->json();
         }

         return view('payment.payment-success',compact('payment','paymentcall'));
   }
}


