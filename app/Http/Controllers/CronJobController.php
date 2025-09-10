<?php

namespace App\Http\Controllers;

use App\Http\Helpers\UserPermissionHelper;
use App\Jobs\SubscriptionExpiredMail;
use App\Jobs\SubscriptionReminderMail;
use App\Models\BasicExtended;
use App\Models\BasicSetting;
use App\Models\Membership;
use App\Models\PaymentGateway;
use App\Models\User;
use App\Models\User\PaymentGateway as UserPaymentGateway;
use Carbon\Carbon;
use App\Http\Controllers\Front\Curriculum\EnrolmentController;
use App\Models\Ecommerce\UserOrder;
use App\Models\User\Curriculum\CourseEnrolment;
use Illuminate\Support\Facades\Artisan;

class CronJobController extends Controller
{
    public function expired()
    {
        $bs = BasicSetting::first();
        $be = BasicExtended::first();


        $exMembers = Membership::whereDate('expire_date', Carbon::now()->subDays(1))->get();
        foreach ($exMembers as $key => $exMember) {
            if (!empty($exMember->user)) {
                $user = $exMember->user;
                $currPackage = UserPermissionHelper::userPackage($user->id);

                if (is_null($currPackage)) {
                    SubscriptionExpiredMail::dispatch($user, $bs, $be);
                }
            }
        }


        $rmdMembers = Membership::whereDate('expire_date', Carbon::now()->addDays($be->expiration_reminder))->get();
        foreach ($rmdMembers as $key => $rmdMember) {
            if (!empty($rmdMember->user)) {
                $user = $rmdMember->user;
                $nextPackageCount = Membership::query()->where([
                    ['user_id', $user->id],
                    ['start_date', '>', Carbon::now()->toDateString()]
                ])->where('status', '<>', 2)->count();

                if ($nextPackageCount == 0) {
                    SubscriptionReminderMail::dispatch($user, $bs, $be, $rmdMember->expire_date);
                }
            }
        }

        /****************************************************
         ******* check iyzico pending payments **********
         ****************************************************/
        $iyzico_pending_memberships = Membership::where([['status', 0], ['payment_method', 'Iyzico']])->get();
        foreach ($iyzico_pending_memberships as $iyzico_pending_membership) {
            if (!is_null($iyzico_pending_membership->conversation_id)) {
                $result = $this->IyzicoPaymentStatus('admin', null, $iyzico_pending_membership->conversation_id);
                if ($result == 'success') {
                    $this->updateIyzicoPendingMemership($iyzico_pending_membership->id, 1);
                }
            }
        }

        /****************************************************
         ******* check iyzico pending for course enrollment **********
         ****************************************************/
        $iyzico_pending_enrollments = CourseEnrolment::where([['payment_status', 'pending'], ['payment_method', 'Iyzico']])->get();
        foreach ($iyzico_pending_enrollments as $iyzico_pending_enrollment) {
            if (!is_null($iyzico_pending_enrollment->conversation_id)) {
                $result = $this->IyzicoPaymentStatus('user', $iyzico_pending_enrollment->user_id, $iyzico_pending_enrollment->conversation_id);
                if ($result == 'success') {
                    $this->updateIyzicoPendingCourseEnrollment($iyzico_pending_enrollment->id, 'completed');
                }
            }
        }

        /****************************************************
         ******* check iyzico pending for product order **********
         ****************************************************/
        $iyzico_pending_orders = UserOrder::where([['payment_status', 'Pending'], ['method', 'Iyzico']])->get();
        foreach ($iyzico_pending_orders as $iyzico_pending_order) {
            if (!is_null($iyzico_pending_order->conversation_id)) {
                $result = $this->IyzicoPaymentStatus('user', $iyzico_pending_order->user_id, $iyzico_pending_order->conversation_id);
                if ($result == 'success') {
                    $this->updateIyzicoPendingProductOrder($iyzico_pending_order->id, 'Completed');
                }
            }
        }

        Artisan::call("queue:work --stop-when-empty");
    }

    public function queueWork(){
        Artisan::call("queue:work --stop-when-empty");
    }

    /****************************************************************
     ********** Get iyzico payment status from iyzico server ******
     ****************************************************************/
    private function IyzicoPaymentStatus($type, $user_id, $conversation_id)
    {
        if ($type == 'admin') {
            $paymentMethod = PaymentGateway::where('keyword', 'iyzico')->first();
            $paydata = $paymentMethod->convertAutoData();
        } else {
            $paymentMethod = UserPaymentGateway::where([['user_id', $user_id], ['keyword', 'iyzico']])->first();
            $paydata = json_decode($paymentMethod->information, true);
        }

        $options = new \Iyzipay\Options();
        $options->setApiKey($paydata['api_key']);
        $options->setSecretKey($paydata['secret_key']);
        if ($paydata['sandbox_status'] == 1) {
            $options->setBaseUrl("https://sandbox-api.iyzipay.com");
        } else {
            $options->setBaseUrl("https://api.iyzipay.com"); // production mode
        }

        $request = new \Iyzipay\Request\ReportingPaymentDetailRequest();
        $request->setPaymentConversationId($conversation_id);

        $paymentResponse = \Iyzipay\Model\ReportingPaymentDetail::create($request, $options);
        $result = (array) $paymentResponse;

        foreach ($result as $key => $data) {
            $data = json_decode($data, true);
            if ($data['status'] == 'success' && !empty($data['payments'])) {
                if (is_array($data['payments'])) {
                    if ($data['payments'][0]['paymentStatus'] == 1) {
                        return 'success';
                    } else {
                        return 'not found';
                    }
                } else {
                    return 'not found';
                }
            } else {
                return 'not found';
            }
        }
        return 'not found';
    }

    /*************************************************************************
     ******** Update pending membership if payment is successfull ********
     *************************************************************************/
    private function updateIyzicoPendingMemership($id, $status)
    {
        $membership = Membership::where('id', $id)->first();
        if ($membership) {
            $membership->status = $status;
            $membership->save();
        }
        $user = User::where('id', $membership->user_id)->first();
        if ($user) {
            $user->status = 1;
            $user->save();
        }
    }


    //
    private function updateIyzicoPendingCourseEnrollment($id, $status)
    {
        $enrol = new EnrolmentController();
        $enrolmentInfo = CourseEnrolment::where('id', $id)->first();
        $enrolmentInfo->payment_status = $status;
        $enrolmentInfo->save();
        // generate an invoice in pdf format
        $invoice = $enrol->generateInvoice($enrolmentInfo, $enrolmentInfo->course_id, $enrolmentInfo->user_id);

        // then, update the invoice field info in database
        $enrolmentInfo->update(['invoice' => $invoice]);

        // send a mail to the customer with the invoice
        $enrol->sendMail($enrolmentInfo, $enrolmentInfo->user_id);
    }

    //
    public function updateIyzicoPendingProductOrder($id, $status)
    {
        $order = UserOrder::where('id', $id)->first();
        if ($order) {
            $order->payment_status = $status;
            $order->save();
            $this->sendMails($order);
        }
    }
}
