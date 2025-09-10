<?php

namespace App\Http\Controllers\Ecommerce\Payment;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway;
use Illuminate\Support\Facades\Session;
use App\Http\Helpers\UserPermissionHelper;
use Basel\MyFatoorah\MyFatoorah;
use Illuminate\Support\Facades\Config;

class MyFatoorahController extends Controller
{
    private $information;
    public $myfatoorah;

    public function __construct()
    {
        if (Session::has('user')) {
            $user = Session::get('user');
        } else {
            $user = getUser();
        }
        $data = PaymentGateway::query()
            ->where('keyword', 'myfatoorah')
            ->where('user_id', $user->id)
            ->first();
        $this->information = json_decode($data->information, true);

        $paydata = json_decode($data->information, true);
        $currencyInfo = $this->getUserCurrencyInfo($user->id);

        Config::set('myfatorah.token', $paydata['token']);
        Config::set('myfatorah.DisplayCurrencyIso', $currencyInfo->base_currency_text);
        Config::set('myfatorah.CallBackUrl', route('myfatoorah.success'));
        Config::set('myfatorah.ErrorUrl', route('myfatoorah.cancel'));
        if ($paydata['sandbox_status'] == 1) {
            $this->myfatoorah = MyFatoorah::getInstance(true);
        } else {
            $this->myfatoorah = MyFatoorah::getInstance(false);
        }
    }

    public function paymentProcess(Request $request, $_amount)
    {
        $user = getUser();
        Session::put('user', $user);

        Session::put('getParam', getParam());
        $cancel_url = route('customer.itemcheckout.product.cancel', getParam());
        Session::put('cancel_url', $cancel_url);

        /*******************************************************
         ****************** Payment Gateway Info ******************
         ********************************************************/
        $fname = $request->billing_fname;
        $lname = $request->billing_lname;
        $name = $fname . ' ' . $lname;
        $phone = $request->billing_number;

        $random_1 = rand(999, 9999);
        $random_2 = rand(9999, 99999);
        $result = $this->myfatoorah->sendPayment(
            $name,
            $_amount,
            [
                'CustomerMobile' => $this->information['sandbox_status'] == 1 ? '56562123544' : $phone,
                'CustomerReference' => "$random_1",  //orderID
                'UserDefinedField' => "$random_2", //clientID
                "InvoiceItems" => [
                    [
                        "ItemName" => "Courese Enrollment",
                        "Quantity" => 1,
                        "UnitPrice" => $_amount
                    ]
                ]
            ]
        );
        if ($result && $result['IsSuccess'] == true) {
            Session::put('user_request', $request->all());
            Session::put('myfatoorah_payment_type', 'product');
            return redirect($result['Data']['InvoiceURL']);
        } else {
            return redirect()->back()->with('error', 'Unknown error occurred');
        }
    }

    public function notify(Request $request)
    {
        $requestData = Session::get('user_request');
        $getParam = Session::get("getParam");
        if (!empty($request->paymentId)) {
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
