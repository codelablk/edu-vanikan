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
        <h4 class="page-title">{{ __('Server Status') }}</h4>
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
                <a href="#">{{ __('Server Status') }}</a>
            </li>
        </ul>
    </div>
    <div class="row">
        <div class="col-lg-10 col-xxl-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h3 class="h3 mb-0">{{ __('Server information') }}</h3>
                </div>
                <div class="card-body">
                    <table class="table table-striped ">
                        <thead>
                            <tr>
                                <th>{{ __('Name') }}</th>
                                <th data-breakpoints="lg">{{ __('Current Version') }}</th>
                                <th data-breakpoints="lg">{{ __('Required Version') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Php versions</td>
                                <td>{{ phpversion() }}</td>
                                <td>8.1</td>
                                <td>
                                    @if (floatval(phpversion()) >= 8.1)
                                        <i class="far fa-check text-success"></i>
                                    @else
                                        <i class="far fa-times text-danger"></i>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>MySQL</td>
                                <td>
                                    @php
                                        $results = DB::select(DB::raw('select version()'));
                                        $mysql_version = $results[0]->{'version()'};
                                    @endphp
                                    {{ $mysql_version }}
                                </td>
                                <td>8.0+</td>
                                <td>
                                    @if (floatval(explode('-', $mysql_version)[0]) >= 8.0)
                                        <i class="far fa-check text-success"></i>
                                    @else
                                        <i class="far fa-times text-danger"></i>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h3 class="h3 mb-0">{{ __('php.ini Config') }}</h3>
                </div>
                <div class="card-body">
                    <table class="table table-striped ">
                        <thead>
                            <tr>
                                <th>{{ __('Config Name') }}</th>
                                <th data-breakpoints="lg">{{ __('Current') }}</th>
                                <th data-breakpoints="lg">{{ __('Recommended') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>file_uploads</td>
                                <td>
                                    @if (ini_get('file_uploads') == 1)
                                        On
                                    @else
                                        Off
                                    @endif
                                </td>
                                <td>On</td>
                                <td>
                                    @if (ini_get('file_uploads') == 1)
                                        <i class="far fa-check text-success"></i>
                                    @else
                                        <i class="far fa-times text-danger"></i>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>max_file_uploads</td>
                                <td>
                                    {{ ini_get('max_file_uploads') }}
                                </td>
                                <td>20+</td>
                                <td>
                                    @if (ini_get('max_file_uploads') >= 20)
                                        <i class="far fa-check text-success"></i>
                                    @else
                                        <i class="far fa-times text-danger"></i>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>upload_max_filesize</td>
                                <td>
                                    {{ ini_get('upload_max_filesize') }}
                                </td>
                                <td>200M+</td>
                                <td>
                                    @php
                                        $upload_max_filesize = ini_get('upload_max_filesize');
                                        $unit = strtoupper(substr($upload_max_filesize, -1));
                                        $value = (int) str_replace(['M', 'G'], '', $upload_max_filesize);

                                    @endphp
                                    @if (($unit == 'G' && $value >= 1) || ($unit == 'M' && $value >= 200))
                                        <i class="far fa-check text-success"></i>
                                    @else
                                        <i class="far fa-times text-danger"></i>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>post_max_size</td>
                                <td>
                                    {{ ini_get('post_max_size') }}
                                </td>
                                <td>128M+</td>
                                <td>
                                    @php
                                        $post_max_filesize = ini_get('post_max_size');
                                        $unitp = strtoupper(substr($post_max_filesize, -1));
                                        $valuep = (int) str_replace(['M', 'G'], '', $post_max_filesize);

                                    @endphp
                                    @if (($unitp == 'G' && $valuep >= 1) || ($unitp == 'M' && $valuep >= 128))
                                        <i class="far fa-check text-success"></i>
                                    @else
                                        <i class="far fa-times text-danger"></i>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>allow_url_fopen</td>
                                <td>
                                    @if (ini_get('allow_url_fopen') == 1)
                                        On
                                    @else
                                        Off
                                    @endif
                                </td>
                                <td>On</td>
                                <td>
                                    @if (ini_get('allow_url_fopen') == 1)
                                        <i class="far fa-check text-success"></i>
                                    @else
                                        <i class="far fa-times text-danger"></i>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>max_execution_time</td>
                                <td>
                                    @if (ini_get('max_execution_time') == '-1')
                                        Unlimited
                                    @else
                                        {{ ini_get('max_execution_time') }}
                                    @endif
                                </td>
                                <td>600+</td>
                                <td>
                                    @if (ini_get('max_execution_time') == -1 || ini_get('max_execution_time') >= 600)
                                        <i class="far fa-check text-success"></i>
                                    @else
                                        <i class="far fa-times text-danger"></i>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>max_input_time</td>
                                <td>
                                    @if (ini_get('max_input_time') == '-1')
                                        Unlimited
                                    @else
                                        {{ ini_get('max_input_time') }}
                                    @endif
                                </td>
                                <td>60</td>
                                <td>
                                    @if (ini_get('max_input_time') == -1 || ini_get('max_input_time') >= 60)
                                        <i class="far fa-check text-success"></i>
                                    @else
                                        <i class="far fa-times text-danger"></i>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>max_input_vars</td>
                                <td>
                                    {{ ini_get('max_input_vars') }}
                                </td>
                                <td>1000+</td>
                                <td>
                                    @if (ini_get('max_input_vars') >= 1000)
                                        <i class="far fa-check text-success"></i>
                                    @else
                                        <i class="far fa-times text-danger"></i>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>memory_limit</td>
                                <td>
                                    @if (ini_get('memory_limit') == '-1')
                                        Unlimited
                                    @else
                                        {{ ini_get('memory_limit') }}
                                    @endif
                                </td>
                                <td>256M+</td>
                                <td>
                                    @php
                                        $memory_limit = ini_get('memory_limit');
                                        if (preg_match('/^(\d+)(.)$/', $memory_limit, $matches)) {
                                            if ($matches[2] == 'G') {
                                                $memory_limit = $matches[1] * 1024 * 1024 * 1024; // nnnM -> nnn GB
                                            } elseif ($matches[2] == 'M') {
                                                $memory_limit = $matches[1] * 1024 * 1024; // nnnM -> nnn MB
                                            } elseif ($matches[2] == 'K') {
                                                $memory_limit = $matches[1] * 1024; // nnnK -> nnn KB
                                            }
                                        }
                                    @endphp
                                    @if (ini_get('memory_limit') == -1 || $memory_limit >= 256 * 1024 * 1024)
                                        <i class="far fa-check text-success"></i>
                                    @else
                                        <i class="far fa-times text-danger"></i>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h3 class="h3 mb-0">{{ __('Extensions information') }}</h3>
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('Extension Name') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        @php
                            $loaded_extensions = get_loaded_extensions();
                            $required_extensions = [
                                'bcmath',
                                'ctype',
                                'json',
                                'mbstring',
                                'zip',
                                'zlib',
                                'openssl',
                                'tokenizer',
                                'xml',
                                'dom',
                                'curl',
                                'fileinfo',
                                'gd',
                                'pdo_mysql',
                            ];
                        @endphp
                        <tbody>
                            @foreach ($required_extensions as $extension)
                                <tr>
                                    <td>{{ $extension }}</td>
                                    <td>
                                        @if (in_array($extension, $loaded_extensions))
                                            <i class="far fa-check text-success"></i>
                                        @else
                                            <i class="far fa-times text-danger"></i>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h3 class="h3 mb-0">{{ __('Filesystem Permissions') }}</h3>
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('File or Folder') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        @php
                            $required_paths = [
                                '.env',
                                'public',
                                'app/Providers',
                                'app/Http/Controllers',
                                'storage',
                                'resources/views',
                            ];
                        @endphp
                        <tbody>
                            @foreach ($required_paths as $path)
                                <tr>
                                    <td>{{ $path }}</td>
                                    <td>
                                        @if (is_writable(base_path($path)))
                                            <i class="far fa-check text-success"></i>
                                        @else
                                            <i class="far fa-times text-danger"></i>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
