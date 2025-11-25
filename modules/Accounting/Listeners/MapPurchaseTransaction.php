<?php

namespace Modules\Accounting\Listeners;

use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Events\PurchaseCreatedOrModified;
use App\BusinessLocation;
use App\Contact;

class MapPurchaseTransaction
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
    public function handle(PurchaseCreatedOrModified $event)
    {
        $deposit_to = \Modules\Accounting\Entities\AccountingAccount::where('name', 'Inventory')->where('business_id', $event->transaction->business_id)->where('status','active')->first()->id ?? null;
        if(!empty($event->transaction->prefer_payment_account)){
            $deposit_to = $event->transaction->prefer_payment_account;
        }
        $payment_account = \Modules\Accounting\Entities\AccountingAccount::where('name', 'Accounts Payable (A/P)')->where('business_id', $event->transaction->business_id)->where('status','active')->first()->id ?? null;
        $type = 'purchase';
     
       //if purchase is deleted then delete the mapping
        if(isset($event->isDeleted) && $event->isDeleted){
            $accountingUtil = new \Modules\Accounting\Utils\AccountingUtil();
            $accountingUtil->deleteMap($event->transaction->id, null);
        } else {

            if(!is_null($deposit_to) && !is_null($payment_account)){

                $type = 'purchase';
                $id = $event->transaction->id;
                $user_id = request()->session()->get('user.id');
                $business_id = $event->transaction->business_id;
                
                $accountingUtil = new \Modules\Accounting\Utils\AccountingUtil();
                $accountingUtil->saveMap($type, $id, $user_id, $business_id, $deposit_to, $payment_account);
            }
        }
    }
}
