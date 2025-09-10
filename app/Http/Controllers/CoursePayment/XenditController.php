<?php

namespace App\Http\Controllers\CoursePayment;

use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway;
use Illuminate\Http\Request;
use App\Http\Controllers\Front\Curriculum\EnrolmentController;
use App\Models\User\Curriculum\CourseEnrolment;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class XenditController extends Controller
{
    public function enrolmentProcess(Request $request, $courseId, $userId)
    {
        $user = getUser();
        $data = PaymentGateway::query()
            ->where('keyword', 'xendit')
            ->where('user_id', $user->id)
            ->first();
        $information = json_decode($data->information, true);

        $enrol = new EnrolmentController();

        // do calculation
        $calculatedData = $enrol->calculation($request, $courseId, $userId);

        $currencyInfo = $this->getUserCurrencyInfo($userId);

        $available_currency = array('IDR', 'PHP', 'USD', 'SGD', 'MYR');
        if (!in_array($currencyInfo->base_currency_text, $available_currency)) {
            return redirect()->back()->with('error', 'Invalid currency for xendit payment.')->withInput();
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
            'paymentMethod' => 'Xendit',
            'gatewayType' => 'online',
            'paymentStatus' => 'pending'
        );

        $notify_url = route('course_enrolment.xendit.notify', getParam());
        $cancel_url = route('front.user.course_enrolment.cancel', [getParam(), 'id' => $courseId]);
        $success_url = route('front.user.course_enrolment.complete', [getParam(), 'id' => $courseId]);
        Session::put('success_url', $success_url);
        Session::put('cancel_url', $cancel_url);

        /************************************************************
         ******** Payment gateway information *******************
         ************************************************************/

        $external_id = Str::random(10);
        $secret_key = 'Basic ' . base64_encode($information['secret_key'] . ':');
        $data_request = Http::withHeaders([
            'Authorization' => $secret_key
        ])->post('https://api.xendit.co/v2/invoices', [
            'external_id' => $external_id,
            'amount' => $calculatedData['grandTotal'],
            'currency' => $currencyInfo->base_currency_text,
            'success_redirect_url' => $notify_url
        ]);
        $response = $data_request->object();
        $response = json_decode(json_encode($response), true);
        if (!empty($response['success_redirect_url'])) {
            Session::put('xendit_id', $response['id']);
            Session::put('secret_key', $secret_key);

            // put some data in session before redirect
            Session::put('userId', $userId);
            Session::put('courseId', $courseId);
            Session::put('arrData', $arrData);
            // store the course enrolment information in database
            $enrolmentInfo = $enrol->storeData($arrData, $userId);
            Session::put('enrolmentId', $enrolmentInfo->id);
            return redirect($response['invoice_url']);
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
        $xendit_id = Session::get('xendit_id');
        $secret_key = Session::get('secret_key');
        $data = PaymentGateway::query()
            ->where('keyword', 'xendit')
            ->where('user_id', $userId)
            ->first();
        $information = json_decode(
            $data->information,
            true
        );

        $enrolmentInfo = CourseEnrolment::where('id', $enrolmentId)->firstOrFail();
        $p_secret_key = 'Basic ' . base64_encode($information['secret_key'] . ':');
        if (!is_null($xendit_id) && $secret_key == $p_secret_key) {
            $enrol = new EnrolmentController();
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
