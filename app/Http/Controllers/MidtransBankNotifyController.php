<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Front\CheckoutController;
use App\Http\Controllers\User\UserCheckoutController;
use App\Http\Controllers\CoursePayment\MidtransController as CourseMidtransController;
use App\Http\Controllers\Ecommerce\Payment\MidtransController as ProductMidtransController;
use App\Http\Helpers\MegaMailer;
use App\Http\Helpers\UserPermissionHelper;
use App\Models\Language;
use App\Models\Package;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class MidtransBankNotifyController extends Controller
{
    public function bank_notify(Request $request)
    {
        $midtrans_payment_type = Session::get('midtrans_payment_type');
        if ($midtrans_payment_type == 'membership') {
            $requestData = Session::get('request');
            $currentLang = session()->has('lang') ?
                (Language::where('code', session()->get('lang'))->first())
                : (Language::where('is_default', 1)->first());
            $be = $currentLang->basic_extended;
            $bs = $currentLang->basic_setting;
            /** clear the session payment ID **/
            $cancel_url = route('membership.cancel');

            $token = Session::get('token');
            if ($request->status_code == 200 && $token == $request->order_id) {
                if ($request['trxref'] === $request['reference']) {
                    $paymentFor = Session::get('paymentFor');
                    $package = Package::find($requestData['package_id']);
                    $transaction_id = UserPermissionHelper::uniqidReal(8);
                    $transaction_details = json_encode($request['trxref']);
                    if ($paymentFor == "membership") {
                        $amount = $requestData['price'];
                        $password = $requestData['password'];
                        $checkout = new CheckoutController();
                        $user = $checkout->store($requestData, $transaction_id, $transaction_details, $amount, $be, $password);


                        $lastMemb = $user->memberships()->orderBy('id', 'DESC')->first();
                        $activation = Carbon::parse($lastMemb->start_date);
                        $expire = Carbon::parse($lastMemb->expire_date);
                        $file_name = $this->makeInvoice($requestData, "membership", $user, $password, $amount, "Yoco", $requestData['phone'], $be->base_currency_symbol_position, $be->base_currency_symbol, $be->base_currency_text, $transaction_id, $package->title, $lastMemb);

                        $mailer = new MegaMailer();
                        $data = [
                            'toMail' => $user->email,
                            'toName' => $user->fname,
                            'username' => $user->username,
                            'package_title' => $package->title,
                            'package_price' => ($be->base_currency_text_position == 'left' ? $be->base_currency_text . ' ' : '') . $package->price . ($be->base_currency_text_position == 'right' ? ' ' . $be->base_currency_text : ''),
                            'discount' => ($be->base_currency_text_position == 'left' ? $be->base_currency_text . ' ' : '') . $lastMemb->discount . ($be->base_currency_text_position == 'right' ? ' ' . $be->base_currency_text : ''),
                            'total' => ($be->base_currency_text_position == 'left' ? $be->base_currency_text . ' ' : '') . $lastMemb->price . ($be->base_currency_text_position == 'right' ? ' ' . $be->base_currency_text : ''),
                            'activation_date' => $activation->toFormattedDateString(),
                            'expire_date' => Carbon::parse($expire->toFormattedDateString())->format('Y') == '9999' ? 'Lifetime' : $expire->toFormattedDateString(),
                            'membership_invoice' => $file_name,
                            'website_title' => $bs->website_title,
                            'templateType' => 'registration_with_premium_package',
                            'type' => 'registrationWithPremiumPackage'
                        ];
                        $mailer->mailFromAdmin($data);

                        session()->flash('success', __('successful_payment'));
                        Session::forget('request');
                        Session::forget('paymentFor');
                        return redirect()->route('success.page');
                    } elseif ($paymentFor == "extend") {
                        $amount = $requestData['price'];
                        $password = uniqid('qrcode');
                        $checkout = new UserCheckoutController();
                        $user = $checkout->store($requestData, $transaction_id, $transaction_details, $amount, $be, $password);


                        $lastMemb = $user->memberships()->orderBy('id', 'DESC')->first();
                        $activation = Carbon::parse($lastMemb->start_date);
                        $expire = Carbon::parse($lastMemb->expire_date);
                        $file_name = $this->makeInvoice($requestData, "extend", $user, $password, $amount, $requestData["payment_method"], $user->phone, $be->base_currency_symbol_position, $be->base_currency_symbol, $be->base_currency_text, $transaction_id, $package->title, $lastMemb);

                        $mailer = new MegaMailer();
                        $data = [
                            'toMail' => $user->email,
                            'toName' => $user->fname,
                            'username' => $user->username,
                            'package_title' => $package->title,
                            'package_price' => ($be->base_currency_text_position == 'left' ? $be->base_currency_text . ' ' : '') . $package->price . ($be->base_currency_text_position == 'right' ? ' ' . $be->base_currency_text : ''),
                            'activation_date' => $activation->toFormattedDateString(),
                            'expire_date' => Carbon::parse($expire->toFormattedDateString())->format('Y') == '9999' ? 'Lifetime' : $expire->toFormattedDateString(),
                            'membership_invoice' => $file_name,
                            'website_title' => $bs->website_title,
                            'templateType' => 'membership_extend',
                            'type' => 'membershipExtend'
                        ];
                        $mailer->mailFromAdmin($data);

                        session()->flash('success', __('successful_payment'));
                        Session::forget('request');
                        Session::forget('paymentFor');
                        return redirect()->route('success.page');
                    }
                } else {
                    $requestData = Session::get('request');
                    $paymentFor = Session::get('paymentFor');
                    session()->flash('warning', __('cancel_payment'));
                    if ($paymentFor == "membership") {
                        return redirect()->route('front.register.view', ['status' => $requestData['package_type'], 'id' => $requestData['package_id']])->withInput($requestData);
                    } else {
                        return redirect()->route('user.plan.extend.checkout', ['package_id' => $requestData['package_id']])->withInput($requestData);
                    }
                }
            } else {
                return redirect($cancel_url);
            }
        } elseif ($midtrans_payment_type == 'course') {
            try {
                $data = new CourseMidtransController();
                $result = $data->bankNotify($request);
                return redirect($result);
            } catch (\Exception $th) {
            }
        } elseif ($midtrans_payment_type == 'product') {
            try {
                $data = new ProductMidtransController();
                $result = $data->bankNotify($request);
                return redirect($result);
            } catch (\Exception $th) {
                dd($th);
            }
        }
    }
}
