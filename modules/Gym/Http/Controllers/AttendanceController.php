<?php

namespace Modules\Gym\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use App\Contact;
use Yajra\DataTables\Facades\DataTables;
use App\Utils\ContactUtil;
use App\Utils\Util;
use App\Utils\ModuleUtil;
use Carbon\Carbon;
use Modules\Gym\Entities\GymAttendance;


class AttendanceController extends Controller
{
    protected $contactUtil;
    protected $commonUtil;
    protected $moduleUtil;

    public function __construct(
        ContactUtil $contactUtil,
        Util $commonUtil,
        ModuleUtil $moduleUtil,
    ) {
        $this->contactUtil = $contactUtil;
        $this->commonUtil = $commonUtil;
        $this->moduleUtil = $moduleUtil;
    }
    
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'gym_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (!auth()->user()->can('gym.manage_attendance')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {

            $query =  $query = Contact::where('contacts.business_id', $business_id)->onlyCustomers()
                ->leftJoin('gym_attendances', function ($join) {
                    $join->on('contacts.id', '=', 'gym_attendances.contact_id')
                        ->whereDate('gym_attendances.date', Carbon::today()); // Filter attendance to today's date only
                })
                ->select(['contacts.*', 'gym_attendances.date', 'gym_attendances.in_time', 'gym_attendances.out_time']);

            return Datatables::of($query)
                ->editColumn('created_at', '{{@format_date($created_at)}}')
                ->addColumn('address', '{{implode(", ", array_filter([$address_line_1, $address_line_2, $city, $state, $country, $zip_code]))}}')
                ->addColumn('in', function ($row) {
                    $html = '<a type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline' . (empty($row->in_time) ? ' tw-dw-btn-primary' : ' tw-dw-btn-info') . ' btn-modal-in" href="' . action([\Modules\Gym\Http\Controllers\AttendanceController::class, 'get_in'], ['id' => $row->id]) . '">'
                        . (empty($row->in_time) ? __('gym::lang.in_time') : $this->commonUtil->format_time($row->in_time)) . '</a>';
                    return $html;
                })
                ->addColumn('out', function ($row) {
                    $html = '<a type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline ' . (empty($row->out_time) ? ' tw-dw-btn-primary' : ' tw-dw-btn-info') . ' btn-modal-out" href="' . action([\Modules\Gym\Http\Controllers\AttendanceController::class, 'get_out'], ['id' => $row->id]) . '">'
                        . (empty($row->out_time) ? __('gym::lang.out_time') : $this->commonUtil->format_time($row->out_time)) . '</a>';
                    return $html;
                })
                ->rawColumns(['in', 'out'])

                ->make(true);
        }
        return view('gym::attendance.index');
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('gym::create');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('gym::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('gym::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        //
    }

    public function get_in($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'gym_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (!auth()->user()->can('gym.manage_attendance')) {
            abort(403, 'Unauthorized action.');
        }
        $member = Contact::findOrFail($id);
        
        $attendance = GymAttendance::where('contact_id', $id)->whereDate('date', Carbon::today())->first();

        return view('gym::attendance.in_time', compact('member', 'attendance'));
    }

    public function add_edit_in_time(Request $request)
    {

        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'gym_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if(!auth()->user()->can( 'gym.manage_attendance')){
            abort(403, 'Unauthorized action.');
        }


        try {
            GymAttendance::updateOrCreate(
                [
                    'contact_id' => $request->contact_id, // The condition for finding the existing record
                    'date' => Carbon::today()->toDateString(), // Check for today's date
                ],
                [
                    'in_time' => $this->commonUtil->uf_time($request->in_time), // The fields to update or create
                ]
            );
            return response()->json([
                'success' => 1,
                'msg' => __('lang_v1.success'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function get_out($id)
    {
        $member = Contact::findOrFail($id);

        $attendance = GymAttendance::where('contact_id', $id)->whereDate('date', Carbon::today())->first();

        return view('gym::attendance.out_time', compact('member', 'attendance'));
    }

    public function add_edit_out_time(Request $request)
    {

        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'gym_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if(!auth()->user()->can( 'gym.manage_attendance')){
            abort(403, 'Unauthorized action.');
        }

        
        try {
            GymAttendance::updateOrCreate(
                [
                    'contact_id' => $request->contact_id, // The condition for finding the existing record
                    'date' => Carbon::today()->toDateString(), // Check for today's date
                ],
                [
                    'out_time' => $this->commonUtil->uf_time($request->out_time), // The fields to update or create
                ]
            );
            return response()->json([
                'success' => 1,
                'msg' => __('lang_v1.success'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function sync_attendance(Request $request)
    {

        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'gym_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if(!auth()->user()->can( 'gym.manage_attendance')){
            abort(403, 'Unauthorized action.');
        }

        try {
            $notAllowed = $this->moduleUtil->notAllowedInDemo();
            if (! empty($notAllowed)) {
                return $notAllowed;
            }

            //Set maximum php execution time
            ini_set('max_execution_time', 0);

            $attendances = $request->get('attendance');
            $formated_data = [];

            $settings = request()->session()->get('business.gym_settings');
            $settings = ! empty($settings) ? json_decode($settings, true) : [];

            DB::beginTransaction();
            foreach ($attendances as $atten) {
                $temp = [];
                $is_clock_out = false;
                //Find User
                $contact = Contact::where('business_id', $business_id)->where('contact_id', $atten['user_id'])->first();
                if (! empty($contact)) {
                    $temp['contact_id'] = $contact->id;
                    //Clockin time / Overtime In
                    if($atten['state'] == 0 || $atten['state'] == 4){

                        $dateString = trim($atten['timestamp']);
                        // Parse the date string into a DateTime object
                        $dateTime = Carbon::createFromFormat('D, d M Y H:i:s \G\M\T', $dateString, 'GMT');
                        // Format the DateTime object into the desired format
                        $formated_date = $dateTime->format('Y-m-d');
                        $formated_in_time = $dateTime->format('H:i:s');

                        $temp['date']  = $formated_date;
                        $temp['in_time']  = $formated_in_time;
                        $temp['out_time'] = null;
                    }
                    //Clockout / Overtime Out
                    if($atten['state'] == 1 || $atten['state'] == 5){

                        $dateString = trim($atten['timestamp']);
                        // Parse the date string into a DateTime object
                        $dateTime = Carbon::createFromFormat('D, d M Y H:i:s \G\M\T', $dateString, 'GMT');
                        // Format the DateTime object into the desired format
                        $formated_date = $dateTime->format('Y-m-d');
                        $formated_out_time = $dateTime->format('H:i:s');
                        $toMatchDate = $dateTime->format('Y-m-d');
                        $toMatchTime = $dateTime->format('H:i:s');
                        $temp['in_time']  =  null;
                        $temp['out_time']  =  $formated_out_time;
                        $temp['date']  =  $formated_date;

                        $matchingIndexes = array_keys(array_filter($formated_data, function ($entry) use ($toMatchDate, $toMatchTime) {
                            if(isset($entry['in_time']) && empty($entry['out_time'])){
                                $entryDate = $entry['date'];
                                $entryTime = $entry['in_time'];
                                if($entryDate == $toMatchDate && $entryTime <= $toMatchTime){
                                    return true;
                                }
                            }
                        }));

                        if(!empty($matchingIndexes)){
                            $formated_data[$matchingIndexes[0]]['out_time'] = $formated_out_time;
                            $is_clock_out = true;
                        }
                    }
                    if(!$is_clock_out){
                        $formated_data[] = $temp;
                    }
                }              
            }
            
            foreach($formated_data as $fm){

              $att = GymAttendance::where('contact_id', $fm['contact_id'])
                                    ->where('date', $fm['date'])
                                    ->where('in_time', $fm['in_time'])
                                    // ->whereNull('clock_out_time')
                                    // ->orWhere('clock_out_time', $fm['clock_out_time'])
                                    ->first();
              if(empty($att) && !empty($fm['in_time'])){
                    GymAttendance::create($fm);
              }else{
                if(!empty($att) && empty($att->out_time) && !empty($fm['out_time'])){
                    $att->out_time = !empty($fm['out_time']) ? $fm['out_time'] : null;
                    $att->save();
                }
              }

            }

            $output = ['success' => 1,
                'msg' => __('lang_v1.attendance_synced_successfully'),
            ];

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => $e->getMessage(),
            ];

            return $output;
        }

        return $output;

    }

    /**
     * Display a Attendance Report of the resource.
     *
     */
    public function AttendanceReport()
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'gym_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (!auth()->user()->can('gym.manage_attendance')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $query = GymAttendance::leftJoin('contacts as  c', 'c.id', '=', 'gym_attendances.contact_id')
                                    ->where('c.business_id', $business_id)
                                    ->select(['gym_attendances.*', 'c.contact_id as cid', 'c.name', 'c.email', 'c.mobile'])
                                    ->orderby('gym_attendances.date', 'desc');
            
            if (! empty(request()->input('member_id'))) {
                $query->where('gym_attendances.contact_id', request()->input('member_id'));
            }
            if (! empty(request()->start_date) && ! empty(request()->end_date)) {
                $start = request()->start_date;
                $end = request()->end_date;
                $query->whereDate('gym_attendances.date', '>=', $start)->whereDate('gym_attendances.date', '<=', $end);
            }

            return Datatables::of($query)
                    ->editColumn('date', '{{@format_date($date)}}')
                    ->editColumn('in_time', '{{@format_time($in_time)}}')
                    ->editColumn('out_time', '{{@format_time($out_time)}}')
                    ->make(true);
        }

        $members = Contact::customersDropdown($business_id, false, true);

        return view('gym::attendance.attendance_report')->with(compact('members'));
    }
}
