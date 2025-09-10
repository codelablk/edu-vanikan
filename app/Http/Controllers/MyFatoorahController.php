<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Payment\MyFatoorahController as MembershipMyFatoorahController;
use App\Http\Controllers\CoursePayment\MyFatoorahController as CourseMyFatoorahController;
use App\Http\Controllers\Ecommerce\Payment\MyFatoorahController as ProductMyFatoorahController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class MyFatoorahController extends Controller
{
    public function callback(Request $request)
    {
        $type = Session::get('myfatoorah_payment_type');
        if ($type == 'buy_plan') {
            $data = new MembershipMyFatoorahController();
            $data = $data->successPayment($request);
            Session::forget('myfatoorah_payment_type');
            if ($data['status'] == 'success') {
                return redirect()->route('success.page');
            } else {
                $cancel_url = route('membership.cancel');
                return redirect($cancel_url);
            }
        } elseif ($type == 'course') {
            try {
                $data = new CourseMyFatoorahController();
                $result = $data->notify($request);
                Session::forget('myfatoorah_payment_type');
                Session::forget('user');
                Session::forget('cancel_url');
                Session::forget('success_url');
                return redirect($result);
            } catch (\Exception $th) {
                Session::forget('myfatoorah_payment_type');
                Session::forget('user');
                Session::forget('get_param');
                $cancel_url = Session::get('cancel_url');
                Session::forget('cancel_url');
                return redirect($cancel_url);
            }
        } elseif ($type == 'product') {
            try {
                $data = new ProductMyFatoorahController();
                $result = $data->notify($request);
                Session::forget('myfatoorah_payment_type');
                Session::forget('user');
                return redirect($result);
            } catch (\Exception $th) {
                Session::forget('myfatoorah_payment_type');
                Session::forget('user');
                Session::forget('get_param');
                $cancel_url = Session::get('cancel_url');
                Session::forget('cancel_url');
                return redirect($cancel_url);
            }
        }
    }

    public function cancel()
    {
        $type = Session::get('myfatoorah_payment_type');
        if ($type == 'buy_plan') {
            return redirect()->route('membership.cancel');
        } elseif ($type == 'course') {
            $cancel_url = Session::get('cancel_url');
            return redirect($cancel_url);
        } elseif ($type == 'product') {
            $cancel_url = Session::get('cancel_url');
            return redirect($cancel_url);
        }
    }
}
