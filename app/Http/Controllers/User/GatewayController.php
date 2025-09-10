<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User\OfflineGateway;
use App\Models\User\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class GatewayController extends Controller
{
    public function index()
    {
        $userId = Auth::guard('web')->user()->id;
        $data['paypal'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'paypal')->first();
        $data['stripe'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'stripe')->first();
        $data['paystack'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'paystack')->first();
        $data['paytm'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'paytm')->first();
        $data['flutterwave'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'flutterwave')->first();
        $data['instamojo'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'instamojo')->first();
        $data['mollie'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'mollie')->first();
        $data['razorpay'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'razorpay')->first();
        $data['mercadopago'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'mercadopago')->first();
        $data['anet'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'authorize.net')->first();

        $data['yoco'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'yoco')->first();
        $data['xendit'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'xendit')->first();
        $data['perfect_money'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'perfect_money')->first();
        $data['myfatoorah'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'myfatoorah')->first();
        $data['midtrans'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'midtrans')->first();
        $data['toyyibpay'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'toyyibpay')->first();
        $data['iyzico'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'iyzico')->first();
        $data['paytabs'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'paytabs')->first();
        $data['phonepe'] = PaymentGateway::query()->where('user_id', $userId)->where('keyword', 'phonepe')->first();
        return view('user.gateways.index', $data);
    }

    public function paypalUpdate(Request $request): \Illuminate\Http\RedirectResponse
    {
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => Auth::guard('web')->user()->id,
                'keyword' => 'paypal'
            ],
            $request->except(['_token', 'information', 'keyword']) + [
                'user_id' => Auth::guard('web')->user()->id,
                'status' => (int)$request->status,
                'keyword' => 'paypal',
                'name' => 'PayPal',
                'type' => 'automatic',
                'information' => json_encode([
                    'client_id' => $request->client_id,
                    'sandbox_check' => $request->sandbox_check,
                    'client_secret' => $request->client_secret,
                    'text' => "Pay via your PayPal account."
                ])
            ]
        );
        Session::flash('success', "Paypal informations updated successfully!");
        return back();
    }

    public function stripeUpdate(Request $request)
    {
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => Auth::guard('web')->user()->id,
                'keyword' => 'stripe'
            ],
            $request->except(['_token', 'information', 'keyword']) + [
                'user_id' => Auth::guard('web')->user()->id,
                'status' => (int)$request->status,
                'keyword' => 'stripe',
                'name' => 'Stripe',
                'type' => 'automatic',
                'information' => json_encode([
                    'key' => $request->key,
                    'secret' => $request->secret,
                    'text' => "Pay via your Credit account."
                ])
            ]
        );
        Session::flash('success', "Stripe informations updated successfully!");
        return back();
    }

    public function paystackUpdate(Request $request)
    {
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => Auth::guard('web')->user()->id,
                'keyword' => 'paystack'
            ],
            $request->except(['_token', 'information', 'keyword']) + [
                'user_id' => Auth::guard('web')->user()->id,
                'status' => (int)$request->status,
                'keyword' => 'paystack',
                'name' => 'Paystack',
                'type' => 'automatic',
                'information' => json_encode([
                    'key' => $request->key,
                    'email' => $request->email,
                    'text' => "Pay via your Paystack account."
                ])
            ]
        );
        Session::flash('success', "Paystack informations updated successfully!");
        return back();
    }

    public function paytmUpdate(Request $request)
    {
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => Auth::guard('web')->user()->id,
                'keyword' => 'paytm'
            ],
            $request->except(['_token', 'information', 'keyword']) + [
                'user_id' => Auth::guard('web')->user()->id,
                'status' => (int)$request->status,
                'keyword' => 'paytm',
                'name' => 'Paytm',
                'type' => 'automatic',
                'information' => json_encode([
                    'environment' => $request->environment,
                    'merchant' => $request->merchant,
                    'secret' => $request->secret,
                    'website' => $request->website,
                    'industry' => $request->industry,
                    'text' => "Pay via your Paytm account."
                ])
            ]
        );
        Session::flash('success', "Paytm informations updated successfully!");
        return back();
    }

    public function flutterwaveUpdate(Request $request)
    {
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => Auth::guard('web')->user()->id,
                'keyword' => 'flutterwave'
            ],
            $request->except(['_token', 'information', 'keyword']) + [
                'user_id' => Auth::guard('web')->user()->id,
                'status' => (int)$request->status,
                'keyword' => 'flutterwave',
                'name' => 'Flutterwave',
                'type' => 'automatic',
                'information' => json_encode([
                    'public_key' => $request->public_key,
                    'secret_key' => $request->secret_key,
                    'text' => "Pay via your Flutterwave account."
                ])
            ]
        );
        Session::flash('success', "Flutterwave informations updated successfully!");
        return back();
    }

    public function instamojoUpdate(Request $request)
    {
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => Auth::guard('web')->user()->id,
                'keyword' => 'instamojo'
            ],
            $request->except(['_token', 'information', 'keyword']) + [
                'user_id' => Auth::guard('web')->user()->id,
                'status' => (int)$request->status,
                'keyword' => 'instamojo',
                'name' => 'Instamojo',
                'type' => 'automatic',
                'information' => json_encode([
                    'key' => $request->key,
                    'token' => $request->token,
                    'sandbox_check' => $request->sandbox_check,
                    'text' => "Pay via your Instamojo account."
                ])
            ]
        );
        Session::flash('success', "Instamojo informations updated successfully!");
        return back();
    }

    public function mollieUpdate(Request $request)
    {
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => Auth::guard('web')->user()->id,
                'keyword' => 'mollie'
            ],
            $request->except(['_token', 'information', 'keyword']) + [
                'user_id' => Auth::guard('web')->user()->id,
                'status' => (int)$request->status,
                'keyword' => 'mollie',
                'name' => 'Mollie',
                'type' => 'automatic',
                'information' => json_encode([
                    'key' => $request->key,
                    'text' => "Pay via your Mollie Payment account."
                ])
            ]
        );
        Session::flash('success', "Mollie Payment informations updated successfully!");
        return back();
    }

    public function razorpayUpdate(Request $request)
    {
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => Auth::guard('web')->user()->id,
                'keyword' => 'razorpay'
            ],
            $request->except(['_token', 'information', 'keyword']) + [
                'user_id' => Auth::guard('web')->user()->id,
                'status' => (int)$request->status,
                'keyword' => 'razorpay',
                'name' => 'Razorpay',
                'type' => 'automatic',
                'information' => json_encode([
                    'key' => $request->key,
                    'secret' => $request->secret,
                    'text' => "Pay via your Razorpay account."
                ])
            ]
        );
        Session::flash('success', "Razorpay informations updated successfully!");
        return back();
    }

    public function anetUpdate(Request $request)
    {
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => Auth::guard('web')->user()->id,
                'keyword' => 'authorize.net'
            ],
            $request->except(['_token', 'information', 'keyword']) + [
                'user_id' => Auth::guard('web')->user()->id,
                'status' => (int)$request->status,
                'keyword' => 'authorize.net',
                'name' => 'Authorize.net',
                'type' => 'automatic',
                'information' => json_encode([
                    'login_id' => $request->login_id,
                    'transaction_key' => $request->transaction_key,
                    'public_key' => $request->public_key,
                    'sandbox_check' => $request->sandbox_check,
                    'text' => "Pay via your Authorize.net account."
                ])
            ]
        );

        Session::flash('success', "Authorize.net informations updated successfully!");
        return back();
    }

    public function mercadopagoUpdate(Request $request)
    {
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => Auth::guard('web')->user()->id,
                'keyword' => 'mercadopago'
            ],
            $request->except(['_token', 'information', 'keyword']) + [
                'user_id' => Auth::guard('web')->user()->id,
                'status' => (int)$request->status,
                'keyword' => 'mercadopago',
                'name' => 'Mercado Pago',
                'type' => 'automatic',
                'information' => json_encode([
                    'token' => $request->token,
                    'sandbox_check' => $request->sandbox_check,
                    'text' => "Pay via your Mercado Pago account."
                ])
            ]
        );
        Session::flash('success', "Mercado Pago informations updated successfully!");
        return back();
    }

    public function yocoUpdate(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => $userId,
                'keyword' => 'yoco'
            ],
            $request->except(['_token', 'information', 'keyword', 'token', 'text', 'secret_key']) + [
                'user_id' => $userId,
                'status' => (int)$request->status,
                'keyword' => 'yoco',
                'name' => 'Yoco',
                'type' => 'automatic',
                'information' => json_encode([
                    'secret_key' => $request->secret_key,
                    'text' => "Pay via your yoco account."
                ])
            ]
        );
        Session::flash('success', "Yoco informations updated successfully!");
        return back();
    }

    public function xenditUpdate(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => $userId,
                'keyword' => 'xendit'
            ],
            $request->except(['_token', 'information', 'keyword', 'token', 'text', 'secret_key']) + [
                'user_id' => $userId,
                'status' => (int)$request->status,
                'keyword' => 'xendit',
                'name' => 'Xendit',
                'type' => 'automatic',
                'information' => json_encode([
                    'secret_key' => $request->secret_key,
                    'text' => "Pay via your xendit account."
                ])
            ]
        );
        Session::flash('success', "Xendit informations updated successfully!");
        return back();
    }

    public function perfect_moneyUpdate(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => $userId,
                'keyword' => 'perfect_money'
            ],
            $request->except(['_token', 'information', 'keyword', 'token', 'text', 'perfect_money_wallet_id']) + [
                'user_id' => $userId,
                'status' => (int)$request->status,
                'keyword' => 'perfect_money',
                'name' => 'Perfect Money',
                'type' => 'automatic',
                'information' => json_encode([
                    'perfect_money_wallet_id' => $request->perfect_money_wallet_id,
                    'text' => "Pay via your perfect money account."
                ])
            ]
        );
        Session::flash('success', "Perfect Money informations updated successfully!");
        return back();
    }

    public function myfatoorahUpdate(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => $userId,
                'keyword' => 'myfatoorah'
            ],
            $request->except(['_token', 'information', 'keyword', 'token', 'text', 'token', 'sandbox_status']) + [
                'user_id' => $userId,
                'status' => (int)$request->status,
                'keyword' => 'myfatoorah',
                'name' => 'MyFatoorah',
                'type' => 'automatic',
                'information' => json_encode([
                    'sandbox_status' => $request->sandbox_status,
                    'token' => $request->token,
                    'text' => "Pay via your myfatoorah account."
                ])
            ]
        );
        Session::flash('success', "Myfatoorah informations updated successfully!");
        return back();
    }

    public function midtransUpdate(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => $userId,
                'keyword' => 'midtrans'
            ],
            $request->except(['_token', 'information', 'keyword', 'text', 'is_production', 'server_key']) + [
                'user_id' => $userId,
                'status' => (int)$request->status,
                'keyword' => 'midtrans',
                'name' => 'Midtrans',
                'type' => 'automatic',
                'information' => json_encode([
                    'server_key' => $request->server_key,
                    'is_production' => $request->is_production,
                    'text' => "Pay via your midtrans account."
                ])
            ]
        );
        Session::flash('success', "Midtrans informations updated successfully!");
        return back();
    }

    public function toyyibpayUpdate(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => $userId,
                'keyword' => 'toyyibpay'
            ],
            $request->except(['_token', 'information', 'keyword', 'text', 'sandbox_status', 'secret_key', 'category_code']) + [
                'user_id' => $userId,
                'status' => (int)$request->status,
                'keyword' => 'toyyibpay',
                'name' => 'Toyyibpay',
                'type' => 'automatic',
                'information' => json_encode([
                    'sandbox_status' => $request->sandbox_status,
                    'secret_key' => $request->secret_key,
                    'category_code' => $request->category_code,
                    'text' => "Pay via your toyyibpay account."
                ])
            ]
        );
        Session::flash('success', "Toyyibpay informations updated successfully!");
        return back();
    }
    public function iyzicoUpdate(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => $userId,
                'keyword' => 'iyzico'
            ],
            $request->except(['_token', 'information', 'keyword', 'text', 'sandbox_status', 'api_key', 'secret_key']) + [
                'user_id' => $userId,
                'status' => (int)$request->status,
                'keyword' => 'iyzico',
                'name' => 'Iyzico',
                'type' => 'automatic',
                'information' => json_encode([
                    'sandbox_status' => $request->sandbox_status,
                    'api_key' => $request->api_key,
                    'secret_key' => $request->secret_key,
                    'text' => "Pay via your iyzico account."
                ])
            ]
        );
        Session::flash('success', "Iyzico informations updated successfully!");
        return back();
    }

    public function paytabsUpdate(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => $userId,
                'keyword' => 'paytabs'
            ],
            $request->except(['_token', 'information', 'keyword', 'text', 'server_key', 'profile_id', 'country', 'api_endpoint']) + [
                'user_id' => $userId,
                'status' => (int)$request->status,
                'keyword' => 'paytabs',
                'name' => 'Paytabs',
                'type' => 'automatic',
                'information' => json_encode([
                    'server_key' => $request->server_key,
                    'profile_id' => $request->profile_id,
                    'country' => $request->country,
                    'api_endpoint' => $request->api_endpoint,
                    'text' => "Pay via your paytabs account."
                ])
            ]
        );
        Session::flash('success', "Paytabs informations updated successfully!");
        return back();
    }
    public function phonepeUpdate(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        PaymentGateway::query()->updateOrCreate(
            [
                'user_id' => $userId,
                'keyword' => 'phonepe'
            ],
            $request->except(['_token', 'information', 'keyword', 'text', 'merchant_id', 'salt_key', 'salt_index', 'sandbox_check']) + [
                'user_id' => $userId,
                'status' => (int)$request->status,
                'keyword' => 'phonepe',
                'name' => 'PhonePe',
                'type' => 'automatic',
                'information' => json_encode([
                    'merchant_id' => $request->merchant_id,
                    'salt_key' => $request->salt_key,
                    'salt_index' => $request->salt_index,
                    'sandbox_check' => $request->sandbox_check,
                    'text' => "Pay via your phonepe account."
                ])
            ]
        );
        Session::flash('success', "phonepe informations updated successfully!");
        return back();
    }

    public function offline(Request $request)
    {
        $data['ogateways'] = OfflineGateway::query()
            ->where('user_id', Auth::guard('web')->user()->id)
            ->orderBy('id', 'DESC')
            ->get();

        return view('user.gateways.offline.index', $data);
    }

    public function store(Request $request)
    {

        $rules = [
            'name' => 'required|max:100',
            'short_description' => 'nullable',
            'serial_number' => 'required|integer',
            'is_receipt' => 'required',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $validator->getMessageBag()->add('error', 'true');
            return response()->json($validator->errors());
        }

        OfflineGateway::create($request->except('user_id', 'instructions') + [
            'user_id' => Auth::guard('web')->user()->id,
            'instructions' => clean($request->instructions)
        ]);

        Session::flash('success', 'Gateway added successfully!');
        return "success";
    }

    public function update(Request $request)
    {

        $rules = [
            'name' => 'required|max:100',
            'short_description' => 'nullable',
            'serial_number' => 'required|integer',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $validator->getMessageBag()->add('error', 'true');
            return response()->json($validator->errors());
        }

        $in = $request->except('_token', 'ogateway_id', 'instructions');
        $in['instructions'] = clean($request->instructions);

        OfflineGateway::query()
            ->where('user_id', Auth::guard('web')->user()->id)
            ->where('id', $request->ogateway_id)
            ->update($in);

        Session::flash('success', 'Gateway updated successfully!');
        return "success";
    }

    public function status(Request $request)
    {
        OfflineGateway::query()
            ->where('user_id', Auth::guard('web')->user()->id)
            ->find($request->ogateway_id)
            ->update(['status' => $request->status]);
        Session::flash('success', 'Gateway status changed successfully!');
        return back();
    }

    public function delete(Request $request)
    {
        OfflineGateway::query()
            ->where('user_id', Auth::guard('web')->user()->id)
            ->findOrFail($request->ogateway_id)
            ->delete();
        Session::flash('success', 'Gateway deleted successfully!');
        return back();
    }
}
