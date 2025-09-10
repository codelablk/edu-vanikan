<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User\MailTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class MailTemplateController extends Controller
{
  public function index()
  {
    $user_id = Auth::guard('web')->user()->id;
    $product_order_template = MailTemplate::where([['user_id', $user_id], ['mail_type', 'product_order']])->first();
    if (empty($product_order_template)) {
      $this->store_product_order_template($user_id);
    }
    $templates = MailTemplate::where('user_id', $user_id)->get();
    return view('user.settings.email.templates', compact('templates'));
  }

  public function edit($id)
  {
    $templateInfo = MailTemplate::where('user_id', Auth::guard('web')->user()->id)->findOrFail($id);

    return view('user.settings.email.edit-template', compact('templateInfo'));
  }

  public function update(Request $request, $id)
  {
    $rules = [
      'mail_subject' => 'required',
      'mail_body' => 'required'
    ];

    $validator = Validator::make($request->all(), $rules);

    if ($validator->fails()) {
      return redirect()->back()->withErrors($validator->errors());
    }

    MailTemplate::where('user_id', Auth::guard('web')->user()->id)->findOrFail($id)->update($request->except('mail_type', 'mail_body') + [
      'mail_body' => clean($request->mail_body)
    ]);

    $request->session()->flash('success', 'Mail template updated successfully!');

    return redirect()->back();
  }

  public function store_product_order_template($user_id)
  {
    $mailTemp = new MailTemplate();
    $mailTemp->user_id = $user_id;
    $mailTemp->mail_type = "product_order";
    $mailTemp->mail_subject = "Thank you for your order.";
    $mailTemp->mail_body = "
                    <p>Hi {customer_name},<br><br>This is a confirmation mail from us.<br>Your order has been accepted. Your item(s) will be shipped soon.</p>
                    <p><b>Order number:</b> #{order_number}</p>
                    <p><br></p>
                    <p><b>Shipping Address</b></p>
                    <p>Name: {shipping_fname} {shipping_lname}</p>
                    <p>Address: {shipping_address}</p>
                    <p>City: {shipping_city}</p>
                    <p>Country: {shipping_country}</p>
                    <p>Number: {shipping_number}</p>
                    <p><br></p>
                    <div bis_skin_checked='1'>
                        <div bis_skin_checked='1'><b>Billing Address</b></div>
                        <div bis_skin_checked='1'>Name: {billing_fname} {billing_lname}</div>
                        <div bis_skin_checked='1'>Address: {billing_address}</div>
                        <div bis_skin_checked='1'>City: {billing_city}</div>
                        <div bis_skin_checked='1'>Country: {billing_country}</div>
                        <div bis_skin_checked='1'>Number: {billing_number}</div>
                    </div>
                    <div bis_skin_checked='1'><br></div>
                    <div bis_skin_checked='1'><br></div>
                    <div bis_skin_checked='1'><br></div>
                    <div bis_skin_checked='1'><br></div>
                    <p><b>Your order contains....</b></p>
                    <p>{order_link}</p>
                    <p>Thank you for your order.</p>
                    <p>Best Regards,<br>{website_title}.<br></p>
                    ";
    $mailTemp->save();
  }
}
