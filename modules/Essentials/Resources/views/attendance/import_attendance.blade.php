<div class="row">
    <div class="col-sm-12">
        {!! Form::open(['url' => action([\Modules\Essentials\Http\Controllers\AttendanceController::class, 'importAttendance']), 'method' => 'post', 'enctype' => 'multipart/form-data' ]) !!}
            <div class="row">
                <div class="col-sm-6">
                <div class="col-sm-8">
                    <div class="form-group">
                        {!! Form::label('name', __( 'product.file_to_import' ) . ':') !!}
                        {!! Form::file('attendance', ['accept'=> '.xls', 'required' => 'required']); !!}
                      </div>
                </div>
                <div class="col-sm-4">
                <br>
                    <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-text-white tw-dw-btn-sm">@lang('messages.submit')</button>
                </div>
                </div>
            </div>

        {!! Form::close() !!}
        <br><br>
        <div class="row">
            <div class="col-sm-4">
                <a href="{{ asset('modules/essentials/files/import_attendance_template.xls') }}" class="tw-dw-btn tw-dw-btn-success tw-text-white tw-dw-btn-sm" download><i class="fa fa-download"></i> @lang('lang_v1.download_template_file')</a>
                <a href="{{ asset('files/zktecho-api.zip') }}" class="tw-dw-btn tw-dw-btn-success tw-text-white tw-dw-btn-sm" download><i class="fa fa-download"></i> @lang('lang_v1.download_zktecho_api')</a>
            </div>
            @php
                 $settings = request()->session()->get('business.essentials_settings');
                 $settings = ! empty($settings) ? json_decode($settings, true) : [];   
            @endphp
            @if(!empty($settings['attendence_terminal_api_key']) && !empty($settings['attendence_terminal_api_secret']))
            <div class="col-sm-2">
                <b>Attendence Terminal Options:</b>
            </div>
            <div class="col-sm-2">
                <input type="hidden" id='terminal_api_key' value="{{$settings['attendence_terminal_api_key']}}">
                <input type="hidden" id='terminal_api_secret' value="{{$settings['attendence_terminal_api_secret']}}">
                <button class="btn btn-success sync_attendance">@lang('essentials::lang.sync_attendance') <i class="hide fas fa-sync fa-spin fa-fw"></i></button>
            </div>
            <div class="col-sm-2">
                <button class="btn btn-success clear_attendance">@lang('essentials::lang.clear_attendance') <i class="hide fas fa-sync fa-spin fa-fw"></i></button>
            </div>
            <div class="col-sm-2">
                <button class="btn btn-success show_enrolled_users" data-container="#enrolled_users_list">@lang('essentials::lang.show_enrolled_users') <i class="hide fas fa-sync fa-spin fa-fw"></i></button>
                <div class="modal fade" id="enrolled_users_list" tabindex="-1" role="dialog" 
                    aria-labelledby="gridSystemModalLabel">
                    @include('essentials::attendance.enrolled_users_list')    
                </div>
            </div>
            @endif
        </div>

        <div class="row">
            <div class="col-md-12">
                <table class="table" width="100%">
                    <tr>
                        <th>@lang('lang_v1.col_no')</th>
                        <th>@lang('lang_v1.col_name')</th>
                        <th>@lang('lang_v1.instruction')</th>
                    </tr>
                    <tr>
                        <td>1</td>
                        <td>@lang('business.email') <small class="text-muted">(@lang('lang_v1.required'))</small></td>
                        <td>{!! __('essentials::lang.email_ins') !!}</td>
                    </tr>
                    <tr>
                        <td>2</td>
                        <td>@lang('essentials::lang.clock_in_time') <small class="text-muted">(@lang('lang_v1.required'))</small></td>
                        <td>{!! __('essentials::lang.clock_in_time_ins') !!} ({{\Carbon::now()->toDateTimeString()}})</td>
                    </tr>
                    <tr>
                        <td>3</td>
                        <td>@lang('essentials::lang.clock_out_time') <small class="text-muted">(@lang('lang_v1.optional'))</small></td>
                        <td>{!! __('essentials::lang.clock_out_time_ins') !!} ({{\Carbon::now()->toDateTimeString()}})</td>
                    </tr>
                    <tr>
                        <td>4</td>
                        <td>@lang('essentials::lang.clock_in_note') <small class="text-muted">(@lang('lang_v1.optional'))</small></td>
                        <td>&nbsp;</td>
                    </tr>
                    <tr>
                        <td>5</td>
                        <td>@lang('essentials::lang.clock_out_note') <small class="text-muted">(@lang('lang_v1.optional'))</small></td>
                        <td>&nbsp;</td>
                    </tr>
                    <tr>
                        <td>6</td>
                        <td>@lang('essentials::lang.ip_address') <small class="text-muted">(@lang('lang_v1.optional'))</small></td>
                        <td>&nbsp;</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>