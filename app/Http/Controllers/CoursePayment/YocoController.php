<?php

namespace App\Http\Controllers\CoursePayment;

use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway;
use Illuminate\Http\Request;
use App\Http\Controllers\Front\Curriculum\EnrolmentController;
use App\Models\User\Curriculum\CourseEnrolment;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Http;

class YocoController extends Controller
{
    public function enrolmentProcess(Request $request, $courseId, $userId)
    {
        $user = getUser();
        $data = PaymentGateway::query()
            ->where('keyword', 'yoco')
            ->where('user_id', $user->id)
            ->first();
        $information = json_decode($data->information, true);

        $enrol = new EnrolmentController();

        // do calculation
        $calculatedData = $enrol->calculation($request, $courseId, $userId);

        $currencyInfo = $this->getUserCurrencyInfo($userId);

        if ($currencyInfo->base_currency_text !== 'ZAR') {
            return redirect()->back()->with('error', 'Invalid currency for yoco payment.')->withInput();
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
            'paymentMethod' => 'Yoco',
            'gatewayType' => 'online',
            'paymentStatus' => 'pending'
        );

        $notify_url = route('course_enrolment.yoco.notify', getParam());
        $cancel_url = route('front.user.course_enrolment.cancel', [getParam(), 'id' => $courseId]);
        $success_url = route('front.user.course_enrolment.complete', [getParam(), 'id' => $courseId]);
        Session::put('success_url', $success_url);
        Session::put('cancel_url', $cancel_url);

        /*********************************************************
         ************ Payment Gateway Info *******************
         *********************************************************/
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $information['secret_key'],
        ])->post('https://payments.yoco.com/api/checkouts', [
            'amount' => $calculatedData['grandTotal'] * 100,
            'currency' => 'ZAR',
            'successUrl' => $notify_url
        ]);

        $responseData = $response->json();
        if (array_key_exists('redirectUrl', $responseData)) {
            Session::put('yoco_id', $responseData['id']);
            Session::put('s_key', $information['secret_key']);

            // put some data in session before redirect
            Session::put('userId', $userId);
            Session::put('courseId', $courseId);
            // store the course enrolment information in database
            $enrolmentInfo = $enrol->storeData($arrData, $userId);
            Session::put('enrolmentId', $enrolmentInfo->id);
            //redirect for received payment from user
            return redirect($responseData["redirectUrl"]);
        } else {
            return redirect($cancel_url);
        }
    }

    public function notify(Request $request)
    {
        // get the information from session
        $userId = Session::get('userId');
        $courseId = Session::get('courseId');
        $enrolmentId = Session::get('enrolmentId');
        $id = Session::get('yoco_id');
        $s_key = Session::get('s_key');

        $data = PaymentGateway::query()
            ->where('keyword', 'yoco')
            ->where('user_id', $userId)
            ->first();
        $information = json_decode($data->information, true);

        if ($id && $information['secret_key'] == $s_key) {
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
            $cancel_url = Session::put('cancel_url');
            return redirect($cancel_url);
        }
    }
}
