@props(['details'])
<table class="email-bank-transfer" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#002247; border:2px solid #fc9418; border-collapse:separate; border-radius:16px; border-spacing:0; margin:24px 0; width:100%;">
    <tr>
        <td class="email-bank-transfer-content" style="padding:24px;">
            <h2 class="email-bank-transfer-heading" style="color:#ffffff; font-family:'Boogaloo','Arial Rounded MT Bold','Trebuchet MS','Segoe UI',sans-serif; font-size:30px; font-weight:400; line-height:1.1; margin:0 0 10px;">{{ __('Set up a Direct Debit') }}</h2>
            <p class="email-bank-transfer-copy" style="color:#ffffff; font-size:16px; line-height:1.6; margin:0 0 20px;">{{ __('Please set up a Direct Debit through your bank using the details below while online payments are unavailable.') }}</p>
            @if (isset($details['monthlyFee']))
                <p style="color:#ffffff; font-size:16px; line-height:1.6; margin:0 0 20px;"><strong>{{ __('Monthly fee: £:fee', ['fee' => $details['monthlyFee']]) }}</strong></p>
            @else
                <p style="color:#ffffff; font-size:16px; line-height:1.6; margin:0 0 20px;">{{ __('Please contact us to confirm your child’s monthly fee before setting up a Direct Debit.') }}</p>
            @endif
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; width:100%;">
                <tr>
                    <td style="padding:0 0 14px;">
                        <span class="email-bank-transfer-label" style="color:#ffffff; display:block; font-size:13px; line-height:1.4; margin:0 0 3px;">{{ __('Account name:') }}</span>
                        <strong class="email-bank-transfer-value" style="color:#ffffff; display:block; font-size:18px; line-height:1.4;">{{ $details['accountName'] }}</strong>
                    </td>
                </tr>
                <tr>
                    <td style="padding:0 0 14px;">
                        <span class="email-bank-transfer-label" style="color:#ffffff; display:block; font-size:13px; line-height:1.4; margin:0 0 3px;">{{ __('Sort code:') }}</span>
                        <strong class="email-bank-transfer-number" style="color:#fc9418; display:block; font-family:'Courier Prime','Courier New',Courier,monospace; font-size:25px; font-weight:700; line-height:1.2;">{{ $details['sortCode'] }}</strong>
                    </td>
                </tr>
                <tr>
                    <td style="padding:0 0 14px;">
                        <span class="email-bank-transfer-label" style="color:#ffffff; display:block; font-size:13px; line-height:1.4; margin:0 0 3px;">{{ __('Account number:') }}</span>
                        <strong class="email-bank-transfer-number" style="color:#fc9418; display:block; font-family:'Courier Prime','Courier New',Courier,monospace; font-size:25px; font-weight:700; line-height:1.2;">{{ $details['accountNumber'] }}</strong>
                    </td>
                </tr>
                <tr>
                    <td style="padding:0;">
                        <span class="email-bank-transfer-label" style="color:#ffffff; display:block; font-size:13px; line-height:1.4; margin:0 0 3px;">{{ __('Bank:') }}</span>
                        <strong class="email-bank-transfer-value" style="color:#ffffff; display:block; font-size:18px; line-height:1.4;">{{ $details['bank'] }}</strong>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
