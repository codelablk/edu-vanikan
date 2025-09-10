$(document).ready(function () {
  'use strict';

  $('body').on('change', '#withdraw_method', function () {

    $.get(mainurl + '/affiliate/withdraw/get-method/input/' + $(this).val(), function (data) {
      $('#appned_input').html('');
      var input = '';
      $.each(data, function (key, value) {
        if (value.type == 1) {
          input += `<div class='form-group'>
                  <label>${value.label}</label>
                  <input type='text' class='form-control' id="${value.name}" name="${value.name}" placeholder="${value.placeholder}">
                  <p id="err${value.name}" class="mt-2 mb-0 text-danger em"></p>
                </div>`;
        } else if (value.type == 2) {
          input += `<div class='form-group'>
                  <label>${value.label}</label>
                  <select class="form-control" id="${value.name}" name="${value.name}">`;
          $.each(value.options, function (k, option) {
            input += `<option value="${option.id}">${option.name}</option>`;
          })
          input += `</select>
            <p id="err${value.name}" class="mt-2 mb-0 text-danger em"></p>
                </div>`;
        } else if (value.type == 3) {

          input += `<div class='form-group'>
                  <label>${value.label}</label>
                  <div class="custom-control custom-checkbox">`;
          $.each(value.options, function (k, option) {
            input += `<div class="custom-control custom-checkbox">
                      <input type="checkbox" id="customRadio${option.id}" name="${value.name}"
                        class="custom-control-input">
                    <label class="custom-control-label"
                        for="customRadio${option.id}">${option.name}</label>
                      </div>`;
          })
          input += `</div>`;
        } else if (value.type == 4) {
          input += `<div class='form-group'>
                  <label>${value.label}</label>
                  <textarea class="form-control" id="${value.name}" name="${value.name}" placeholder="${value.placeholder}"></textarea>
                  <p id="err${value.name}" class="mt-2 mb-0 text-danger em"></p>
                </div>`;
        } else if (value.type == 5) {
          input += `<div class='form-group'>
                  <label>${value.label}</label>
                  <input type='date' class='form-control' name="${value.name}" placeholder="${value.placeholder}">
                </div>`;
        } else if (value.type == 6) {
          input += `<div class='form-group'>
                  <label>${value.label}</label>
                  <input type='time' class='form-control' name="${value.name}" placeholder="${value.placeholder}">
                </div>`;
        } else if (value.type == 7) {
          input += `<div class='form-group'>
                  <label>${value.label}</label>
                  <input type='number' class='form-control' id="${value.name}" name="${value.name}" placeholder="${value.placeholder}">
                  <p id="err${value.name}" class="mt-2 mb-0 text-danger em"></p>
                </div>`;
        }
      });

      $('#appned_input').html(input);
    });
  })

  $('body').on('keyup', '#withdraw_amount', function () {
    console.log($(this).val());
    let amount = $(this).val();
    var affiliateBalance = $("input[name='affiliate_blance']").val();
    if (amount.length > 0 && (amount <= affiliateBalance)) {
      $('.withdraw_alert_text').removeClass('d-none');
    } else {
      $('.withdraw_alert_text').addClass('d-none');
    }

    $("#receive_amount").html('');
    $("#total_charge").html('');
    $("#your_balance").html('');

    var method = $('#withdraw_method').val();
    if (amount > 0) {
      
      $.get(mainurl + '/affiliate/withdraw/balance-calculation/' + method + '/' + $(this).val(), function (data) {
        if (data == 'error') {
          $('#max_balance').removeClass('d-none');
          $('.withdraw_alert_text').addClass('d-none');
        } else {
          $('.withdraw_alert_text').removeClass('d-none');
          $('#max_balance').addClass('d-none');
          $("#receive_amount").html(data.receive_balance);
          $("#total_charge").html(data.total_charge);
          $("#your_balance").html(data.user_balance);
        }
      })
    }
  });




  $('.withdrow-status-btn').on('click', function (e) {
    e.preventDefault();
    $(this).data;
    if ($(this).data('v') == 'Approve') {
    } else {
    }

    $(".request-loader").addClass("show");
    swal({
      title: 'Are you sure to ' + $(this).data('v') + '?',
      text: "You won't be able to revert this!",
      type: 'warning',
      buttons: {
        confirm: {
          text: 'Yes, ' + $(this).data('v') + ' it!',
          className: 'btn btn-success'
        },
        cancel: {
          visible: true,
          className: 'btn btn-danger'
        }
      }
    }).then((triggerAction) => {
      if (triggerAction) {
        window.location.href = $(this).data('href');
      } else {
        swal.close();
        $(".request-loader").removeClass("show");
      }
    });
  });

});
