<div class="col-lg-5">
  <table class="table table-striped border">
    <thead>
      <tr>
        <th scope="col">{{ __('BB Code') }}</th>
        <th scope="col">{{ __('Meaning') }}</th>
      </tr>
    </thead>
    <tbody>
      @if ($templateInfo->mail_type == 'verify_email')
        <tr>
          <td>{username}</td>
          <td scope="row">{{ __('Username of User') }}</td>
        </tr>
      @endif

      @if ($templateInfo->mail_type == 'verify_email')
        <tr>
          <td>{verification_link}</td>
          <td scope="row">{{ __('Email Verification Link') }}</td>
        </tr>
      @endif

      @if (
          $templateInfo->mail_type == 'reset_password' ||
              $templateInfo->mail_type == 'course_enrolment' ||
              $templateInfo->mail_type == 'course_enrolment_approved' ||
              $templateInfo->mail_type == 'course_enrolment_rejected' ||
              $templateInfo->mail_type == 'product_order')
        <tr>
          <td>{customer_name}</td>
          <td scope="row">{{ __('Name of The Customer') }}</td>
        </tr>
      @endif

      @if ($templateInfo->mail_type == 'reset_password')
        <tr>
          <td>{password_reset_link}</td>
          <td scope="row">{{ __('Password Reset Link') }}</td>
        </tr>
      @endif

      @if (
          $templateInfo->mail_type == 'course_enrolment' ||
              $templateInfo->mail_type == 'course_enrolment_approved' ||
              $templateInfo->mail_type == 'course_enrolment_rejected')
        <tr>
          <td>{order_id}</td>
          <td scope="row">{{ __('Order Id of Course Enrolment') }}</td>
        </tr>
      @endif

      @if (
          $templateInfo->mail_type == 'course_enrolment' ||
              $templateInfo->mail_type == 'course_enrolment_approved' ||
              $templateInfo->mail_type == 'course_enrolment_rejected')
        <tr>
          <td>{title}</td>
          <td scope="row">{{ __('Course Title') }}</td>
        </tr>
      @endif

      @if ($templateInfo->mail_type == 'product_order')
        <tr>
          <td>{order_number}</td>
          <td scope="row">{{ __('Order number') }}</td>
        </tr>

        <tr>
          <td>{shpping_fname}</td>
          <td scope="row">{{ __('Shipping First Name') }}</td>
        </tr>
        <tr>
          <td>{shpping_lname}</td>
          <td scope="row">{{ __('Shipping last Name') }}</td>
        </tr>
        <tr>
          <td>{shpping_address}</td>
          <td scope="row">{{ __('Shipping Address') }}</td>
        </tr>
        <tr>
          <td>{shpping_city}</td>
          <td scope="row">{{ __('Shipping City') }}</td>
        </tr>
        <tr>
          <td>{shpping_country}</td>
          <td scope="row">{{ __('Shipping Country') }}</td>
        </tr>
        <tr>
          <td>{shpping_number}</td>
          <td scope="row">{{ __('Shipping Number') }}</td>
        </tr>

        <tr>
          <td>{billing_fname}</td>
          <td scope="row">{{ __('Billing First Name') }}</td>
        </tr>
        <tr>
          <td>{billing_lname}</td>
          <td scope="row">{{ __('Billing last Name') }}</td>
        </tr>
        <tr>
          <td>{billing_address}</td>
          <td scope="row">{{ __('Billing Address') }}</td>
        </tr>
        <tr>
          <td>{billing_city}</td>
          <td scope="row">{{ __('Billing City') }}</td>
        </tr>
        <tr>
          <td>{billing_country}</td>
          <td scope="row">{{ __('Billing Country') }}</td>
        </tr>
        <tr>
          <td>{billing_number}</td>
          <td scope="row">{{ __('Billing Number') }}</td>
        </tr>
        <tr>
          <td>{order_link}</td>
          <td scope="row">{{ __('Details link of order') }}</td>
        </tr>
      @endif

      <tr>
        <td>{website_title}</td>
        <td scope="row">{{ __('Website Title') }}</td>
      </tr>
    </tbody>
  </table>
</div>
