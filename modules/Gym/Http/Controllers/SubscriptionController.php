<?php

namespace Modules\Gym\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use App\Contact;
use App\Utils\Util;
use Carbon\Carbon;
use App\Transaction;
use App\Business;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use App\Utils\NotificationUtil;
use App\Utils\ContactUtil;
use App\Utils\TransactionUtil;
use Modules\Hms\Notifications\CustomerNotification;
use App\Utils\ModuleUtil;
use App\Utils\ProductUtil;
use App\Utils\BusinessUtil;
use Modules\Gym\Entities\GymPackage;
use App\Account;
use App\BusinessLocation;
use App\Events\TransactionPaymentDeleted;
use Modules\Gym\Entities\GymClass;

class SubscriptionController extends Controller
{
    protected $commonUtil;
    protected $notificationUtil;
    protected $contactUtil;
    protected $transactionUtil;
    protected $dummyPaymentLine;
    protected $productUtil;
    protected $businessUtil;
    protected $moduleUtil;

    public function __construct(
        Util $commonUtil,
        NotificationUtil $notificationUtil,
        ContactUtil $contactUtil,
        TransactionUtil $transactionUtil,
        ModuleUtil $moduleUtil,
        ProductUtil $productUtil,
        BusinessUtil $businessUtil,

    ) {
        $this->commonUtil = $commonUtil;
        $this->notificationUtil = $notificationUtil;
        $this->contactUtil = $contactUtil;
        $this->transactionUtil = $transactionUtil;
        $this->moduleUtil = $moduleUtil;
        $this->productUtil = $productUtil;
        $this->businessUtil = $businessUtil;

        $this->dummyPaymentLine = [
            'method' => 'cash',
            'amount' => 0,
            'note' => '',
            'card_transaction_number' => '',
            'card_number' => '',
            'card_type' => '',
            'card_holder_name' => '',
            'card_month' => '',
            'card_year' => '',
            'card_security' => '',
            'cheque_number' => '',
            'bank_account_number' => '',
            'is_return' => 0,
            'transaction_no' => '',
        ];
    }
    
    /**
     * Display a listing of the resource.
     * @return Renderable
     */

    public function index(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        if (request()->ajax()) {
            $payment_types = $this->transactionUtil->payment_types(null, true, $business_id);

            $subscriptions = Transaction::where('transactions.business_id', $business_id)
                ->with(['payment_lines'])
                ->leftjoin('contacts as c', 'transactions.contact_id', '=', 'c.id')
                ->leftJoin('gym_packages AS gp', 'transactions.gym_package_id', '=', 'gp.id')
                ->where('transactions.type', 'gym_subscription')
                ->select('gp.name as p_name', 'transactions.*', 'c.name as c_name', DB::raw('(SELECT SUM(IF(TP.is_return = 1,-1*TP.amount,TP.amount)) FROM transaction_payments AS TP WHERE
                        TP.transaction_id=transactions.id) as total_paid'));

                if($request->customer_id){
                    $subscriptions->where('c.id',$request->customer_id);
                }

                if($request->package_id){
                    $subscriptions->where('transactions.gym_package_id',$request->package_id);
                }

                if($request->payment_status){
                    $subscriptions->where('transactions.payment_status',$request->payment_status);
                }         

                if (! empty($request->start_date) && ! empty($request->end_date)) {
                    $start = $request->start_date;
                    $end = $request->end_date;
                    $subscriptions->whereDate('transactions.transaction_date', '>=', $start)->whereDate('transactions.transaction_date', '<=', $end);
                }
                $subscriptions->orderBy('id', 'desc');

            return Datatables::of($subscriptions)
                   ->addColumn(
                    'action',
                    function ($row) {
                        $html = '<div class="btn-group">
                                    <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline  tw-dw-btn-info tw-w-max dropdown-toggle" 
                                        data-toggle="dropdown" aria-expanded="false">'.
                                        __('messages.actions').
                                        '<span class="caret"></span><span class="sr-only">Toggle Dropdown
                                        </span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-left" role="menu">';

                        if (auth()->user()->can('sell.view') || auth()->user()->can('direct_sell.view') || auth()->user()->can('view_own_sell_only')) {
                            $html .= '<li><a href="#" data-href="'.action([\Modules\Gym\Http\Controllers\SubscriptionController::class, 'show'], [$row->id]).'" class="btn-modal" data-container=".view_modal"><i class="fas fa-eye" aria-hidden="true"></i> '.__('messages.view').'</a></li>';
                        }
                       
                        if (auth()->user()->can('sell.update')) {
                            $html .= '<li><a href="'.action([\Modules\Gym\Http\Controllers\SubscriptionController::class, 'edit'], [$row->id]).'"><i class="fas fa-edit"></i> '.__('messages.edit').'</a></li>';
                        }

                        $delete_link = '<li><a href="'.action([\Modules\Gym\Http\Controllers\SubscriptionController::class, 'destroy'], [$row->id]).'" class="delete-subscription"><i class="fas fa-trash"></i> '.__('messages.delete').'</a></li>';
                        if (auth()->user()->can('sell.delete')) {
                            $html .= $delete_link;
                        }

                        if (auth()->user()->can('print_invoice')) {
                            $html .= '<li><a href="'.action([\Modules\Gym\Http\Controllers\SubscriptionController::class, 'printInvoice'], [$row->id]).'"><i class="fas fa-print" aria-hidden="true"></i> '.__('lang_v1.print_invoice').'</a></li>';
                        }
                        $html .= '<li class="divider"></li>';
                        
                        if (auth()->user()->can('sell.payments') ||
                            auth()->user()->can('edit_sell_payment') ||
                            auth()->user()->can('delete_sell_payment')) {
                            if ($row->payment_status != 'paid') {
                                $html .= '<li><a href="'.action([\App\Http\Controllers\TransactionPaymentController::class, 'addPayment'], [$row->id]).'" class="add_payment_modal"><i class="fas fa-money-bill-alt"></i> '.__('purchase.add_payment').'</a></li>';
                            }

                            $html .= '<li><a href="'.action([\App\Http\Controllers\TransactionPaymentController::class, 'show'], [$row->id]).'" class="view_payment_modal"><i class="fas fa-money-bill-alt"></i> '.__('purchase.view_payments').'</a></li>';
                        }
                        $html .= '</ul></div>';

                        return $html;
                    }
                )
                ->editColumn('created_at', '{{@format_datetime($created_at)}}')
                ->editColumn(
                    'ref_no',
                    function ($row) {
                        $ref_no = $row->ref_no;
                        if (! empty($row->is_recurring)) {
                            $ref_no .= ' &nbsp;<small class="label bg-red label-round no-print" title="'.__('lang_v1.subscribed_invoice').'"><i class="fas fa-recycle"></i></small>';
                        }
                        return $ref_no;
                    }
                )
                ->editColumn(
                    'payment_status',
                    function ($row) {
                        $payment_status = Transaction::getPaymentStatus($row);

                        return (string) view('sell.partials.payment_status', ['payment_status' => $payment_status, 'id' => $row->id]);
                    }
                )
                ->addColumn('payment_methods', function ($row) use ($payment_types) {
                    $methods = array_unique($row->payment_lines->pluck('method')->toArray());
                    $count = count($methods);
                    $payment_method = '';
                    if ($count == 1) {
                        $payment_method = $payment_types[$methods[0]] ?? '';
                    } elseif ($count > 1) {
                        $payment_method = __('lang_v1.checkout_multi_pay');
                    }

                    $html = ! empty($payment_method) ? '<span class="payment-method" data-orig-value="' . $payment_method . '" data-status-name="' . $payment_method . '">' . $payment_method . '</span>' : '';

                    return $html;
                })
                ->addColumn('package', function ($row) {
                    if (!$row->gym_package_start_date) {
                        return '';
                    }
                    $startDate = $this->commonUtil->format_date($row->gym_package_start_date);
                    $endDateText = '';
                    $daysLeftText = '';
                    $daysLeftClass = 'bg-info'; // Default class
                
                    if ($row->gym_package_end_date) {
                        $gymEndDate = Carbon::parse($row->gym_package_end_date);
                
                        // Calculate days left
                        $daysLeft = $gymEndDate->isPast() ? 0 : $gymEndDate->diffInDays(Carbon::now());
                        $endDateText = $this->commonUtil->format_date($gymEndDate);
                
                        // Determine days left or expiration status
                        if ($gymEndDate->isPast()) {
                            $daysLeftText = __('gym::lang.expired');
                            $daysLeftClass = 'tw-bg-red-400';
                        } else {
                            $daysLeftText = "$daysLeft " . __('gym::lang.days_remaining');
                        }
                    } else {
                        // If gym_package_end_date is null, show "Lifetime"
                        $endDateText = __('gym::lang.lifetime');
                        $daysLeftText = __('gym::lang.lifetime');
                    }

                      // Check if the package has not started yet
                      if (Carbon::parse($row->gym_package_start_date)->isAfter(Carbon::now())) {
                        $daysLeft = Carbon::parse($row->gym_package_start_date)->diffInDays(Carbon::now());
                        $daysLeftText = __('gym::lang.start_in') . ' ' . $daysLeft . ' ' . __('gym::lang.days');
                        $daysLeftClass = 'bg-info';
                    }
                
                    // Format the HTML output
                    return '
                        <div>
                            <p class="text-muted">' . e($row->p_name) . '</p>
                            <p class="text-muted">' . $startDate . ' - ' . $endDateText . '</p>
                            <span class="label ' . $daysLeftClass . '">' . $daysLeftText . '</span>
                        </div>
                    ';
                })
                ->editColumn(
                    'final_total',
                    '<span class="final-total" data-orig-value="{{$final_total}}">@format_currency($final_total)</span>'
                )
                ->editColumn(
                    'total_paid',
                    '<span class="total-paid" data-orig-value="{{$total_paid}}">@format_currency($total_paid)</span>'
                )
                ->addColumn('total_remaining', function ($row) {
                    $total_remaining = $row->final_total - $row->total_paid;
                    $total_remaining_html = '<span class="payment_due" data-orig-value="' . $total_remaining . '">' . $this->transactionUtil->num_f($total_remaining, true) . '</span>';

                    return $total_remaining_html;
                })
                ->rawColumns(['action', 'ref_no','created_at', 'payment_status', 'payment_methods', 'final_total', 'total_paid', 'total_remaining', 'package'])
                ->make(true);
        }

        $customers = Contact::customersDropdown($business_id, false);

        $packages = GymPackage::get()->pluck('name', 'id');

        return view('gym::subscription.index', compact('customers', 'packages'));
    }

    public function add_subscription($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'gym_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $contact = Contact::findOrFail($id);

        $customer_due = $this->transactionUtil->getContactDue($contact->id, $business_id);

        $customer_due = $customer_due != 0 ? $this->transactionUtil->num_f($customer_due, true) : '';

        $packages = GymPackage::where('business_id', $business_id)->get();

        $business_locations = BusinessLocation::forDropdown($business_id, false, true);
        $bl_attributes = $business_locations['attributes'];
        $business_locations = $business_locations['locations'];

        $default_location = null;
        foreach ($business_locations as $id => $name) {
            $default_location = BusinessLocation::findOrFail($id);
            break;
        }

        $payment_line = $this->dummyPaymentLine;
        $payment_types = $this->productUtil->payment_types($default_location->id, true, $business_id);
        $change_return = $this->dummyPaymentLine;
        $accounts = [];
        if ($this->moduleUtil->isModuleEnabled('account')) {
            $accounts = Account::forDropdown($business_id, true, false, true);
        }

        return view('gym::subscription.add', compact('business_locations', 'bl_attributes', 'default_location', 'contact', 'customer_due', 'packages', 'payment_line', 'payment_types', 'change_return', 'accounts'));
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'gym_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $types = [];
        if (auth()->user()->can('customer.create')) {
            $types['customer'] = __('report.customer');
        }

        $packages = GymPackage::where('business_id', $business_id)->get();

        $business_locations = BusinessLocation::forDropdown($business_id, false, true);
        $bl_attributes = $business_locations['attributes'];
        $business_locations = $business_locations['locations'];

        $default_location = null;
        foreach ($business_locations as $id => $name) {
            $default_location = BusinessLocation::findOrFail($id);
            break;
        }

        $payment_line = $this->dummyPaymentLine;
        $payment_types = $this->productUtil->payment_types($default_location->id, true, $business_id);
        $change_return = $this->dummyPaymentLine;
        $accounts = [];
        if ($this->moduleUtil->isModuleEnabled('account')) {
            $accounts = Account::forDropdown($business_id, true, false, true);
        }

        return view('gym::subscription.create', compact('business_locations', 'bl_attributes', 'default_location', 'types', 'packages', 'payment_line', 'payment_types', 'change_return', 'accounts'));
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {

        // return $request;
        $business_id = request()->session()->get('user.business_id');


        DB::beginTransaction();

        try {

            $business_id = request()->session()->get('user.business_id');

            $busines = Business::findOrFail($business_id);

            $prefix = json_decode($busines->hms_settings)->prefix ?? null;

            $ref_no = null;

            $ref_count = $this->commonUtil->setAndGetReferenceCount("gym", $business_id);
            //Generate reference number
            $ref_no = $this->commonUtil->generateReferenceNumber('gym', $ref_count, $business_id, $prefix);

            // $subscription_no = null;
            // //Generate reference number
            // if (!empty($input['is_recurring'])) {
            //     //Update reference count
            //     $ref_count = $this->commonUtil->setAndGetReferenceCount('subscription');
            //     $input['subscription_no'] = $this->commonUtil->generateReferenceNumber('subscription', $ref_count);
            // }

            // store in transsaction discount_amount
            $transaction = new Transaction();
            $transaction->business_id = $business_id;
			$transaction->location_id = $request->location_id;
            $transaction->type = 'gym_subscription';
            $transaction->status = 'final';
            $transaction->contact_id = $request->contact_id;
            $transaction->created_by = auth()->user()->id;
            $transaction->ref_no = $ref_no;
            // $transaction->subscription_no = $subscription_no;
            $transaction->is_recurring = !empty($request->is_recurring) ? $request->is_recurring : 0;
            $transaction->recur_interval = ! empty($request->recur_interval) ? $request->recur_interval : 1;
            $transaction->recur_interval_type = ! empty($request->recur_interval_type) ? $request->recur_interval_type : null;
            $transaction->subscription_repeat_on = ! empty($request->subscription_repeat_on) ? $request->subscription_repeat_on : null;
            $transaction->recur_repetitions = ! empty($request->recur_repetitions) ? $request->recur_repetitions : 0;
            $transaction->total_before_tax = (is_null($request->final_total_input) ? 0 : $request->final_total_input) + (is_null($request->total_discount) ? 0 : $request->total_discount);
            $transaction->final_total = is_null($request->final_total_input) ? 0 : $request->final_total_input;

            // $transaction->tax_amount = is_null($request->total_discount) ? 0 : $request->total_discount;

            $transaction->discount_amount = is_null($request->total_discount) ? 0 : $request->total_discount;
			$transaction->transaction_date = $this->commonUtil->uf_date($request->start_date);
            $transaction->discount_type = is_null($request->total_discount) ? null : $request->discount_type;
            $transaction->gym_package_start_date = $this->commonUtil->uf_date($request->start_date);
            $transaction->gym_package_end_date = $request->end_date == 'Lifetime' ? null : $this->commonUtil->uf_date($request->end_date);
            $transaction->gym_package_id = $request->package_id;
            $transaction->save();


            //Add change return
            $input = $request->except('_token');
            //Add change return
            $change_return = $this->dummyPaymentLine;
            if (! empty($input['payment']['change_return'])) {
                $change_return = $input['payment']['change_return'];
                unset($input['payment']['change_return']);
            }

            $change_return['amount'] = $input['change_return'] ?? 0;
            $change_return['is_return'] = 1;

            $input['payment'][] = $change_return;

            if (! empty($input['payment'])) {
                $this->transactionUtil->createOrUpdatePaymentLines($transaction, $input['payment']);
            }

            $this->transactionUtil->updatePaymentStatus($transaction->id, $transaction->final_total);

            DB::commit();


            if ($request->input('is_save_and_print') == 1) {
                $url = $this->transactionUtil->getInvoiceUrl($transaction->id, $business_id);
                return redirect()->to($url . '?print_on_load=true');
            }

            $output = [
                'success' => 1,
                'msg' => __('lang_v1.success'),
            ];

            if($request->input('from_create') == 1){
                return redirect()->action(
                    [\Modules\Gym\Http\Controllers\SubscriptionController::class, 'index']
                )
                ->with('status', $output);
            }else{
                return redirect()->action(
                    [\Modules\Gym\Http\Controllers\MemberController::class, 'index']
                )
                ->with('status', $output);
            }
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());

            $output = [
                'success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];

            return back()->with('status', $output)->withInput();
        }
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {

        $business_id = request()->session()->get('user.business_id');
        $query = Transaction::where('business_id', $business_id)
                    ->where('id', $id)
                    ->with(['contact']);

        if (! auth()->user()->can('sell.view') && ! auth()->user()->can('direct_sell.access') && auth()->user()->can('view_own_sell_only')) {
            $query->where('transactions.created_by', request()->session()->get('user.id'));
        }

        $subscription = $query->firstOrFail();


        $package = GymPackage::where('id', $subscription->gym_package_id)->first();
        $startDate = $this->transactionUtil->format_date($subscription->gym_package_start_date);
        $endDateText = '';

        if ($subscription->gym_package_end_date) {
            $gymEndDate = \Carbon::parse($subscription->gym_package_end_date);
            $endDateText = $this->transactionUtil->format_date($gymEndDate);
        } else {
            $endDateText = __('gym::lang.lifetime');
        }
    
        // Format the HTML output
        $package_name = $package->name. ' ('.$startDate . ' - ' . $endDateText.')';

        $package->classes = json_decode($package->classes);
        if(!empty((array)$package->classes)){
            $package_name .= '<br><strong>Classes:</strong>';
            foreach($package->classes as $cl){
                $class = GymClass::where('business_id', $business_id)->where('id', $cl)->first();
                $package_name .= ', '.$class->name.' ('.$this->transactionUtil->format_time($class->start_time).' - '.$this->transactionUtil->format_time($class->end_time).')';
            }
        }

        $package = [
            'name' => $package_name,
            'quantity' => 1,
            'unit_price_before_discount' => $this->transactionUtil->num_f($package->amount),
            'unit_price_inc_tax' => $this->transactionUtil->num_f($package->amount),
            'line_total' => $this->transactionUtil->num_f($package->amount),
        ];
        
        $payment_types = $this->transactionUtil->payment_types($sell->location_id, true);

        $business_details = $this->businessUtil->getDetails($business_id);
        $pos_settings = empty($business_details->pos_settings) ? $this->businessUtil->defaultPosSettings() : json_decode($business_details->pos_settings, true);
        $common_settings = session()->get('business.common_settings');

        $statuses = Transaction::sell_statuses();

        return view('gym::subscription.show')
            ->with(compact(
                'subscription',
                'package',
                'payment_types',
                'pos_settings',
                'statuses',
            ));
    }

    /**
     * RePrints invoice for Subscription
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function printInvoice(Request $request, $id)
    {
        
        $business_id = $request->session()->get('user.business_id');

        $transaction = Transaction::where('business_id', $business_id)
                        ->where('id', $id)
                        ->first();

        if (empty($transaction)) {
            return false;
        }

        $url = $this->transactionUtil->getInvoiceUrl($transaction->id, $business_id);
        
        return redirect()->to($url . '?print_on_load=true');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {

        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'gym_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $subscription = Transaction::where('business_id', $business_id)->where('id', $id)->with(['contact', 'payment_lines'])->first();

        if(empty($subscription)){
            return abort(404, 'Not Found.');
        }

        $package = GymPackage::where('id', $subscription->gym_package_id)->first();

        $types = [];
        if (auth()->user()->can('customer.create')) {
            $types['customer'] = __('report.customer');
        }

        $packages = GymPackage::where('business_id', $business_id)->get();

        $business_locations = BusinessLocation::forDropdown($business_id, false, true);
        $bl_attributes = $business_locations['attributes'];
        $business_locations = $business_locations['locations'];

        $default_location = null;
        foreach ($business_locations as $id => $name) {
            $default_location = BusinessLocation::findOrFail($id);
            break;
        }

        $payment_line = $this->dummyPaymentLine;
        $payment_types = $this->productUtil->payment_types($default_location->id, true, $business_id);
        $change_return = $this->dummyPaymentLine;
        $accounts = [];
        if ($this->moduleUtil->isModuleEnabled('account')) {
            $accounts = Account::forDropdown($business_id, true, false, true);
        }

        return view('gym::subscription.edit', compact('subscription', 'package', 'business_locations', 'bl_attributes', 'default_location', 'types', 'packages', 'payment_line', 'payment_types', 'change_return', 'accounts'));
    
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        // return $request;
        $business_id = request()->session()->get('user.business_id');

        DB::beginTransaction();

        try {

            $business_id = request()->session()->get('user.business_id');

            $transaction = Transaction::where('business_id', $business_id)->where('id', $id)->first();

            if(!empty($transaction)){
                $transaction->business_id = $business_id;
                $transaction->location_id = $request->location_id;
                $transaction->contact_id = $request->contact_id;
                $transaction->total_before_tax = (is_null($request->final_total_input) ? 0 : $request->final_total_input) + (is_null($request->total_discount) ? 0 : $request->total_discount);
                $transaction->final_total = is_null($request->final_total_input) ? 0 : $request->final_total_input;
                $transaction->discount_amount = is_null($request->total_discount) ? 0 : $request->total_discount;
                $transaction->transaction_date = $this->commonUtil->uf_date($request->start_date);
                $transaction->discount_type = is_null($request->total_discount) ? null : $request->discount_type;
                $transaction->gym_package_start_date = $this->commonUtil->uf_date($request->start_date);
                $transaction->gym_package_end_date = $request->end_date == 'Lifetime' ? null : $this->commonUtil->uf_date($request->end_date);
                $transaction->gym_package_id = $request->package_id;
                $transaction->is_recurring = !empty($request->is_recurring) ? $request->is_recurring : 0;
                $transaction->recur_interval = ! empty($request->recur_interval) ? $request->recur_interval : 1;
                $transaction->recur_interval_type = ! empty($request->recur_interval_type) ? $request->recur_interval_type : null;
                $transaction->subscription_repeat_on = ! empty($request->subscription_repeat_on) ? $request->subscription_repeat_on : null;
                $transaction->recur_repetitions = ! empty($request->recur_repetitions) ? $request->recur_repetitions : 0;
                $transaction->save();

                //Add change return
                $input = $request->except('_token');
                //Add change return
                $change_return = $this->dummyPaymentLine;
                if (! empty($input['payment']['change_return'])) {
                    $change_return = $input['payment']['change_return'];
                    unset($input['payment']['change_return']);
                }

                $change_return['amount'] = $input['change_return'] ?? 0;
                $change_return['is_return'] = 1;

                $input['payment'][] = $change_return;

                if (! empty($input['payment'])) {
                    $this->transactionUtil->createOrUpdatePaymentLines($transaction, $input['payment']);
                }

                $this->transactionUtil->updatePaymentStatus($transaction->id, $transaction->final_total);

                DB::commit();

                if ($request->input('is_save_and_print') == 1) {
                    $url = $this->transactionUtil->getInvoiceUrl($transaction->id, $business_id);
                    return redirect()->to($url . '?print_on_load=true');
                }

                $output = [
                    'success' => 1,
                    'msg' => __('lang_v1.success'),
                ];

                return redirect()->action(
                    [\Modules\Gym\Http\Controllers\SubscriptionController::class, 'index']
                )
                ->with('status', $output);
            }
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());

            $output = [
                'success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];

            return back()->with('status', $output)->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        if (!auth()->user()->can('sell.delete') && !auth()->user()->can('direct_sell.delete') && !auth()->user()->can('so.delete')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');
                //Begin transaction
                DB::beginTransaction();
            
                $transaction = Transaction::where('id', $id)
                    ->where('business_id', $business_id)
                    ->whereIn('type', ['gym_subscription'])
                    ->with(['payment_lines'])
                    ->first();

                foreach ($transaction->payment_lines as $payment) {
                    $payment->delete();
                    event(new TransactionPaymentDeleted($payment));
                }
                    
                $transaction->delete();
                
                $output = [
                    'success' => true,
                    'msg' => __('lang_v1.sale_delete_success'),
                ];

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());

                $output['success'] = false;
                $output['msg'] = trans('messages.something_went_wrong');
            }

            return $output;
        }
    }

    public function get_end_date(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        $start_date = $this->commonUtil->uf_date($request->start_date);

        $package = GymPackage::where('business_id', $business_id)->findOrFail($request->id);

        $end_date = $this->exp_date($package->duration, $start_date);

        return response()->json([
            'status' => true,
            'package' => $package,
            'end_date' => $end_date,
        ]);
    }

    public function exp_date($duration, $start_date)
    {
        $start_date =  Carbon::parse($start_date);
        $duration_key = $duration; // The selected duration key (e.g., 'monthly')

        // Calculate the end_date based on the duration
        switch ($duration_key) {
            case 'monthly':
                $end_date = $start_date->addMonth();
                break;
            case 'quarterly':
                $end_date = $start_date->addMonths(3);
                break;
            case 'half-yearly':
                $end_date = $start_date->addMonths(6);
                break;
            case 'yearly':
                $end_date = $start_date->addYear();
                break;
            case 'lifetime':
                $end_date = null; // Lifetime means no expiration
                break;
            case 'custom':
                $end_date = $start_date; // Lifetime means no expiration
                break;
            default:
                throw new \Exception('Invalid duration key');
        }

        if ($end_date === null) {
            return 'Lifetime';
        }

        // Convert the end_date to a string in the required format (Y-m-d)
        $end_date_string = $end_date->toDateString();  // Y-m-d format

        return $this->commonUtil->format_date($end_date_string);
    }
}
