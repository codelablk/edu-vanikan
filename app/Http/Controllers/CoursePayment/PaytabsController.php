<?php

namespace App\Http\Controllers\CoursePayment;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Controllers\Front\Curriculum\EnrolmentController;
use App\Models\User\Curriculum\CourseEnrolment;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Http;

class PaytabsController extends Controller
{
    public function enrolmentProcess(Request $request, $courseId, $userId)
    {
        $user = getUser();
        $enrol = new EnrolmentController();

        // do calculation
        $calculatedData = $enrol->calculation($request, $courseId, $userId);

        $currencyInfo = $this->getUserCurrencyInfo($userId);

        $paytabInfo = paytabInfo('user', $user->id);
        if ($currencyInfo->base_currency_text != $paytabInfo['currency']) {
            return redirect()->back()->with('error', 'Invalid currency for paytabs payment.')->withInput();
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
            'paymentMethod' => 'Paytabs',
            'gatewayType' => 'online',
            'paymentStatus' => 'pending'
        );

        $notify_url = route('course_enrolment.paytabs.notify', getParam());
        $cancel_url = route('front.user.course_enrolment.cancel', [getParam(), 'id' => $courseId]);
        $success_url = route('front.user.course_enrolment.complete', [getParam(), 'id' => $courseId]);
        Session::put('success_url', $success_url);
        Session::put('cancel_url', $cancel_url);

        /*********************************************************
         ************ Payment Gateway Info *******************
         *********************************************************/

        $description = 'Course Enrollment via paytabs';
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
                'cart_amount' => round($calculatedData['grandTotal'], 2),
                'return' => $notify_url,
            ]);

            $responseData = $response->json();
            // put some data in session before redirect
            Session::put('userId', $userId);
            Session::put('courseId', $courseId);
            // store the course enrolment information in database
            $enrolmentInfo = $enrol->storeData($arrData, $userId);
            Session::put('enrolmentId', $enrolmentInfo->id);
            // put some data in session before redirect to paytm url 
            return redirect()->to($responseData['redirect_url']);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Unknown error occurred');
        }
    }

    public function notify(Request $request)
    {
        // get the information from session
        $userId = Session::get('userId');
        $courseId = Session::get('courseId');
        $enrolmentId = Session::get('enrolmentId');

        $resp = $request->all();
        if ($resp['respStatus'] == "A" && $resp['respMessage'] == 'Authorised') {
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
