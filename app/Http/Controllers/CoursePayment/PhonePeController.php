<?php

namespace App\Http\Controllers\CoursePayment;

use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway;
use Illuminate\Http\Request;
use App\Http\Controllers\Front\Curriculum\EnrolmentController;
use App\Models\User\Curriculum\CourseEnrolment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Ixudra\Curl\Facades\Curl;

class PhonePeController extends Controller
{
    public function enrolmentProcess(Request $request, $courseId, $userId)
    {
        $user = getUser();
        $data = PaymentGateway::query()
            ->where('keyword', 'phonepe')
            ->where('user_id', $user->id)
            ->first();
        $information = json_decode($data->information, true);

        $enrol = new EnrolmentController();

        // do calculation
        $calculatedData = $enrol->calculation($request, $courseId, $userId);

        $currencyInfo = $this->getUserCurrencyInfo($userId);

        if ($currencyInfo->base_currency_text != 'INR') {
            return redirect()->back()->with('error', 'Invalid currency for phonepe payment.')->withInput();
        }

        $arrData = array(
            'courseId' => $courseId,
            'coursePrice' => $calculatedData['coursePrice'],
            'discount' => $calculatedData['discount'],
            'grandTotal' => $calculatedData['grandTotal'],
            'currencyText' => $currencyInfo->base_currency_text,
            'currencyTextPosition' => $currencyInfo->base_currency_text_position,
            'currencySymbol' => $currencyInfo->base_currency_symbol,
            'currencySymbolPosition' => $currencyInfo->base_currency_symbol_position,
            'paymentMethod' => 'PhonePe',
            'gatewayType' => 'online',
            'paymentStatus' => 'pending'
        );

        $notify_url = route('course_enrolment.phonepe.notify', getParam());
        $cancel_url = route('front.user.course_enrolment.cancel', [getParam(), 'id' => $courseId]);
        $success_url = route('front.user.course_enrolment.complete', [getParam(), 'id' => $courseId]);
        Session::put('success_url', $success_url);
        Session::put('cancel_url', $cancel_url);

        /*********************************************************
         ************ Payment Gateway Info *******************
         *********************************************************/

        $phone = Auth::guard('customer')->user()->contact_number;

        $random_id = rand(111, 999);
        $data = array(
            'merchantId' => $information['merchant_id'], // sandbox merchant id
            'merchantTransactionId' => uniqid(),
            'merchantUserId' => 'MUID' . $random_id, // it will be the ID of tenants / vendors from database
            'amount' => intval($calculatedData['grandTotal'] * 100),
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
            return redirect($cancel_url);
        }
        // put some data in session before redirect
        Session::put('userId', $userId);
        Session::put('courseId', $courseId);
        // store the course enrolment information in database
        $enrolmentInfo = $enrol->storeData($arrData, $userId);
        Session::put('enrolmentId', $enrolmentInfo->id);
        return redirect()->to($rData->data->instrumentResponse->redirectInfo->url);
    }

    public function notify(Request $request)
    {
        // get the information from session
        $userId = Session::get('userId');
        $courseId = Session::get('courseId');
        $enrolmentId = Session::get('enrolmentId');

        if ($request->code == 'PAYMENT_SUCCESS') {
            $enrol = new EnrolmentController();
            $enrolmentInfo = CourseEnrolment::where('id', $enrolmentId)->first();
            $enrolmentInfo->payment_status = 'completed';
            $enrolmentInfo->save();
            // generate an invoice in pdf format
            $invoice = $enrol->generateInvoice($enrolmentInfo, $courseId, $userId);

            // then, update the invoice field info in database
            $enrolmentInfo->update(['invoice' => $invoice]);

            // send a mail to the customer with the invoice
            $enrol->sendMail($enrolmentInfo, $userId);
            $success_url = Session::get('success_url');
            return redirect($success_url);
        } else {
            $cancel_url = Session::get('cancel_url');
            return redirect($cancel_url);
        }
    }
}
