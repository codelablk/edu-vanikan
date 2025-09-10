<?php

use App\Models\PaymentGateway;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Run the migrations.
   *
   * @return void
   */
  public function up()
  {
    /****************************************************
     ********** Stripe payment gateway info start ******
     ****************************************************/
    $data = PaymentGateway::where('keyword', 'stripe')->first();
    if (empty($data)) {
      $stripe = new PaymentGateway();
      $stripe->status = 1;
      $stripe->name = 'Stripe';
      $stripe->keyword = 'stripe';
      $stripe->type = 'automatic';

      $information = [];
      $information['key'] = '';
      $information['secret'] = '';
      $information['text'] = "Pay via your Stripe account.";

      $stripe->information = json_encode($information);
      $stripe->save();
    }
    /****************************************************
     ********** PhonePe payment gateway info start ******
     ****************************************************/
    $data = PaymentGateway::where('keyword', 'phonepe')->first();
    if (empty($data)) {
      $phonepe = new PaymentGateway();
      $phonepe->status = 1;
      $phonepe->name = 'PhonePe';
      $phonepe->keyword = 'phonepe';
      $phonepe->type = 'automatic';

      $information = [];
      $information['merchant_id'] = '';
      $information['salt_key'] = '';
      $information['salt_index'] = 1;
      $information['sandbox_check'] = 1;
      $information['text'] = "Pay via your PhonePe account.";

      $phonepe->information = json_encode($information);
      $phonepe->save();
    }

    /**********************************************************
     ********** Perfect Money payment gateway info start ******
     **********************************************************/
    $data = PaymentGateway::where('keyword', 'perfect_money')->first();
    if (empty($data)) {
      $information = [
        'perfect_money_wallet_id' => null
      ];
      $data = [
        'name' => 'Perfect Money',
        'keyword' => 'perfect_money',
        'type' => 'automatic',
        'information' => json_encode($information, true),
        'status' => 0
      ];
      PaymentGateway::create($data);
    }
    /**********************************************************
     ********** Xendit payment gateway info start ******
     **********************************************************/
    $data = PaymentGateway::where('keyword', 'xendit')->first();
    if (empty($data)) {
      $information = [
        'secret_key' => null
      ];
      $data = [
        'name' => 'Xendit',
        'keyword' => 'xendit',
        'type' => 'automatic',
        'information' => json_encode($information, true),
        'status' => 0
      ];
      PaymentGateway::create($data);
    }

    /**********************************************************
     ********** Myfatoorah payment gateway info start ******
     **********************************************************/
    $myfatoorah = PaymentGateway::where('keyword', 'myfatoorah')->first();
    if (empty($myfatoorah)) {
      $information = [
        'sandbox_status' => null,
        'token' => null
      ];
      $myfatoorah = [
        'name' => 'Myfatoorah',
        'keyword' => 'myfatoorah',
        'type' => 'automatic',
        'information' => json_encode($information, true),
        'status' => 0
      ];
      PaymentGateway::create($myfatoorah);
    }

    /**********************************************************
     ********** Yoco payment gateway info start ******
     **********************************************************/
    $yoco = PaymentGateway::where('keyword', 'yoco')->first();
    if (empty($yoco)) {
      $information = [
        'secret_key' => null
      ];
      $yoco = [
        'name' => 'Yoco',
        'keyword' => 'yoco',
        'type' => 'automatic',
        'information' => json_encode($information, true),
        'status' => 0
      ];
      PaymentGateway::create($yoco);
    }

    /**********************************************************
     ********** Toyyibpay payment gateway info start ******
     **********************************************************/
    $toyyibpay = PaymentGateway::where('keyword', 'toyyibpay')->first();
    if (empty($toyyibpay)) {
      $information = [
        'sandbox_status' => null,
        'secret_key' => null,
        'category_code' => null
      ];
      $toyyibpay = [
        'name' => 'Toyyibpay',
        'keyword' => 'toyyibpay',
        'type' => 'automatic',
        'information' => json_encode($information, true),
        'status' => 0
      ];
      PaymentGateway::create($toyyibpay);
    }

    /**********************************************************
     ********** Paytabs payment gateway info start ******
     **********************************************************/
    $paytabs = PaymentGateway::where('keyword', 'paytabs')->first();
    if (empty($paytabs)) {
      $information = [
        'profile_id' => null,
        'server_key' => null,
        'api_endpoint' => null,
        'country' => null
      ];
      $paytabs = [
        'name' => 'Paytabs',
        'keyword' => 'paytabs',
        'type' => 'automatic',
        'information' => json_encode($information, true),
        'status' => 0
      ];
      PaymentGateway::create($paytabs);
    }

    /**********************************************************
     ********** Paytabs payment gateway info start ******
     **********************************************************/
    $iyzico = PaymentGateway::where('keyword', 'iyzico')->first();
    if (empty($iyzico)) {
      $information = [
        'api_key' => null,
        'secret_key' => null,
        'sandbox_status' => null
      ];
      $iyzico = [
        'name' => 'Iyzico',
        'keyword' => 'iyzico',
        'type' => 'automatic',
        'information' => json_encode($information, true),
        'status' => 0
      ];
      PaymentGateway::create($iyzico);
    }

    /**********************************************************
     ********** midtrans payment gateway info start ******
     **********************************************************/
    $midtrans = PaymentGateway::where('keyword', 'midtrans')->first();
    if (empty($midtrans)) {
      $information = [
        'server_key' => null,
        'is_production' => null
      ];
      $midtrans = [
        'name' => 'Midtrans',
        'keyword' => 'midtrans',
        'type' => 'automatic',
        'information' => json_encode($information, true),
        'status' => 0
      ];
      PaymentGateway::create($midtrans);
    }
  }

  /**
   * Reverse the migrations.
   *
   * @return void
   */
  public function down()
  {
    //delete stripe if down
    $data = PaymentGateway::where('keyword', 'stripe')->first();
    if (!empty($data)) {
      $data->delete();
    }
    //delete phonepe if down
    $data = PaymentGateway::where('keyword', 'phonepe')->first();
    if (!empty($data)) {
      $data->delete();
    }

    //delete perfect money if down
    $data = PaymentGateway::where('keyword', 'perfect_money')->first();
    if ($data) {
      $data->delete();
    }

    //delete xendit if down
    $data = PaymentGateway::where('keyword', 'xendit')->first();
    if ($data) {
      $data->delete();
    }

    //delete myfatoorah if down
    $myfatoorah = PaymentGateway::where('keyword', 'myfatoorah')->first();
    if (!empty($myfatoorah)) {
      $myfatoorah->delete();
    }

    //delete yoco if down
    $yoco = PaymentGateway::where('keyword', 'yoco')->first();
    if (!empty($yoco)) {
      $yoco->delete();
    }

    //delete toyyibpay if down
    $toyyibpay = PaymentGateway::where('keyword', 'toyyibpay')->first();
    if (!empty($toyyibpay)) {
      $toyyibpay->delete();
    }

    //delete paytabs if down
    $paytabs = PaymentGateway::where('keyword', 'paytabs')->first();
    if (!empty($paytabs)) {
      $paytabs->delete();
    }

    //delete iyzico if down
    $iyzico = PaymentGateway::where('keyword', 'iyzico')->first();
    if (!empty($iyzico)) {
      $iyzico->delete();
    }

    //delete midtrans if down
    $midtrans = PaymentGateway::where('keyword', 'midtrans')->first();
    if (!empty($midtrans)) {
      $midtrans->delete();
    }
  }
};
