<?php

namespace App\Http\Controllers\CoursePayment;

use App\Http\Controllers\Controller;
use App\Models\User\PaymentGateway;
use Illuminate\Http\Request;
use App\Http\Controllers\Front\Curriculum\EnrolmentController;
use App\Models\User\Curriculum\CourseEnrolment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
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

    public function enrolmentProcess(Request $request, $courseId, $userId)
    {
        $user = getUser();
        Session::put('user', $user);
        $data = PaymentGateway::query()
            ->where('keyword', 'myfatoorah')
            ->where('user_id', $user->id)
            ->first();
        $information = json_decode($data->information, true);

        $enrol = new EnrolmentController();

        // do calculation
        $calculatedData = $enrol->calculation($request, $courseId, $userId);

        $currencyInfo = $this->getUserCurrencyInfo($userId);

        $available_currency = array('KWD', 'SAR', 'BHD', 'AED', 'QAR', 'OMR', 'JOD');
        if (!in_array($currencyInfo->base_currency_text, $available_currency)) {
            return redirect()->back()->with('error', 'Invalid currency for myfatoorah payment.')->withInput();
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
            'paymentMethod' => 'MyFatoorah',
            'gatewayType' => 'online',
            'paymentStatus' => 'pending'
        );

        $cancel_url = route('front.user.course_enrolment.cancel', [getParam(), 'id' => $courseId]);
        $success_url = route('front.user.course_enrolment.complete', [getParam(), 'id' => $courseId]);
        Session::put('success_url', $success_url);
        Session::put('cancel_url', $cancel_url);

        /*********************************************************
         ************ Payment Gateway Info *******************
         *********************************************************/
        $fname = Auth::guard('customer')->user()->first_name;
        $lname = Auth::guard('customer')->user()->last_name;
        $name = $fname . ' ' . $lname;
        $phone = Auth::guard('customer')->user()->contact_number;


        $random_1 = rand(999, 9999);
        $random_2 = rand(9999, 99999);
        $result = $this->myfatoorah->sendPayment(
            $name,
            $calculatedData['grandTotal'],
            [
                'CustomerMobile' => $this->information['sandbox_status'] == 1 ? '56562123544' : $phone,
                'CustomerReference' => "$random_1",  //orderID
                'UserDefinedField' => "$random_2", //clientID
                "InvoiceItems" => [
                    [
                        "ItemName" => "Courese Enrollment",
                        "Quantity" => 1,
                        "UnitPrice" => $calculatedData['grandTotal']
                    ]
                ]
            ]
        );
        if ($result && $result['IsSuccess'] == true) {
            // put some data in session before redirect
            Session::put('userId', $userId);
            Session::put('courseId', $courseId);
            Session::put('myfatoorah_payment_type', 'course');
            // store the course enrolment information in database
            $enrolmentInfo = $enrol->storeData($arrData, $userId);
            Session::put('enrolmentId', $enrolmentInfo->id);
            return redirect($result['Data']['InvoiceURL']);
        } else {
            return redirect()->back()->with('error', 'Unknown error occurred');
        }
    }

    public function notify(Request $request)
    {
        // get the information from session
        $userId = Session::get('userId');
        $courseId = Session::get('courseId');
        $enrolmentId = Session::get('enrolmentId');

        if (!empty($request->paymentId)) {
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
            $cancel_url = Session::get('cancel_url');
            return $cancel_url;
        }
    }
}
