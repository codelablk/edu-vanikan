<?php

namespace App\Http\Controllers\CoursePayment;

use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway;
use Illuminate\Http\Request;
use App\Http\Controllers\Front\Curriculum\EnrolmentController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class IyzicoController extends Controller
{
    public function enrolmentProcess(Request $request, $courseId, $userId)
    {
        $request->validate([
            'zip_code' => 'required',
            'identity_number' => 'required',
        ]);
        $customer = Auth::guard('customer')->user();

        if (is_null($customer->first_name) || is_null($customer->last_name) || is_null($customer->email) || is_null($customer->contact_number) || is_null($customer->city) || is_null($customer->address) || is_null($customer->country)) {
            Session::flash('warning', 'Please complete your billing information');
            return redirect()->route('customer.edit_profile', getParam());
        }
        $user = getUser();
        $data = PaymentGateway::query()
            ->where('keyword', 'iyzico')
            ->where('user_id', $user->id)
            ->first();
        $information = json_decode($data->information, true);

        $enrol = new EnrolmentController();

        // do calculation
        $calculatedData = $enrol->calculation($request, $courseId, $userId);

        $currencyInfo = $this->getUserCurrencyInfo($userId);

        if ($currencyInfo->base_currency_text != 'TRY') {
            return redirect()->back()->with('error', 'Invalid currency for iyzico payment.')->withInput();
        }
        $conversion_id = uniqid(9999, 999999);
        $arrData = array(
            'courseId' => $courseId,
            'coursePrice' => $calculatedData['coursePrice'],
            'discount' => $calculatedData['discount'],
            'grandTotal' => $calculatedData['grandTotal'],
            'currencyText' => $currencyInfo->base_currency_text,
            'currencyTextPosition' => $currencyInfo->base_currency_text_position,
            'currencySymbol' => $currencyInfo->base_currency_symbol,
            'currencySymbolPosition' => $currencyInfo->base_currency_symbol_position,
            'paymentMethod' => 'Iyzico',
            'gatewayType' => 'online',
            'paymentStatus' => 'pending',
            'conversation_id' => $conversion_id
        );

        $notify_url = route('course_enrolment.iyzico.notify', getParam());
        $cancel_url = route('front.user.course_enrolment.cancel', [getParam(), 'id' => $courseId]);
        $success_url = route('front.user.course_enrolment.complete', [getParam(), 'id' => $courseId]);
        Session::put('success_url', $success_url);

        /*********************************************************
         ************ Payment Gateway Info *******************
         *********************************************************/

        $item_amount = $calculatedData['grandTotal'];
        $first_name = Auth::guard('customer')->user()->first_name;
        $last_name = Auth::guard('customer')->user()->last_name;
        $email = Auth::guard('customer')->user()->email;
        $phone = Auth::guard('customer')->user()->contact_number;
        $address = Auth::guard('customer')->user()->address;
        $city = Auth::guard('customer')->user()->city;
        $country = Auth::guard('customer')->user()->country;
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
        $request->setConversationId($conversion_id);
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
                    // put some data in session before redirect
                    Session::put('userId', $userId);
                    Session::put('courseId', $courseId);
                    // store the course enrolment information in database
                    $enrolmentInfo = $enrol->storeData($arrData, $userId);
                    Session::put('enrolmentId', $enrolmentInfo->id);
                    Session::put('conversation_id', $conversion_id);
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

    public function notify(Request $request)
    {
        $success_url = Session::get('success_url');
        return redirect($success_url);
    }
}
