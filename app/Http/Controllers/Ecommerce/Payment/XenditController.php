<?php

namespace App\Http\Controllers\Ecommerce\Payment;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway as UserPaymentGeteway;
use Illuminate\Support\Facades\Session;
use App\Http\Helpers\UserPermissionHelper;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class XenditController extends Controller
{
    public function paymentProcess(Request $request, $_amount, $bs)
    {
        $user = getUser();
        $data = UserPaymentGeteway::where('keyword', 'xendit')->where('user_id', $user->id)->first();
        $information = json_decode($data->information, true);

        $notify_url = route('customer.itemcheckout.xendit.success', getParam());
        Session::put('getParam', getParam());

        $price = $_amount;
        $price = round($price, 2);

        /*******************************************************
         ****************** Payment Gateway Info ******************
         ********************************************************/

        $external_id = Str::random(10);
        $secret_key = 'Basic ' . base64_encode($information['secret_key'] . ':');
        $data_request = Http::withHeaders([
            'Authorization' => $secret_key
        ])->post('https://api.xendit.co/v2/invoices', [
            'external_id' => $external_id,
            'amount' => $price,
            'currency' => $bs->base_currency_text,
            'success_redirect_url' => $notify_url
        ]);
        $response = $data_request->object();
        $response = json_decode(json_encode($response), true);
        if (!empty($response['success_redirect_url'])) {
            $request->session()->put('xendit_id', $response['id']);
            $request->session()->put('secret_key', $secret_key);
            Session::put('user_request', $request->all());
            return redirect($response['invoice_url']);
        } else {
            return redirect()->back()->with('error', 'Unknown error occurred');
        }
    }

    public function successPayment(Request $request)
    {
        $xendit_id = Session::get('xendit_id');
        $secret_key = Session::get('secret_key');

        $requestData = Session::get('user_request');

        $user = getUser();
        $data = UserPaymentGeteway::where('keyword', 'xendit')->where('user_id', $user->id)->first();
        $information = json_decode($data->information, true);
        $getParam = Session::get("getParam");
        $p_secret_key = 'Basic ' . base64_encode($information['secret_key'] . ':');
        if (!is_null($xendit_id) && $secret_key == $p_secret_key) {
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
