@component('components.widget', ['title' => __('essentials::lang.hrm_details')])
<div class="row">
	<div class="col-md-6">
		<div class="form-group">
              {!! Form::label('essentials_department_id', __('essentials::lang.department') . ':') !!}
              <div class="form-group">
                  {!! Form::select('essentials_department_id', $departments, !empty($user->essentials_department_id) ? $user->essentials_department_id : null, ['class' => 'form-control select2', 'style' => 'width: 100%;', 'placeholder' => __('messages.please_select') ]); !!}
              </div>
          </div>
	</div>
	<div class="col-md-6">
		<div class="form-group">
            {!! Form::label('essentials_designation_id', __('essentials::lang.designation') . ':') !!}
            <div class="form-group">
                {!! Form::select('essentials_designation_id', $designations, !empty($user->essentials_designation_id) ? $user->essentials_designation_id : null, ['class' => 'form-control select2', 'style' => 'width: 100%;', 'placeholder' => __('messages.please_select') ]); !!}
            </div>
        </div>
	</div>
    <div class="col-md-6">
		<div class="form-group">
            {!! Form::label('essentials_attendence_uid', __('essentials::lang.essentials_attendence_uid') . ':') !!}
            <div class="form-group">
                {!! Form::text('essentials_attendence_uid', !empty($user->essentials_attendence_uid) ? $user->essentials_attendence_uid : null, ['class' => 'form-control', 'style' => 'width: 100%;', 'placeholder' => __('essentials::lang.essentials_attendence_uid') ]); !!}
            </div>
        </div>
	</div>
    @php
        $settings = request()->session()->get('business.essentials_settings');
        $settings = ! empty($settings) ? json_decode($settings, true) : [];   
    @endphp
    @if(!empty($user->id) && !empty($settings['attendence_terminal_api_key']) && !empty($settings['attendence_terminal_api_secret']))
    <div class="col-md-2">
		<div class="form-group">
            <input type="hidden" id='terminal_api_key' value="{{$settings['attendence_terminal_api_key']}}">
            <input type="hidden" id='terminal_api_secret' value="{{$settings['attendence_terminal_api_secret']}}">
            {!! Form::label('enroll_user', __('essentials::lang.enroll_user') . ':') !!}
            <div class="form-group">
                <button type="button" class="btn btn-primary enroll_user">Enroll in Terminal<i class="hide fas fa-sync fa-spin fa-fw"></i></button>
            </div>
        </div>
	</div>
    <div class="col-md-3">
		<div class="form-group">
            {!! Form::label('trigger_enroll_finger', __('essentials::lang.trigger_enroll_finger') . ':') !!}
            <div class="form-group">
                <button type="button" class="btn btn-primary trigger_enroll_finger">Enroll Finger<i class="hide fas fa-sync fa-spin fa-fw"></i></button>
            </div>
        </div>
	</div>
    @endif
</div>
@endcomponent
@component('components.widget', ['title' => __('essentials::lang.payroll')])
<div class="row">
    <div class="col-md-4">
        {!! Form::label('location_id', __('lang_v1.primary_work_location') . ':') !!}
        {!! Form::select('location_id', $locations, !empty($user->location_id) ? $user->location_id : null, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select')]); !!}
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <div class="multi-input">
                {!! Form::label('essentials_salary', __('essentials::lang.salary') . ':') !!}
                <br/>
                {!! Form::number('essentials_salary', !empty($user->essentials_salary) ? $user->essentials_salary : null, ['class' => 'form-control width-40 pull-left', 'placeholder' => __('essentials::lang.salary')]); !!}

                {!! Form::select('essentials_pay_period', ['month' => __('essentials::lang.per'). ' '.__('lang_v1.month'), 'week' => __('essentials::lang.per'). ' '.__('essentials::lang.week'), 'day' => __('essentials::lang.per'). ' '.__('lang_v1.day')], !empty($user->essentials_pay_period) ? $user->essentials_pay_period : null, ['class' => 'form-control width-60 pull-left']); !!}
            </div>
        </div>
    </div>
    <div class="form-group col-md-4">
        {!! Form::label('pay_components', __('essentials::lang.pay_components') . ':') !!}
        {!! Form::select('pay_components[]', $pay_comoponenets, !empty($allowance_deduction_ids) ? $allowance_deduction_ids : [], ['class' => 'form-control select2', 'multiple' ]); !!}
    </div>
</div>
@endcomponent