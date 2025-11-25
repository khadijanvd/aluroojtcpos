@extends('layouts.app')
@section('title', __('gym::lang.attendance_report'))
@section('content')
    @include('gym::layouts.nav')
    <section class="content-header">
        <h3 class="text-muted"> @lang('gym::lang.attendance_report')</h3>
    </section>

    <!-- Main content -->
    <section class="content">

        @component('components.widget')
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    {!! Form::label('member_id', __('gym::lang.members') . ':') !!}
                    {!! Form::select('member_id', $members, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all')]); !!}
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    {!! Form::label('date_range', __('report.date_range') . ':') !!}
                    {!! Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'readonly']); !!}
                </div>
            </div>
        </div>
            <table class="table table-bordered table-striped" id="attendance_report">
                <thead>
                    <tr>
                        <th>@lang('lang_v1.date')</th>
                        <th>@lang('lang_v1.contact_id')</th>
                        <th>@lang('contact.name')</th>
                        <th>@lang('business.email')</th>
                        <th>@lang('contact.mobile')</th>
                        <th>@lang('gym::lang.in_time')</th>
                        <th>@lang('gym::lang.out_time')</th>
                    </tr>
                </thead>
            </table>
        @endcomponent

    </section>
    <!-- /.content -->
@endsection

@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            attendance_report = $('#attendance_report').DataTable({
                processing: true,
                serverSide: true,
                fixedHeader: false,
                ajax: {
                    url: "{{ action([\Modules\Gym\Http\Controllers\AttendanceController::class, 'AttendanceReport']) }}",
                    "data" : function(d) {
                        if ($('#member_id').length) {
                            d.member_id = $('#member_id').val();
                        }
                        if($('#date_range').val()) {
                            var start = $('#date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
                            var end = $('#date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
                            d.start_date = start;
                            d.end_date = end;
                        }
                    }
                },
                columns: [
                    {
                        data: 'date',
                        name: 'date'
                    },
                    {
                        data: 'cid',
                        name: 'cid'
                    },
                    {
                        data: 'name',
                        name: 'c.name'
                    },
                    {
                        data: 'email',
                        name: 'c.email'
                    },
                    {
                        data: 'mobile',
                        name: 'c.mobile'
                    },
                    {
                        data: 'in_time',
                        name: 'in_time',
                        sorting: false,
                    },
                    {
                        data: 'out_time',
                        name: 'out_time',
                        sorting: false,
                    },
                ]
            });

            $('#date_range').daterangepicker(
                dateRangeSettings,
                function (start, end) {
                    $('#date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                }
            );
            $('#date_range').on('cancel.daterangepicker', function(ev, picker) {
                $('#date_range').val('');
                attendance_report.ajax.reload();
            });

            $(document).on('change', '#member_id, #date_range', function() {
                attendance_report.ajax.reload();
            });

        });
    </script>
@endsection
