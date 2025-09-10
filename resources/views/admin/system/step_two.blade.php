@extends('admin.layout')

@php
    $selLang = \App\Models\Language::where('code', request()->input('language'))->first();
@endphp
@if (!empty($selLang) && $selLang->rtl == 1)
    @section('styles')
        <style>
            form:not(.modal-form) input,
            form:not(.modal-form) textarea,
            form:not(.modal-form) select,
            select[name='language'] {
                direction: rtl;
            }

            form:not(.modal-form) .note-editor.note-frame .note-editing-area .note-editable {
                direction: rtl;
                text-align: right;
            }
        </style>
    @endsection
@endif

@section('content')
    <div class="page-header">
        <h4 class="page-title">{{ __('Update') }}</h4>
        <ul class="breadcrumbs">
            <li class="nav-home">
                <a href="{{ route('admin.dashboard') }}">
                    <i class="flaticon-home"></i>
                </a>
            </li>
            <li class="separator">
                <i class="flaticon-right-arrow"></i>
            </li>
            <li class="nav-item">
                <a href="#">{{ __('System') }}</a>
            </li>
            <li class="separator">
                <i class="flaticon-right-arrow"></i>
            </li>
            <li class="nav-item">
                <a href="#">{{ __('Update') }}</a>
            </li>

            <li class="separator">
                <i class="flaticon-right-arrow"></i>
            </li>
            <li class="nav-item">
                <a href="#">{{ __('Step-two') }}</a>
            </li>
        </ul>
    </div>

    <div class="row">

        <div class="col-lg-8 col-xxl-6 mx-auto">

            <div class="card">
                <form action="{{ route('admin.system.update.replace_code') }}" method="get">
                    @csrf
                    <div class="card-header">
                        <strong>Enter Your Website Host</strong> (By default the updater has detected the host. But if it
                        detects wrong, then please correct it.)
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <?php
                            $host = $_SERVER['HTTP_HOST'];
                            ?>
                            <input class="form-control" type="text" name="website_host" id="website_host"
                                value="<?php echo $host; ?>" placeholder="Enter Your Website Host" />

                            <p class="text-info">** If you give incorrect website host, then 404 error will be shown
                                throughout the whole website</p>
                        </div>
                        <div class="alert alert-info">
                            <strong>Hint</strong><br>
                            <ul style="margin-bottom: 0px;">
                                <li>if your website URL is <code style="color: #ff3737;">https://example.com/</code> , then
                                    host will be <code style="color: #ff3737;">emaple.com</code></li>
                                <li>if your website URL is <code
                                        style="color: #ff3737;">https://subdomain.example.com/</code> , then host will be
                                    <code style="color: #ff3737;">subdomain.example.com</code>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-footer text-center">
                        <button class="btn btn-success" type="submit">Upgrade to {{ $version->version }}</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection
