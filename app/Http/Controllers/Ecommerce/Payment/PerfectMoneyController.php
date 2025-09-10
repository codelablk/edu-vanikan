<?php

namespace App\Http\Controllers\Ecommerce\Payment;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway as UserPaymentGeteway;
use Illuminate\Support\Facades\Session;
use App\Http\Helpers\UserPermissionHelper;

class PerfectMoneyController extends Controller
{
    public function paymentProcess(Request $request, $_amount, $bs)
    {
        $user = getUser();
        $data = UserPaymentGeteway::where('keyword', 'perfect_money')->where('user_id', $user->id)->first();
        $information = json_decode($data->information, true);

        $notify_url = route('customer.itemcheckout.perfect_money.success', getParam());
        $cancel_url = route('customer.itemcheckout.product.cancel', getParam());
        Session::put('getParam', getParam());

        $price = $_amount;
        $price = round($price, 2); //live amount
        // $price = 0.01; //test amount

        /*******************************************************
         ****************** Payment Gateway Info ******************
         ********************************************************/
        $randomNo = substr(uniqid(), 0, 8);

        $val['PAYEE_ACCOUNT'] = $information['perfect_money_wallet_id'];;
        $val['PAYEE_NAME'] = $bs->website_title;
        $val['PAYMENT_ID'] = "$randomNo"; //random id
        $val['PAYMENT_AMOUNT'] = $price;
        $val['PAYMENT_UNITS'] = "$bs->base_currency_text";

        $val['STATUS_URL'] = $notify_url;
        $val['PAYMENT_URL'] = $notify_url;
        $val['PAYMENT_URL_METHOD'] = 'GET';
        $val['NOPAYMENT_URL'] = $cancel_url;
        $val['NOPAYMENT_URL_METHOD'] = 'GET';
        $val['SUGGESTED_MEMO'] = "$request->billing_email";
        $val['BAGGAGE_FIELDS'] = 'IDENT';

        $data['val'] = $val;
        $data['method'] = 'post';
        $data['url'] = 'https://perfectmoney.com/api/step1.asp';

        Session::put('payment_id', $randomNo);
        Session::put('cancel_url', $cancel_url);
        Session::put('amount', $price);
        Session::put('user_request', $request->all());
        return view('payments.perfect-money', compact('data'));
    }

    public function successPayment(Request $request)
    {
        $requestData = Session::get('user_request');

        $user = getUser();
        $data = UserPaymentGeteway::where('keyword', 'perfect_money')->where('user_id', $user->id)->first();
        $information = json_decode($data->information, true);

        $getParam = Session::get("getParam");
        $amo = $request['PAYMENT_AMOUNT'];
        $track = $request['PAYMENT_ID'];
        $id = Session::get('payment_id');
        $final_amount = Session::get('amount');

        if ($request->PAYEE_ACCOUNT == $information['perfect_money_wallet_id']  && $track == $id && $amo == round($final_amount, 2)) {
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
