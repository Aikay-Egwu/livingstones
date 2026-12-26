@props(['details'])
{{ __('Set up a Direct Debit') }}

{{ __('Please set up a Direct Debit through your bank using the details below while online payments are unavailable.') }}

{{ __('Account name: :name', ['name' => $details['accountName']]) }}
{{ __('Sort code: :code', ['code' => $details['sortCode']]) }}
{{ __('Account number: :number', ['number' => $details['accountNumber']]) }}
{{ __('Bank: :bank', ['bank' => $details['bank']]) }}
