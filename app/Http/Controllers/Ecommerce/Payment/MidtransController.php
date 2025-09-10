<?php

namespace App\Http\Controllers\Ecommerce\Payment;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway as UserPaymentGeteway;
use Illuminate\Support\Facades\Session;
use App\Http\Helpers\UserPermissionHelper;
use Illuminate\Support\Facades\Auth;
use Midtrans\Snap;
use Midtrans\Config as MidtransConfig;

class MidtransController extends Controller
{
    public function paymentProcess(Request $request, $_amount, $bs)
    {
        $user = getUser();
        $data = UserPaymentGeteway::where('keyword', 'midtrans')->where('user_id', $user->id)->first();
        $information = json_decode($data->information, true);

        $notify_url = route('customer.itemcheckout.midtrans.success', getParam());
        $cancel_url = route('customer.itemcheckout.product.cancel', getParam());
        Session::put('getParam', getParam());
        Session::put('user', $user);

        $price = $_amount;

        /*******************************************************
         ****************** Payment Gateway Info ******************
         ********************************************************/

        $first_name = $request->billing_fname;
        $phone = $request->billing_number;
        $email = $request->billing_email;

        // will come from database
        MidtransConfig::$serverKey = $information['server_key'];
        MidtransConfig::$isProduction = $information['is_production'] == 0 ? true : false;
        MidtransConfig::$isSanitized = true;
        MidtransConfig::$is3ds = true;
        $token = uniqid();
        Session::put('token', $token);
        $params = [
            'transaction_details' => [
                'order_id' => $token,
                'gross_amount' => $price * 1000, // will be multiplied by 1000
            ],
            'customer_details' => [
                'first_name' => $first_name,
                'email' => $email,
                'phone' => $phone,
            ],
        ];

        $snapToken = Snap::getSnapToken($params);

        // put some data in session before redirect to midtrans url
        if ($information['is_production'] == 1) {
            $is_production = $information['is_production'];
        }
        $data['title'] = 'Product Purchase via Midtrans';
        $data['snapToken'] = $snapToken;
        $data['is_production'] = $is_production;
        $data['success_url'] = $notify_url;
        $data['_cancel_url'] = $cancel_url;
        $data['client_key'] = $information['server_key'];
        Session::put('amount', $price);
        Session::put('midtrans_payment_type', 'product');
        Session::put('user_request', $request->all());
        return view('payments.midtrans-membership', $data);
    }

    public function successPayment(Request $request)
    {
        $requestData = Session::get('user_request');
        $getParam = Session::get("getParam");
        $token = Session::get('token');
        if ($request->status_code == 200 && $token == $request->order_id) {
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

    public function bankNotify(Request $request)
    {
        $requestData = Session::get('user_request');
        $getParam = Session::get("getParam");
        $token = Session::get('token');
        if ($request->status_code == 200 && $token == $request->order_id) {
            $txnId = UserPermissionHelper::uniqidReal(8);

            $order = $this->saveOrder($requestData, $txnId, null, 'Completed');
            $order_id = $order->id;

            $this->saveOrderedItems($order_id);
            $this->sendMails($order);
            session()->flash('success', __('successful_payment'));
            return route('customer.success.page', $getParam);
        } else {
            session()->flash('warning', __('cancel_payment'));
            return route('customer.itemcheckout.product.cancel', $getParam);
        }
    }
}
