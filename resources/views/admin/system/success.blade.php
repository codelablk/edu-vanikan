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
                <a href="#">{{ __('Success') }}</a>
            </li>
        </ul>
    </div>

    <div class="row">
        <div class="col-lg-8 col-xxl-6 mx-auto">
            <div class="card">
                <div class="card-body purchase-message">

                    <div class="purchase-success">
                        <div class="icon text-success"><i class="far fa-check-circle"></i></div>
                        <h2>{{ __('Success') . '!' }}</h2>
                        <p>{{ __('Your system updated successfully') . '.' }}</p>

                        <a class="btn btn-success text-center" target="_blank" href="{{ route('front.index') }}">
                            {{ __('Go To Website') }} </a>
                    </div>

                </div>
            </div>
        </div>
    </div>
@endsection
