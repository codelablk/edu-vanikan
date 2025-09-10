<?php

namespace App\Http\Controllers\CoursePayment;

use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway;
use Illuminate\Http\Request;
use App\Http\Controllers\Front\Curriculum\EnrolmentController;
use App\Models\User;
use App\Models\User\Curriculum\CourseEnrolment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class PerfectMoneyController extends Controller
{
    public function enrolmentProcess(Request $request, $courseId, $userId)
    {
        $user = getUser();
        $data = PaymentGateway::query()
            ->where('keyword', 'perfect_money')
            ->where('user_id', $user->id)
            ->first();
        $information = json_decode($data->information, true);

        $enrol = new EnrolmentController();

        // do calculation
        $calculatedData = $enrol->calculation($request, $courseId, $userId);

        $currencyInfo = $this->getUserCurrencyInfo($userId);
        $website_info = User::where('id', $userId)->select('first_name', 'last_name')->first();
        $website_title = $website_info->first_name . ' ' . $website_info->last_name;

        if ($currencyInfo->base_currency_text !== 'USD') {
            return redirect()->back()->with('error', 'Invalid currency for perfect money payment.')->withInput();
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
            'paymentMethod' => 'Perfect Money',
            'gatewayType' => 'online',
            'paymentStatus' => 'pending'
        );

        $notify_url = route('course_enrolment.perfect_money.notify', getParam());
        $cancel_url = route('front.user.course_enrolment.cancel', [getParam(), 'id' => $courseId]);
        $success_url = route('front.user.course_enrolment.complete', [getParam(), 'id' => $courseId]);

        /*******************************************************
         ****************** Payment Gateway Info ******************
         ********************************************************/
        $price = round($calculatedData['grandTotal'], 2); //live amount
        // $price = 0.01; //test amount
        $randomNo = substr(uniqid(), 0, 8);
        $email = Auth::guard('customer')->user()->email;
        $val['PAYEE_ACCOUNT'] = $information['perfect_money_wallet_id'];;
        $val['PAYEE_NAME'] = $website_title;
        $val['PAYMENT_ID'] = "$randomNo"; //random id
        $val['PAYMENT_AMOUNT'] = $price;
        $val['PAYMENT_UNITS'] = "$currencyInfo->base_currency_text";

        $val['STATUS_URL'] = $notify_url;
        $val['PAYMENT_URL'] = $notify_url;
        $val['PAYMENT_URL_METHOD'] = 'GET';
        $val['NOPAYMENT_URL'] = $cancel_url;
        $val['NOPAYMENT_URL_METHOD'] = 'GET';
        $val['SUGGESTED_MEMO'] = $email;
        $val['BAGGAGE_FIELDS'] = 'IDENT';

        $data['val'] = $val;
        $data['method'] = 'post';
        $data['url'] = 'https://perfectmoney.com/api/step1.asp';

        Session::put('payment_id', $randomNo);
        Session::put('amount', $price);

        Session::put('cancel_url', $cancel_url);
        Session::put('success_url', $success_url);

        // put some data in session before redirect
        Session::put('userId', $userId);
        Session::put('courseId', $courseId);
        // store the course enrolment information in database
        $enrolmentInfo = $enrol->storeData($arrData, $userId);
        Session::put('enrolmentId', $enrolmentInfo->id);
        return view('payments.perfect-money', compact('data'));
    }

    public function notify(Request $request)
    {
        // get the information from session
        $userId = Session::get('userId');
        $courseId = Session::get('courseId');
        $enrolmentId = Session::get('enrolmentId');

        $data = PaymentGateway::query()
            ->where('keyword', 'perfect_money')
            ->where('user_id', $userId)
            ->first();
        $information = json_decode(
            $data->information,
            true
        );

        $amo = $request['PAYMENT_AMOUNT'];
        $track = $request['PAYMENT_ID'];
        $id = Session::get('payment_id');
        $final_amount = Session::get('amount'); //live amount
        // $final_amount = 0.01; //test amount

        if ($request->PAYEE_ACCOUNT == $information['perfect_money_wallet_id']  && $track == $id && $amo == round($final_amount, 2)) {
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
