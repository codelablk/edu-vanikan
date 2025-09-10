<?php

namespace App\Http\Controllers\Ecommerce\Payment;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Session;
use App\Http\Helpers\UserPermissionHelper;
use Illuminate\Support\Facades\Http;

class PaytabsController extends Controller
{
    public function paymentProcess(Request $request, $_amount)
    {
        $user = getUser();
        $notify_url = route('customer.itemcheckout.paytabs.success', getParam());
        Session::put('getParam', getParam());

        /*******************************************************
         ****************** Payment Gateway Info ******************
         ********************************************************/
        $paytabInfo = paytabInfo('user', $user->id);
        $description = 'Product Purchase via paytabs';
        try {
            $response = Http::withHeaders([
                'Authorization' => $paytabInfo['server_key'], // Server Key
                'Content-Type' => 'application/json',
            ])->post($paytabInfo['url'], [
                'profile_id' => $paytabInfo['profile_id'], // Profile ID
                'tran_type' => 'sale',
                'tran_class' => 'ecom',
                'cart_id' => uniqid(),
                'cart_description' => $description,
                'cart_currency' => $paytabInfo['currency'], // set currency by region
                'cart_amount' => round($_amount, 2),
                'return' => $notify_url,
            ]);

            $responseData = $response->json();
            Session::put('user_request', $request->all());
            return redirect()->to($responseData['redirect_url']);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Unknown error occurred');
        }
    }

    public function successPayment(Request $request)
    {
        $requestData = Session::get('user_request');
        $getParam = Session::get("getParam");
        $resp = $request->all();
        if ($resp['respStatus'] == "A" && $resp['respMessage'] == 'Authorised') {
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
