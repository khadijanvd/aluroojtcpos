<?php

namespace Modules\Accounting\Listeners;

use App\Business;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\BusinessLocation;
use App\Contact;
use App\Transaction;
use Maatwebsite\Excel\Concerns\ToArray;

class MapPaymentTransaction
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
    public function handle($event)
    {
        $payment = $event->transactionPayment;
        if(!empty($payment->transaction_id)){
            $transaction = Transaction::find($payment->transaction_id);
            if($transaction->type == 'purchase'){
                $type = 'purchase_payment';
                $payment_account = \Modules\Accounting\Entities\AccountingAccount::where('name', 'Cash and cash equivalents')->where('business_id', $transaction->business_id)->where('status','active')->first()->id ?? null;
                $deposit_to = \Modules\Accounting\Entities\AccountingAccount::where('name', 'Accounts Payable (A/P)')->where('business_id', $transaction->business_id)->where('status','active')->first()->id ?? null;
            } elseif($transaction->type == 'sell' || $transaction->type == 'gym_subscription'){
                $type = 'sell_payment';
                $deposit_to = \Modules\Accounting\Entities\AccountingAccount::where('name', 'Cash and cash equivalents')->where('business_id', $transaction->business_id)->where('status','active')->first()->id ?? null;
                $payment_account = \Modules\Accounting\Entities\AccountingAccount::where('name', 'Accounts Receivable (A/R)')->where('business_id', $transaction->business_id)->where('status','active')->first()->id ?? null;
            } elseif($transaction->type == 'expense'){
                $type = 'expense_payment';
                $deposit_to = \Modules\Accounting\Entities\AccountingAccount::where('name', 'Cash and cash equivalents')->where('business_id', $transaction->business_id)->where('status','active')->first()->id ?? null;
                $payment_account = \Modules\Accounting\Entities\AccountingAccount::where('name', 'Uncategorised Expense')->where('business_id', $transaction->business_id)->where('status','active')->first()->id ?? null;
            }else {
                return;
            }        
        }

        //if payment is deleted then delete the mapping
        if(isset($event->isDeleted) && $event->isDeleted){
            
            $accountingUtil = new \Modules\Accounting\Utils\AccountingUtil();
            $accountingUtil->deleteMap(null, $payment->id);

        } else {
            
            //Do the mapping
            if(!is_null($deposit_to) && !is_null($payment_account)){

                $payment_id = $payment->id;
                $user_id = request()->session()->get('user.id');
                $business_id = (isset($transaction->business_id)) ? $transaction->business_id : $payment->business_id;
                $accountingUtil = new \Modules\Accounting\Utils\AccountingUtil();
                $accountingUtil->saveMap($type, $payment_id, $user_id, $business_id, $deposit_to, $payment_account);
                
            }
        }
    }
}
