@extends('layouts.app')

@section('title', __('accounting::lang.profit_loss'))

@section('content')

@include('accounting::layouts.nav')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>@lang( 'accounting::lang.profit_loss' )</h1>
</section>

<section class="row" style="padding:15px">

    <div class="col-md-3 no-print">
        <div class="form-group">
            {!! Form::label('date_range_filter', __('report.date_range') . ':') !!}
            {!! Form::text('date_range_filter', null, 
                ['placeholder' => __('lang_v1.select_a_date_range'), 
                'class' => 'form-control', 'readonly', 'id' => 'date_range_filter']); !!}
        </div>
    </div>
    <div class="clearfix"></div>
    <div class="col-md-6 col-md-offset-3">
        <div class="box box-primary">
            <div class="box-header with-border text-center">
                <h2 class="box-title">@lang( 'accounting::lang.profit_loss')</h2>
                <p>{{@format_date($start_date)}} ~ {{@format_date($end_date)}}</p>
            </div>

            <div class="box-body">
                @php
                    $gross_profit_loss = 0;
                    $gross_profit_loss = 0;
                    $total_income = 0;
                    $total_cos = 0;
                    $total_expense = 0;
                @endphp
                    <table class="table table-stripped table-bordered">
                        {{-- Income --}}
                        <tr>
                            <th class="success h4">@lang( 'accounting::lang.income')</th>
                            <th class="success"></th>
                        </tr>
                        @foreach($incomes as $income)
                            <tr>
                              <td>{{$income->name}}</td>
                              <td>@format_currency($income->balance)</td>  
                            </tr>
                            @php
                                $total_income += $income->balance;
                                $gross_profit_loss += $income->balance;
                                $net_profit_loss += $income->balance;
                            @endphp
                        @endforeach
                        <tr>
                            <th class="text-right"></th>
                            <th class="success">@format_currency($total_income)</th>
                        </tr>
                        <tr>
                            <th></th>
                            <th></th>
                        </tr>    
                        {{-- Expenses --}}
                        <tr>
                            <th class="danger h4">@lang( 'accounting::lang.cost_of_sale')</th>
                            <th class="danger"></th>
                        </tr>
                        @foreach($cost_of_sales as $cos)
                            <tr>
                            <td>{{$cos->name}}</td>
                            <td>@format_currency($cos->balance)</td>  
                            </tr>
                            @php
                                $total_cos += $cos->balance;
                                $gross_profit_loss -= $cos->balance;
                                $net_profit_loss -= $cos->balance;
                            @endphp
                        @endforeach
                        <tr>
                            <th></th>
                            <th class="danger">@format_currency($total_cos)</th>
                        </tr>
                        <tr>
                            <th></th>
                            <th></th>
                        </tr>    
                        {{-- Gross Profit --}}
                        <tr>
                            <th class="warning h4">@lang( 'accounting::lang.gross_profit_loss')</th>
                            <th class="warning">@format_currency($gross_profit_loss)</th>
                        </tr>
                        <tr>
                            <th></th>
                            <th></th>
                        </tr>
                        <tr>
                            <th class="danger h4">@lang( 'accounting::lang.expenses')</th>
                            <th class="danger"></th>
                        </tr>
                        @foreach($expenses as $expense)
                            <tr>
                            <td>{{$expense->name}}</td>
                            <td>@format_currency($expense->balance)</td>  
                            </tr>
                            @php
                                $total_expense += $expense->balance;
                                $net_profit_loss -= abs($expense->balance);
                            @endphp
                        @endforeach
                        <tr>
                            <th></th>
                            <th class="danger">@format_currency($total_expense)</th>
                        </tr>
                        <tr>
                            <th></th>
                            <th></th>
                        </tr>    
                        {{-- NP Profit --}}
                        <tr>
                            <th class="info h4">@lang( 'accounting::lang.net_profit_loss')</th>
                            <th class="info">@format_currency($net_profit_loss)</th>
                        </tr>
                        
                    </table>
                
            </div>

        </div>
    </div>

</section>

@stop

@section('javascript')

<script type="text/javascript">
    $(document).ready(function(){

        dateRangeSettings.startDate = moment('{{$start_date}}');
        dateRangeSettings.endDate = moment('{{$end_date}}');

        $('#date_range_filter').daterangepicker(
            dateRangeSettings,
            function (start, end) {
                $('#date_range_filter').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                apply_filter();
            }
        );
        $('#date_range_filter').on('cancel.daterangepicker', function(ev, picker) {
            $('#date_range_filter').val('');
            apply_filter();
        });

        function apply_filter(){
            var start = '';
            var end = '';

            if ($('#date_range_filter').val()) {
                start = $('input#date_range_filter')
                    .data('daterangepicker')
                    .startDate.format('YYYY-MM-DD');
                end = $('input#date_range_filter')
                    .data('daterangepicker')
                    .endDate.format('YYYY-MM-DD');
            }

            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('start_date', start);
            urlParams.set('end_date', end);
            window.location.search = urlParams;
        }
    });

</script>

@stop