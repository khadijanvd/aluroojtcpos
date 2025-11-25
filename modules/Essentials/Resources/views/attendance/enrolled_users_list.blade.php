<div class="modal-dialog" role="document">
  <div class="modal-content">
    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title">@lang('essentials::lang.enrolled_users' )</h4>
    </div>

    <div class="modal-body">
        <div class="row">
          <div class="col-md-12">
            <table class="table table-bordered table-striped table-th-skin" id="enrolled_users_table">
                <thead>
                  <tr>
                    <th>@lang('essentials::lang.user_id')</th>
                    <th>@lang('essentials::lang.role')</th>
                    <th>@lang('essentials::lang.name')</th>
                    <th>@lang('essentials::lang.password')</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td colspan="4"></td>
                  </tr>
                </tbody>
            </table>
          </div>
        </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-default" data-dismiss="modal">@lang( 'messages.close' )</button>
    </div>
</div><!-- /.modal-content -->
</div><!-- /.modal-dialog -->