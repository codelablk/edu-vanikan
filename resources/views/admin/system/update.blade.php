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
        </ul>
    </div>

    <div class="row">
        <div class="col-lg-8 col-xxl-6 mx-auto">
            <div class="card">
                <div class="card-header d-block d-flex justify-content-between">
                    <h3 class=" mb-0">{{ __('Update your system') }} </h3>
                    <span>{{ __('Current verion') }} : {{ $data->version }}</span>
                </div>
                <div class="card-body">
                    <div class="alert alert-info mb-5">
                        <ul class="mb-0">
                            <li class="h4 text-danger fw-bold mb-0">
                                {{ __('Before update your system. Please take a backup.') }}
                            </li>
                            <li>
                                {{ __('Make sure your server has matched with all requirements.') }}
                                <a href="{{ route('admin.system.system_server') }}">{{ __('Check Here') }}</a>
                            </li>
                            <li>
                                {{ __('If you are using any addon make sure to update those addons after updating.') }}
                            </li>
                            <li>You must be at CourseMat version - {{ $data->version }} to use this
                                update.
                            </li>
                            <li>Please keep backup of your version - {{ $data->version }} project
                                files & database sql file of previous version.</li>
                            <li>
                                {{ __("If you didn't keep a backup, then we cannot take the responsibility for loosing data.") }}
                            </li>
                            <li class=" text-warning fw-bold">{{ __('All your customized code will be lost.') }}</li>
                        </ul>
                    </div>
                    <form action="{{ route('admin.system.update_store') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="row gutters-5">
                            <div class="col-md">

                                <div class="custom-file mr-2">
                                    <label class="custom-file-label" for="iputFile">{{ __('Choose file...') }}</label>
                                    <input type="file" class="custom-file-input" id="iputFile" name="update_file"
                                        required>
                                </div>

                                <div class="file-preview box"></div>
                            </div>
                            <div class="col-md-auto">
                                <button type="submit" class="btn btn-primary btn-block">{{ __('Update Now') }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
