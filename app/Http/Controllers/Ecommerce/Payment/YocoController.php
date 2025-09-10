<?php

namespace App\Http\Controllers\Ecommerce\Payment;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway as UserPaymentGeteway;
use Illuminate\Support\Facades\Session;
use App\Http\Helpers\UserPermissionHelper;
use Illuminate\Support\Facades\Http;

class YocoController extends Controller
{
    public function paymentProcess(Request $request, $_amount, $bs)
    {
        $user = getUser();
        $data = UserPaymentGeteway::where('keyword', 'yoco')->where('user_id', $user->id)->first();
        $information = json_decode($data->information, true);

        $notify_url = route('customer.itemcheckout.yoco.success', getParam());
        Session::put('getParam', getParam());

        $price = $_amount;
        $price = round($price, 2);

        /*******************************************************
         ****************** Payment Gateway Info ******************
         ********************************************************/
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $information['secret_key'],
        ])->post('https://payments.yoco.com/api/checkouts', [
            'amount' => $_amount * 100,
            'currency' => 'ZAR',
            'successUrl' => $notify_url
        ]);

        $responseData = $response->json();
        if (array_key_exists('redirectUrl', $responseData)) {
            Session::put('yoco_id', $responseData['id']);
            Session::put('s_key', $information['secret_key']);
            Session::put('user_request', $request->all());
            Session::put('userId', $user->id);
            //redirect for received payment from user
            return redirect($responseData["redirectUrl"]);
        } else {
            return redirect()->back()->with('error', 'Unknown error occurred');
        }
    }

    public function successPayment(Request $request)
    {
        $id = Session::get('yoco_id');
        $s_key = Session::get('s_key');

        $requestData = Session::get('user_request');

        $userId = Session::get('userId');
        $data = UserPaymentGeteway::where('keyword', 'yoco')->where('user_id', $userId)->first();
        $information = json_decode($data->information, true);
        $getParam = Session::get("getParam");
        if ($id && $information['secret_key'] == $s_key) {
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
