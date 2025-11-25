<?php
namespace Modules\Accounting\Utils;

use App\Utils\Util;
use DB;
use App\Business;
use App\Contact;
use App\PurchaseLine;
use App\Transaction;
use App\TransactionPayment;
use App\TransactionSellLine;
use Modules\Accounting\Entities\AccountingAccountsTransaction;

class AccountingUtil extends Util
{
    public function balanceFormula($accounting_accounts_alias = 'accounting_accounts',
                                 $accounting_account_transaction_alias = 'AAT'){

        return "SUM( IF(
            ($accounting_accounts_alias.account_primary_type='asset' AND $accounting_account_transaction_alias.type='debit')
            OR ($accounting_accounts_alias.account_primary_type='expense' AND $accounting_account_transaction_alias.type='debit')
            OR ($accounting_accounts_alias.account_primary_type='income' AND $accounting_account_transaction_alias.type='credit')
            OR ($accounting_accounts_alias.account_primary_type='equity' AND $accounting_account_transaction_alias.type='credit')
            OR ($accounting_accounts_alias.account_primary_type='liability' AND $accounting_account_transaction_alias.type='credit'), 
            AAT.amount, -1*AAT.amount)) as balance";
    }

    public function getAccountingSettings($business_id)
    {
        $accounting_settings = Business::where('id', $business_id)
                                ->value('accounting_settings');

        $accounting_settings = !empty($accounting_settings) ? json_decode($accounting_settings, true) : [];

        return $accounting_settings;
    }

    public function getAgeingReport($business_id, $type, $group_by, $location_id=null)
    {
        $today = \Carbon::now()->format('Y-m-d');
        $query = Transaction::where('transactions.business_id', $business_id);

        if($type=='sell') {
            $query->where('transactions.type', 'sell')
            ->where('transactions.status', 'final');
        } elseif($type=='purchase') {
            $query->where('transactions.type', 'purchase')
                ->where('transactions.status', 'received');
        }

        if(!empty($location_id)) {
            $query->where('transactions.location_id', $location_id);
        }

        $dues = $query->whereNotNull('transactions.pay_term_number')
                ->whereIn('transactions.payment_status', ['partial', 'due'])
                ->join('contacts as c', 'c.id', '=', 'transactions.contact_id')
                ->select(
                    DB::raw(
                        'DATEDIFF(
                            "' . $today . '", 
                            IF(
                                transactions.pay_term_type="days",
                                DATE_ADD(transactions.transaction_date, INTERVAL transactions.pay_term_number DAY),
                                DATE_ADD(transactions.transaction_date, INTERVAL transactions.pay_term_number MONTH)
                            )
                        ) as diff'
                    ),
                    DB::raw('SUM(transactions.final_total - 
                        (SELECT COALESCE(SUM(IF(tp.is_return = 1, -1*tp.amount, tp.amount)), 0) 
                        FROM transaction_payments as tp WHERE tp.transaction_id = transactions.id) )  
                        as total_due'),

                    'c.name as contact_name',
                    'transactions.contact_id'
                )
                ->groupBy('transactions.id')
                ->get();

        $report_details = [];
        foreach($dues as $due) {
            if(!isset($report_details[$due->contact_id])) {
                $report_details[$due->contact_id]= [
                    'name' => $due->contact_name,
                    '<1' => 0,
                    '1_30' => 0,
                    '31_60' => 0,
                    '61_90'  => 0,
                    '>90' => 0,
                    'total_due' => 0
                ];
            }

            if($due->diff<1) {
                $report_details[$due->contact_id]['<1'] += $due->total_due;
            } elseif ($due->diff>=1 && $due->diff<=30) {
                $report_details[$due->contact_id]['1_30'] += $due->total_due;
            } elseif ($due->diff>=31 && $due->diff<=60) {
                $report_details[$due->contact_id]['31_60'] += $due->total_due;
            } elseif ($due->diff>=61 && $due->diff<=90) {
                $report_details[$due->contact_id]['61_90'] += $due->total_due;
            } elseif ($due->diff>90) {
                $report_details[$due->contact_id]['>90'] += $due->total_due;
            }

            $report_details[$due->contact_id]['total_due']+=$due->total_due;
        }

        return $report_details;
    }

    /**
     * Function to save a mapping
     */
    public function saveMap($type, $id, $user_id, $business_id, $deposit_to, $payment_account){

        if ($type == 'sell' || $type == 'gym_subscription') {
            
            $transaction = Transaction::where('business_id', $business_id)->where('id', $id)->firstorFail();
            
            $sell_lines = TransactionSellLine::where('transaction_id', $id)->get();
            
            $total_tax = floatval(0);
            foreach($sell_lines as $sl){
                if($sl->item_tax != 0){
                    $total_tax += $sl->item_tax * $sl->quantity;
                }  
            }
            $total_tax = $total_tax + $transaction->tax_amount;
            $sell_amount = $transaction->final_total - $total_tax;

            //$payment_account will increase = sales = credit
            $payment_data = [
                'accounting_account_id' => $payment_account,
                'transaction_id' => $id,
                'transaction_payment_id' => null,
                'amount' => $sell_amount,
                'type' => 'credit',
                'sub_type' => $type,
                'map_type' => 'payment_account',
                'created_by' => $user_id,
                'operation_date' => $transaction->transaction_date,
            ];

            //Deposit to will increase = debit
            $deposit_data = [
                'accounting_account_id' => $deposit_to,
                'transaction_id' => $id,
                'transaction_payment_id' => null,
                'amount' => $transaction->final_total,
                'type' => 'debit',
                'sub_type' => $type,
                'map_type' => 'deposit_to',
                'created_by' => $user_id,
                'operation_date' => $transaction->transaction_date,
            ];

        } elseif (in_array($type, ['purchase_payment', 'sell_payment', 'expense_payment', 'opening_balance_payment', 'payroll_payment'])) {
            $transaction_payment = TransactionPayment::where('id', $id)->where('business_id', $business_id)
                            ->firstorFail();

            //$payment_account will increase = sales = credit
            $payment_data = [
                'accounting_account_id' => $payment_account,
                'transaction_id' => null,
                'transaction_payment_id' => $id,
                'amount' => $transaction_payment->amount,
                'type' => 'credit',
                'sub_type' => $type,
                'map_type' => 'payment_account',
                'created_by' => $user_id,
                'operation_date' => $transaction_payment->paid_on,
            ];

            //Deposit to will increase = debit
            $deposit_data = [
                'accounting_account_id' => $deposit_to,
                'transaction_id' => null,
                'transaction_payment_id' => $id,
                'amount' => $transaction_payment->amount,
                'type' => 'debit',
                'sub_type' => $type,
                'map_type' => 'deposit_to',
                'created_by' => $user_id,
                'operation_date' => $transaction_payment->paid_on,
            ];

        } elseif ($type == 'purchase') {
            $transaction = Transaction::where('business_id', $business_id)->where('id', $id)->firstorFail();

            //$payment_account will increase = sales = credit
            $payment_data = [
                'accounting_account_id' => $payment_account,
                'transaction_id' => $id,
                'transaction_payment_id' => null,
                'amount' => $transaction->final_total,
                'type' => 'credit',
                'sub_type' => $type,
                'map_type' => 'payment_account',
                'created_by' => $user_id,
                'operation_date' => $transaction->transaction_date,
            ];

            $purchase_lines = PurchaseLine::where('transaction_id', $id)->get();
            $total_tax = floatval(0);
            foreach($purchase_lines as $pl){
                if($pl->item_tax != 0){
                    $total_tax += $pl->item_tax * $pl->quantity;
                }  
            }
            $total_tax = $total_tax + $transaction->tax_amount;
            $purchase_amount = $transaction->final_total - $total_tax;

            //Deposit to will increase = debit
            $deposit_data = [
                'accounting_account_id' => $deposit_to,
                'transaction_id' => $id,
                'transaction_payment_id' => null,
                'amount' => $purchase_amount,
                'type' => 'debit',
                'sub_type' => $type,
                'map_type' => 'deposit_to',
                'created_by' => $user_id,
                'operation_date' => $transaction->transaction_date,
            ];
            
        } elseif ($type == 'expense'){
            
            $transaction = Transaction::where('business_id', $business_id)->where('id', $id)->firstorFail();
            
            //$payment_account will increase = sales = credit
            $payment_data = [
                'accounting_account_id' => $payment_account,
                'transaction_id' => $id,
                'transaction_payment_id' => null,
                'amount' => $transaction->final_total,
                'type' => 'credit',
                'sub_type' => $type,
                'map_type' => 'payment_account',
                'created_by' => $user_id,
                'operation_date' => $transaction->transaction_date,
            ];

            //Deposit to will increase = debit
            $deposit_data = [
                'accounting_account_id' => $deposit_to,
                'transaction_id' => $id,
                'transaction_payment_id' => null,
                'amount' => $transaction->total_before_tax,
                'type' => 'debit',
                'sub_type' => $type,
                'map_type' => 'deposit_to',
                'created_by' => $user_id,
                'operation_date' => $transaction->transaction_date,
            ];
            
        } 


        AccountingAccountsTransaction::updateOrCreateMapTransaction($payment_data);
        AccountingAccountsTransaction::updateOrCreateMapTransaction($deposit_data);
    }
    
    /**
     * Function to delete a mapping
     */
    public function deleteMap($transaction_id, $transaction_payment_id){
        AccountingAccountsTransaction::where('transaction_id', $transaction_id)
            ->whereIn('map_type', ['payment_account', 'deposit_to'])
            ->Orwhere('transaction_payment_id', $transaction_payment_id)
            ->delete();
    }
}



?>