<?php

namespace App\Http\Controllers\CoursePayment;

use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway;
use Illuminate\Http\Request;
use App\Http\Controllers\Front\Curriculum\EnrolmentController;
use App\Models\User\Curriculum\CourseEnrolment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Midtrans\Snap;
use Midtrans\Config as MidtransConfig;

class MidtransController extends Controller
{

    public function enrolmentProcess(Request $request, $courseId, $userId)
    {
        $user = getUser();
        $data = PaymentGateway::query()
            ->where('keyword', 'midtrans')
            ->where('user_id', $user->id)
            ->first();
        $data = json_decode($data->information, true);
        $information = $data;

        $enrol = new EnrolmentController();

        // do calculation
        $calculatedData = $enrol->calculation($request, $courseId, $userId);

        $currencyInfo = $this->getUserCurrencyInfo($userId);

        if ($currencyInfo->base_currency_text !== 'IDR') {
            return redirect()->back()->with('error', 'Invalid currency for midtrans payment.')->withInput();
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
            'paymentMethod' => 'Midtrans',
            'gatewayType' => 'online',
            'paymentStatus' => 'pending'
        );

        $notify_url = route('course_enrolment.midtrans.notify', getParam());
        $cancel_url = route('front.user.course_enrolment.cancel', [getParam(), 'id' => $courseId]);
        $success_url = route('front.user.course_enrolment.complete', [getParam(), 'id' => $courseId]);
        Session::put('success_url', $success_url);
        Session::put('cancel_url', $cancel_url);

        /*********************************************************
         ************ Payment Gateway Info *******************
         *********************************************************/
        $first_name = Auth::guard('customer')->user()->first_name;
        $email = Auth::guard('customer')->user()->email;
        $phone = Auth::guard('customer')->user()->phone;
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
                'gross_amount' => $calculatedData['grandTotal'] * 1000, // will be multiplied by 1000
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
        $data['title'] = 'Course enrollment via Midtrans';
        $data['snapToken'] = $snapToken;
        $data['is_production'] = $is_production;
        $data['success_url'] = $notify_url;
        $data['_cancel_url'] = $cancel_url;
        $data['client_key'] = $information['server_key'];
        Session::put('amount', $calculatedData['grandTotal']);
        Session::put('midtrans_payment_type', 'course');

        // put some data in session before redirect
        Session::put('userId', $userId);
        Session::put('courseId', $courseId);
        // store the course enrolment information in database
        $enrolmentInfo = $enrol->storeData($arrData, $userId);
        Session::put('enrolmentId', $enrolmentInfo->id);
        return view('payments.midtrans-membership', $data);
    }

    public function notify(Request $request)
    {
        // get the information from session
        $userId = Session::get('userId');
        $courseId = Session::get('courseId');
        $enrolmentId = Session::get('enrolmentId');
        $token = Session::get('token');
        if ($request->status_code == 200 && $token == $request->order_id) {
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

    public function bankNotify(Request $request)
    {
        // get the information from session
        $userId = Session::get('userId');
        $courseId = Session::get('courseId');
        $enrolmentId = Session::get('enrolmentId');
        $token = Session::get('token');
        if ($request->status_code == 200 && $token == $request->order_id) {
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
            return $success_url;
        } else {
            $cancel_url = Session::put('cancel_url');
            return $cancel_url;
        }
    }
}
