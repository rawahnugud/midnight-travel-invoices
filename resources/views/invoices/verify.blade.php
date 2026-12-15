@php
  $issuer = $invoice?->issuerName($business) ?? $business?->company_name ?? __('messages.app_name');
  $logo = $business?->invoiceLogoPath($invoice?->branch) ?: $business?->login_logo_path;
  $cancelled = $invoice?->status === 'cancelled';
  $paid = $invoice?->status === 'paid';
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ __('messages.verify_invoice') }} · {{ $issuer }}</title>
  @include('partials.favicon')
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0; padding: clamp(12px, 5vh, 60px) 16px;
      background: #f5f6f9; color: #1e293b; font: 1rem/1.5 system-ui, sans-serif;
    }
    main {
      max-width: 56rem; margin: auto; background: white; overflow-wrap: anywhere;
      border: 1px solid #e4e7ed; border-top: 4px solid #85144b; border-radius: 14px;
      box-shadow: 0 8px 32px #19233c0a; padding: clamp(18px, 4vw, 36px);
    }
    header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
    header img { max-width: 12rem; max-height: 3.75rem; object-fit: contain; }
    header div { text-align: end; }
    h1 { margin: 0; font-size: 1.35rem; color: #85144b; }
    header bdi, dt, footer { color: #526075; font-size: .875rem; }
    h2 {
      display: flex; align-items: center; justify-content: center; flex-wrap: wrap;
      gap: .25rem .7rem; background: #fff1f1; border: 1px solid #facaca;
      border-radius: 8px; color: #a31724; font-size: 1.1rem; padding: .75rem; margin: 1.4rem 0 0;
    }
    h2 [lang="ar"] { font-size: 1.25rem; }
    dl, footer { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; }
    dl { grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); margin: 0; padding: 1.25rem 0; }
    dd { margin: .25rem 0 0; font-weight: 650; font-variant-numeric: tabular-nums; }
    .notice, footer { border-top: 1px solid #e4e7ed; }
    .notice { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; padding: 1.25rem 0; }
    p { margin: 0; }
    .notice p + p { margin-top: .65rem; color: #526075; }
    .notice [lang="en"] { font-size: .925rem; line-height: 1.6; }
    .notice [lang="ar"] { font-size: 1.05rem; line-height: 1.85; }
    .compare { margin-top: 1.25rem; }
    footer { padding-top: 1rem; line-height: 1.75; }
    footer a { color: #85144b; display: inline-block; max-width: 100%; }
    .paid { max-width: 44rem; }
    .paid-summary {
      margin-top: 1.4rem; padding: 1.4rem .75rem; text-align: center;
      background: #effaf6; border: 1px solid #c7ebdd; border-radius: 12px;
    }
    .paid-summary svg { display: block; margin: 0 auto .55rem; color: #087653; }
    .paid-summary h2 {
      margin: 0; padding: 0; background: none; border: 0;
      color: #086346; font-size: 1.15rem;
    }
    .paid-summary strong {
      display: block; margin-top: .3rem; font-size: clamp(1.35rem, 5vw, 2rem);
      font-variant-numeric: tabular-nums; letter-spacing: -.025em;
    }
    .paid-summary p, .paid .compare { color: #526075; font-size: .9rem; }
    .paid dl, .paid footer { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .paid dl div:last-child, .paid footer p + p { text-align: end; }
    .paid footer { gap: .75rem; }
    .paid .recheck { display: inline-block; font-weight: 650; padding-block: .45rem; }
    .paid .compare { margin-top: .65rem; }
    @media (max-width: 700px) {
      body { padding: 12px; }
      .paid-summary { margin-top: 1rem; padding-block: 1rem; }
      .paid dl, .paid footer { grid-template-columns: 1fr; }
      .paid footer p + p { text-align: start; }
      header { flex-direction: column; gap: .65rem; }
      header div { text-align: center; }
      header img { max-width: min(10rem, 100%); }
      h2 { font-size: .94rem; margin-top: 1rem; }
      dl, .notice, footer { grid-template-columns: 1fr; }
      dl { gap: .5rem; }
      dl div { display: flex; justify-content: space-between; gap: .75rem; }
      dd { text-align: end; margin: 0; }
      .notice { gap: 1rem; }
      .notice div + div { border-top: 1px solid #e4e7ed; padding-top: 1rem; }
    }
  </style>
</head>
<body>
  <main @class(['paid' => $paid])>
    <header>
      @if($logo)
        <img src="{{ asset($logo) }}" alt="{{ $issuer }}">
      @endif
      <div>
        <h1>{{ __('messages.verify_invoice') }}</h1>
        <bdi>{{ $issuer }}</bdi>
      </div>
    </header>
    @if(!$invoice)
      <h2><bdi lang="en">UNABLE TO VERIFY</bdi> <bdi lang="ar">تعذّر التحقق من الفاتورة</bdi></h2>
      <section class="notice">
        <div lang="en" dir="ltr">
          <p><strong>Do not pay or reimburse against this invoice.</strong></p>
          <p>The original invoice record is unavailable. Contact Midnight Travel directly before processing any claim.</p>
        </div>
        <div lang="ar" dir="rtl">
          <p><strong>يرجى عدم السداد أو صرف أي تعويض بموجب هذه الفاتورة.</strong></p>
          <p>سجل الفاتورة الأصلي غير متاح. يرجى التواصل مباشرة مع وكالة ميد نايت للسفر والسياحة قبل اعتماد أي مطالبة.</p>
        </div>
      </section>
    @elseif($paid)
      <section class="paid-summary" aria-labelledby="paid-heading">
        <svg width="44" height="44" viewBox="0 0 44 44" aria-hidden="true">
          <circle cx="22" cy="22" r="22" fill="currentColor"/>
          <path d="M12 22l7 7 13-14" fill="none" stroke="white" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <h2 id="paid-heading"><bdi lang="en">Paid in full</bdi> <span aria-hidden="true">·</span> <bdi lang="ar">مدفوعة بالكامل</bdi></h2>
        <strong dir="ltr">{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</strong>
        <p>{{ __('messages.verify_compare') }}</p>
      </section>
    @elseif($cancelled)
      <h2 id="cancelled-heading"><bdi lang="en">CANCELLED INVOICE</bdi> <bdi lang="ar">فاتورة ملغاة</bdi></h2>
    @else
      <p class="compare">{{ __('messages.verify_compare') }}</p>
    @endif
    @if($invoice)
    <dl>
      <div><dt>{{ __('messages.invoice_number') }}</dt><dd><bdi>{{ $invoice->invoice_number }}</bdi></dd></div>
      <div><dt>{{ __('messages.invoice_date') }}</dt><dd><bdi>{{ $invoice->invoice_date->format('Y-m-d') }}</bdi></dd></div>
      @unless($paid)
        <div><dt>{{ __('messages.total') }}</dt><dd><bdi>{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</bdi></dd></div>
        @unless($cancelled)
          <div><dt>{{ __('messages.status') }}</dt><dd>{{ __('messages.'.$invoice->status) }}</dd></div>
        @endunless
      @endunless
    </dl>
    @endif
    @if($cancelled)
    <section class="notice" aria-labelledby="cancelled-heading">
      <div lang="en" dir="ltr">
        <p>This invoice has been cancelled and is no longer valid. It must not be used for payment, reimbursement, financial claims or as proof of travel.</p>
        <p>Midnight Travel disclaims liability for any unauthorized use or misrepresentation of this invoice following its cancellation, to the extent permitted by applicable law.</p>
      </div>
      <div lang="ar" dir="rtl">
        <p>تم إلغاء هذه الفاتورة وأصبحت غير سارية المفعول، ولا يجوز استخدامها لأغراض السداد أو التعويض أو المطالبات المالية أو كإثبات للسفر.</p>
        <p>تُخلي وكالة ميد نايت للسفر والسياحة مسؤوليتها عن أي استخدام غير مصرح به أو تقديم مضلل لهذه الفاتورة بعد إلغائها، وذلك في حدود ما يسمح به القانون المعمول به.</p>
      </div>
    </section>
    @endif
    @if(!$invoice || $cancelled || $paid)
    @php($contact = $business?->invoiceDetails($invoice?->branch))
    <footer class="verification-info">
      @if($cancelled)
      <p>Cancelled at / <bdi lang="ar">وقت الإلغاء</bdi><br>
        @if($invoice->cancelled_at)
          <bdi dir="ltr">{{ $invoice->cancelled_at->utc()->format('Y-m-d H:i:s') }} UTC</bdi>
        @else
          Time not recorded / <bdi lang="ar">لم يُسجّل وقت الإلغاء</bdi>
        @endif
      </p>
      @endif
      <p>{{ $invoice ? 'Verified at' : 'Checked at' }} / <bdi lang="ar">وقت التحقق</bdi><br>
        <bdi dir="ltr">{{ now()->utc()->format('Y-m-d H:i:s') }} UTC</bdi>
        @if($paid)
          <br><a class="recheck" href=""><span lang="en">Check again</span> · <bdi lang="ar">إعادة التحقق</bdi></a>
        @endif
      </p>
      @if($contact?->phone || $contact?->email)
      <p>Contact the issuer / <bdi lang="ar">للتواصل مع الجهة المصدرة</bdi>
        @if($contact->phone)<br><a dir="ltr" href="tel:{{ $contact->phone }}">{{ $contact->phone }}</a>@endif
        @if($contact->email)<br><a dir="ltr" href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>@endif
      </p>
      @endif
    </footer>
    @endif
    @if($paid)
      <p class="compare" lang="en" dir="ltr">This confirms the invoice status only. It does not confirm travel or replace a payment receipt.</p>
      <p class="compare" lang="ar" dir="rtl">يؤكد هذا التحقق حالة الفاتورة فقط، ولا يُثبت السفر أو يحلّ محل إيصال السداد.</p>
    @endif
    <p class="compare"><small>{{ __('checks.notice') }}</small></p>
  </main>
</body>
</html>
