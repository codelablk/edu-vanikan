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

            .swal-modal .swal-text {
                text-align: center !important;
            }
        </style>
    @endsection
@endif

@section('styles')
    <style>
        .custom-file {
            width: inherit;
        }
    </style>
@endsection
@section('content')
    <div class="page-header">
        <h4 class="page-title">{{ __('Plugins Management') }}</h4>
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
                <a href="#">{{ __('Plugins') }}</a>
            </li>


        </ul>
    </div>
    <div class="row">
        <div class="col-md-12">

            <div class="card p-3">

                <div class="card-body">
                    <h2>{{ 'Upload Plugin' }}</h2>
                    <p class="pb-0">
                        {{ 'If you have a plugin in a .zip format, you may install it by uploading it here.' }}</p>

                    <form class="d-flex justify-content-start align-items-center"
                        action="{{ route('admin.plugins.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="custom-file mr-2">
                            <input type="file" class="custom-file-input" id="iputFile" name="plugin_file" required>
                            <label class="custom-file-label" for="iputFile">{{ __('Choose file...') }}</label>
                        </div>

                        <button class="btn  btn-primary ">{{ 'Upload' }}</button>
                    </form>
                    @error('plugin_file')
                        <p class="pl-2 text-danger">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>


    </div>

    <div class="row">
        <div class="col-12 mb-3">
            <h2>
                {{ 'Default/Installed Plugins' }}
            </h2>

        </div>
        @foreach ($pluginList as $plugin)
            <div class="col-lg-3 col-md-6">
                <div class="card @if ($plugin->status) card-light @else card-warning @endif  card-round">
                    <div class="card-header d-flex justify-content-between ">
                        <div>
                            <h2 class="d-inline-block mb-0">{{ $plugin->name }}</h2>
                            <span class="mb-0 font-monospace text-info fw-bold">({{ $plugin->version }})</span>
                        </div>
                        <div
                            class="badge align-self-center {{ $plugin->type == 0 ? 'badge-info' : 'badge-success' }} mb-2">
                            {{ $plugin->type == 0 ? 'Default' : 'Installed' }}
                        </div>
                    </div>
                    <div class="card-body">
                        <p>
                            {{ $plugin->description }}
                        </p>
                    </div>
                    <div class="card-footer text-center">
                        <button class="statusbtn btn btn-sm {{ $plugin->status ? 'btn-danger' : 'btn-dark' }}  btn-rounded"
                            data-status="{{ $plugin->status ? 1 : 0 }}" data-plugintype="{{ $plugin->type }}"
                            data-plugin="{{ $plugin->name }}">
                            {{ $plugin->status ? __('Deactivate') : __('Active') }}
                        </button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
@section('scripts')
    <script>
        (function($) {
            "use strict";
            $('.statusbtn').on('click', function(e) {
                e.preventDefault();
                var el = $(this);
                let allData = el.data();

                e.preventDefault();
                $(".request-loader").addClass("show");

                let swalTitle = allData.status == 1 ? "Are you sure to deactivate " + allData.plugin +
                    " plugin ?" :
                    "Are you sure to active " + allData.plugin + " plugin ?";

                let swalText = allData.status == 1 ? 'It will disabled the features you are enjoying from ' +
                    allData.plugin + "  plugin! " : "You are activating a new plugin...";

                let swalbtnText = allData.status == 1 ? 'Yes, deactivate it!' : 'Yes, active it!';
                swal({
                    title: swalTitle,
                    text: swalText,
                    // type: 'warning',
                    icon: 'warning',
                    buttons: {
                        confirm: {
                            text: swalbtnText,
                            className: 'btn btn-primary'
                        },
                        cancel: {
                            visible: true,
                            className: 'btn btn-danger'
                        }
                    }
                }).then((Delete) => {
                    if (Delete) {
                        // $(this).parent(".statusform").trigger('submit');
                        $.ajax({
                            url: "{{ route('admin.plugins.change_status') }}",
                            type: "post",
                            data: {
                                plugin: allData.plugin,
                                status: allData.status,
                            },
                            success: function(data) {
                                location.reload();
                            }
                        })

                    } else {
                        swal.close();
                        $(".request-loader").removeClass("show");
                    }
                });
            });
        })(jQuery);
    </script>
@endsection
