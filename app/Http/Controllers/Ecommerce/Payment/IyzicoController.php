<?php

namespace App\Http\Controllers\Ecommerce\Payment;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway as UserPaymentGeteway;
use Illuminate\Support\Facades\Session;
use App\Http\Helpers\UserPermissionHelper;
use Illuminate\Support\Facades\Auth;

class IyzicoController extends Controller
{
    public function paymentProcess(Request $request, $_amount, $bs)
    {
        $request->validate([
            'zip_code' => 'required',
            'identity_number' => 'required',
        ]);
        $customer = Auth::guard('customer')->user();

        if (is_null($customer->billing_fname) || is_null($customer->billing_lname) || is_null($customer->billing_email) || is_null($customer->billing_number) || is_null($customer->billing_city) || is_null($customer->billing_address) || is_null($customer->billing_country)) {
            Session::flash('warning', 'Please complete your billing information');
            return redirect()->route('customer.billing-details', getParam());
        }

        $user = getUser();
        $data = UserPaymentGeteway::where('keyword', 'iyzico')->where('user_id', $user->id)->first();
        $information = json_decode($data->information, true);

        $notify_url = route('customer.itemcheckout.iyzico.success', getParam());
        $cancel_url = route('customer.itemcheckout.product.cancel', getParam());
        Session::put('getParam', getParam());

        $price = $_amount;
        $price = round($price, 2);
        $user_request = $request->all();
        $conversation_id = uniqid(9999, 999999);
        $user_request['conversation_id'] = $conversation_id;
        Session::put('user_request', $user_request);

        /*********************************************************
         ************ Payment Gateway Info *******************
         *********************************************************/
        $item_amount =  $_amount;
        $first_name = $request->billing_fname;
        $last_name = $request->billing_lname;
        $email = $request->billing_email;
        $phone = $request->billing_number;
        $address = $request->billing_address;
        $city = $request->billing_city;
        $country = $request->billing_country;
        $zip_code = $request->zip_code;
        $identity_number = $request->identity_number;
        $basket_id = 'B' . uniqid(999, 99999);

        $options = new \Iyzipay\Options();
        $options->setApiKey($information['api_key']);
        $options->setSecretKey($information['secret_key']);
        if ($information['sandbox_status'] == 1) {
            $options->setBaseUrl("https://sandbox-api.iyzipay.com");
        } else {
            $options->setBaseUrl("https://api.iyzipay.com"); // production mode
        }

        # create request class
        $request = new \Iyzipay\Request\CreatePayWithIyzicoInitializeRequest();
        $request->setLocale(\Iyzipay\Model\Locale::EN);
        $request->setConversationId($conversation_id);
        $request->setPrice($item_amount);
        $request->setPaidPrice($item_amount);
        $request->setCurrency(\Iyzipay\Model\Currency::TL);
        $request->setBasketId($basket_id);
        $request->setPaymentGroup(\Iyzipay\Model\PaymentGroup::PRODUCT);
        $request->setCallbackUrl($notify_url);
        $request->setEnabledInstallments(array(2, 3, 6, 9));

        $buyer = new \Iyzipay\Model\Buyer();
        $buyer->setId(uniqid());
        $buyer->setName($first_name);
        $buyer->setSurname($last_name);
        $buyer->setGsmNumber($phone);
        $buyer->setEmail($email);
        $buyer->setIdentityNumber($identity_number);
        $buyer->setLastLoginDate("");
        $buyer->setRegistrationDate("");
        $buyer->setRegistrationAddress($address);
        $buyer->setIp("");
        $buyer->setCity($city);
        $buyer->setCountry($country);
        $buyer->setZipCode($zip_code);
        $request->setBuyer($buyer);

        $shippingAddress = new \Iyzipay\Model\Address();
        $shippingAddress->setContactName($first_name);
        $shippingAddress->setCity($city);
        $shippingAddress->setCountry($country);
        $shippingAddress->setAddress($address);
        $shippingAddress->setZipCode($zip_code);
        $request->setShippingAddress($shippingAddress);

        $billingAddress = new \Iyzipay\Model\Address();
        $billingAddress->setContactName($first_name);
        $billingAddress->setCity($city);
        $billingAddress->setCountry($country);
        $billingAddress->setAddress($address);
        $billingAddress->setZipCode($zip_code);
        $request->setBillingAddress($billingAddress);

        $q_id = uniqid(999, 99999);
        $basketItems = array();
        $firstBasketItem = new \Iyzipay\Model\BasketItem();
        $firstBasketItem->setId($q_id);
        $firstBasketItem->setName("Purchase Id " . $q_id);
        $firstBasketItem->setCategory1("Order Items");
        $firstBasketItem->setCategory2("");
        $firstBasketItem->setItemType(\Iyzipay\Model\BasketItemType::PHYSICAL);
        $firstBasketItem->setPrice($item_amount);
        $basketItems[0] = $firstBasketItem;

        $request->setBasketItems($basketItems);

        # make request
        $payWithIyzicoInitialize = \Iyzipay\Model\PayWithIyzicoInitialize::create($request, $options);

        $paymentResponse = (array)$payWithIyzicoInitialize;
        foreach ($paymentResponse as $key => $data) {
            $paymentInfo = json_decode($data, true);
            if ($paymentInfo['status'] == 'success') {
                if (!empty($paymentInfo['payWithIyzicoPageUrl'])) {
                    Session::put('conversation_id', $conversation_id);
                    return redirect($paymentInfo['payWithIyzicoPageUrl']);
                } else {
                    return redirect($cancel_url);
                }
            } else {
                return redirect($cancel_url);
            }
        }
        return redirect($cancel_url);
    }

    public function successPayment(Request $request)
    {
        $requestData = Session::get('user_request');
        $getParam = Session::get("getParam");
        $txnId = UserPermissionHelper::uniqidReal(8);
        $order = $this->saveOrder($requestData, $txnId, null, 'Pending');
        $order_id = $order->id;
        $this->saveOrderedItems($order_id);
        session()->flash('success', __('successful_payment'));
        return redirect()->route('customer.success.page', $getParam);
    }
}
