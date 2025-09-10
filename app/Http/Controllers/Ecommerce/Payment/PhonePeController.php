<?php

namespace App\Http\Controllers\Ecommerce\Payment;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway as UserPaymentGeteway;
use Illuminate\Support\Facades\Session;
use App\Http\Helpers\UserPermissionHelper;
use Ixudra\Curl\Facades\Curl;

class PhonePeController extends Controller
{
    public function paymentProcess(Request $request, $_amount)
    {
        $user = getUser();
        $data = UserPaymentGeteway::where('keyword', 'phonepe')->where('user_id', $user->id)->first();
        $information = json_decode($data->information, true);

        $notify_url = route('customer.itemcheckout.phonepe.success', getParam());
        Session::put('getParam', getParam());

        $price = $_amount;

        Session::put('user_request', $request->all());

        /*******************************************************
         ****************** Payment Gateway Info ******************
         ********************************************************/
        $phone = $request->billing_number;
        $random_id = rand(111, 999);
        $data = array(
            'merchantId' => $information['merchant_id'], // sandbox merchant id
            'merchantTransactionId' => uniqid(),
            'merchantUserId' => 'MUID' . $random_id, // it will be the ID of tenants / vendors from database
            'amount' => intval($price * 100),
            'redirectUrl' => $notify_url,
            'redirectMode' => 'POST',
            'callbackUrl' => $notify_url,
            'mobileNumber' => $phone,
            'paymentInstrument' =>
            array(
                'type' => 'PAY_PAGE',
            ),
        );

        $encode = base64_encode(json_encode($data));
        $saltKey = $information['salt_key'];
        $saltIndex = $information['salt_index'];

        $string = $encode . '/pg/v1/pay' . $saltKey;
        $sha256 = hash('sha256', $string);

        $finalXHeader = $sha256 . '###' . $saltIndex;

        if ($information['sandbox_check'] == 1) {
            $url = "https://api-preprod.phonepe.com/apis/pg-sandbox/pg/v1/pay"; // sandbox payment URL
        } else {
            $url = "https://api.phonepe.com/apis/hermes/pg/v1/pay"; // prod payment URL
        }

        $response = Curl::to($url)
            ->withHeader('Content-Type:application/json')
            ->withHeader('X-VERIFY:' . $finalXHeader)
            ->withData(json_encode(['request' => $encode]))
            ->post();

        $rData = json_decode($response);
        if (empty($rData->data->instrumentResponse->redirectInfo->url)) {
            return redirect()->back()->with('error', 'Unknown error occurred');
        }

        return redirect()->to($rData->data->instrumentResponse->redirectInfo->url);
    }

    public function successPayment(Request $request)
    {
        $requestData = Session::get('user_request');
        $getParam = Session::get("getParam");
        if ($request->code == 'PAYMENT_SUCCESS') {
            $txnId = UserPermissionHelper::uniqidReal(8);
            $order = $this->saveOrder($requestData, $txnId, null, 'Completed');
            $order_id = $order->id;

            $this->saveOrderedItems($order_id);
            $this->sendMails($order);
            session()->flash('success', __('successful_payment'));
            return redirect()->route('customer.success.page', $getParam);
        } else {
            session()->flash('warning', __('cancel_payment'));
            return redirect()->route('customer.itemcheckout.product.cancel', $getParam);
        }
    }
}
