@php($issuer = $invoice->issuerName($business))
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ __('messages.verify_invoice') }} · {{ $issuer }}</title>
  @include('partials.favicon')
  <style>
    body { margin: 0; background: #faf7f8; color: #292228; font: 1rem/1.5 system-ui, sans-serif; }
    main { max-width: 28rem; margin: 8vh auto; padding: 2rem; background: white; border-top: 4px solid #85144b; }
    h1 { font-size: 1.5rem; margin: .5rem 0; }
    dl { display: grid; grid-template-columns: 1fr auto; gap: .8rem; }
    dd { font-weight: 600; margin: 0; }
    .warning { border: 1px solid #fecaca; border-radius: .6rem; background: #fff5f5; padding: 1rem; color: #721c24; }
    .warning h2 { margin: 0; padding: .55rem; background: #a31724; color: white; border-radius: .3rem; text-align: center; font-size: 1.1rem; }
    .warning p { margin: .65rem 0 0; }
    .warning [lang="ar"] { line-height: 1.75; }
    .verification-info { border-top: 1px solid #ddd; padding-top: .8rem; font-size: .9rem; overflow-wrap: anywhere; }
    .verification-info p { margin: .5rem 0; }
    .verification-info a { color: #85144b; }
    @media (max-width: 520px) {
      main { margin: 0; padding: 1rem; }
      dl { grid-template-columns: 1fr minmax(0, 1.5fr); overflow-wrap: anywhere; }
      dd { text-align: end; }
    }
  </style>
</head>
<body>
  <main>
    <strong>{{ $issuer }}</strong>
    <h1>{{ __('messages.verify_invoice') }}</h1>
    @if($invoice->status === 'cancelled')
    <section class="warning" aria-labelledby="cancelled-heading">
      <h2 id="cancelled-heading"><bdi lang="en">CANCELLED INVOICE</bdi> | <bdi lang="ar">فاتورة ملغاة</bdi></h2>
      <div lang="en" dir="ltr">
        <p>This invoice has been cancelled and is no longer valid. It must not be used for payment, reimbursement, financial claims or as proof of travel.</p>
        <p>Midnight Travel disclaims liability for any unauthorized use or misrepresentation of this invoice following its cancellation, to the extent permitted by applicable law.</p>
      </div>
      <div lang="ar" dir="rtl">
        <p>تم إلغاء هذه الفاتورة وأصبحت غير سارية المفعول، ولا يجوز استخدامها لأغراض السداد أو التعويض أو المطالبات المالية أو كإثبات للسفر.</p>
        <p>تُخلي وكالة ميد نايت للسفر والسياحة مسؤوليتها عن أي استخدام غير مصرح به أو تقديم مضلل لهذه الفاتورة بعد إلغائها، وذلك في حدود ما يسمح به القانون المعمول به.</p>
      </div>
    </section>
    @else
    <p>{{ __('messages.verify_compare') }}</p>
    @endif
    <dl>
      <dt>{{ __('messages.invoice_number') }}</dt><dd><bdi>{{ $invoice->invoice_number }}</bdi></dd>
      <dt>{{ __('messages.invoice_date') }}</dt><dd>{{ $invoice->invoice_date->format('Y-m-d') }}</dd>
      <dt>{{ __('messages.total') }}</dt><dd><bdi>{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</bdi></dd>
      <dt>{{ __('messages.status') }}</dt><dd>{{ __('messages.'.$invoice->status) }}</dd>
    </dl>
    @if($invoice->status === 'cancelled')
    @php($contact = $business?->invoiceDetails($invoice->branch))
    <div class="verification-info">
      <p>Cancelled at / <bdi lang="ar">وقت الإلغاء</bdi><br>
        @if($invoice->cancelled_at)
          <bdi dir="ltr">{{ $invoice->cancelled_at->utc()->format('Y-m-d H:i:s') }} UTC</bdi>
        @else
          Time not recorded / <bdi lang="ar">لم يُسجّل وقت الإلغاء</bdi>
        @endif
      </p>
      <p>Verified at / <bdi lang="ar">وقت التحقق</bdi><br>
        <bdi dir="ltr">{{ now()->utc()->format('Y-m-d H:i:s') }} UTC</bdi>
      </p>
      @if($contact?->phone || $contact?->email)
      <p>Contact the issuer / <bdi lang="ar">للتواصل مع الجهة المصدرة</bdi>
        @if($contact->phone)<br><a dir="ltr" href="tel:{{ $contact->phone }}">{{ $contact->phone }}</a>@endif
        @if($contact->email)<br><a dir="ltr" href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>@endif
      </p>
      @endif
    </div>
    @endif
  </main>
</body>
</html>
