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
                <a href="#">{{ __('Step-one') }}</a>
            </li>
        </ul>
    </div>

    <div class="row">
        <div class="col-lg-8 col-xxl-6 mx-auto">

            <div class="card">
                <div class="card-header">
                    <h2>{{ __('Must Read Before Proceed') }}</h2>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning">
                        <ul>
                            <li class="h5">You must be at CourseMat version - {{ $data->previous_version }} to use this
                                updater.
                            </li>
                            <li class="h5">Please keep backup of your version - {{ $data->previous_version }} project
                                files &
                                database sql file of previous version.</li>
                            <li class="h5">
                                {{ __("If you didn't keep a backup, then we cannot take the responsibility for loosing data.") }}
                            </li>
                            <li class=" h5">{{ __('All your customized code will be lost.') }}</li>
                        </ul>
                    </div>
                </div>
                <div class="card-footer text-center">
                    <a class="btn btn-success"
                        href="{{ route('admin.system.update.step_two') }}">{{ __('I Have Read') }}</a>
                    <p class="text-danger mb-0">
                        <small>{{ __('After clicking this button, some updater codes will be injected into your project') }}</small>
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
