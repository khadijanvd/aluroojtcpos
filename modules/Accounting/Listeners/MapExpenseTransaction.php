<?php

namespace Modules\Accounting\Listeners;

use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Events\ExpenseCreatedOrModified;
use App\BusinessLocation;

class MapExpenseTransaction
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  object  $event
     * @return void
     */
    public function handle(ExpenseCreatedOrModified $event)
    {
        $deposit_to = \Modules\Accounting\Entities\AccountingAccount::where('name', 'Uncategorised Expense')->where('business_id', $event->expense->business_id)->where('status','active')->first()->id ?? null;
        if(!empty($event->expense->prefer_payment_account)){
            $deposit_to = $event->expense->prefer_payment_account;
        }
        $payment_account = \Modules\Accounting\Entities\AccountingAccount::where('name', 'Cash and cash equivalents')->where('business_id', $event->expense->business_id)->where('status','active')->first()->id ?? null;
        $type = 'expense';
     
        //if purchase is deleted then delete the mapping
        if(isset($event->isDeleted) && $event->isDeleted){
            $accountingUtil = new \Modules\Accounting\Utils\AccountingUtil();
            $accountingUtil->deleteMap($event->transaction->id, null);
        } else {

            if(!is_null($deposit_to) && !is_null($payment_account)){

                $type = 'expense';
                $id = $event->expense->id;
                $user_id = request()->session()->get('user.id');
                $business_id = $event->expense->business_id;
                
                $accountingUtil = new \Modules\Accounting\Utils\AccountingUtil();
                $accountingUtil->saveMap($type, $id, $user_id, $business_id, $deposit_to, $payment_account);
            }
        }
    }
}
