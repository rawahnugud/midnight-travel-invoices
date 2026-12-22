@extends('layout')
@section('title', $pageTitle)
@section('content')
@php($ar = app()->getLocale() === 'ar')
<link rel="stylesheet" href="{{ asset('css/itinerary.css').'?v=14' }}">
<div id="trip-tool">
  <section class="trip-panel">
    <h2>{{ $ar ? 'تحويل التذكرة إلى برنامج سفر' : 'Create a travel itinerary' }}</h2>
    <p>{{ $ar ? 'اختر تذاكر بدر أو تاركو للحجز نفسه. يمكن جمع المسافرين إذا تطابقت الرحلات والأمتعة. تتم القراءة داخل متصفحك.' : 'Select Badr or Tarco tickets for one booking. Passengers with matching flights and baggage can share one itinerary. Files stay in your browser.' }}</p>
    <label for="ticket">{{ $ar ? 'التذكرة' : 'Ticket' }} · PDF, JPG, PNG, WebP · 10 MB</label>
    <input type="file" id="ticket" multiple accept="application/pdf,image/png,image/jpeg,image/webp">
    <p role="status" id="trip-status"></p>
    <button type="button" class="btn" id="manual">{{ $ar ? 'إدخال يدوي' : 'Enter manually' }}</button>
  </section>
  <details id="trip-history" class="trip-panel" data-change="{{ route('itineraries.change') }}" data-list="{{ route('itineraries.history') }}"
      data-invoice="{{ route('itineraries.invoice', ['id' => 'RECORD']) }}"
      data-open="{{ route('itineraries.show', ['id' => 'RECORD']) }}" data-save="{{ route('itineraries.store') }}">
    <summary>{{ $ar ? 'سجل برامج السفر' : 'Itinerary history' }}</summary>
    <form id="trip-search" method="post" action="{{ route('itineraries.history') }}" autocomplete="off">
      @csrf
      <input type="search" id="history-query" maxlength="100" dir="auto"
        aria-label="{{ $ar ? 'اسم المسافر أو مرجع الحجز' : 'Passenger name or booking reference' }}"
        placeholder="{{ $ar ? 'اسم المسافر أو مرجع الحجز' : 'Passenger name or booking reference' }}">
      <button class="btn btn-primary" type="submit">{{ $ar ? 'بحث' : 'Search' }}</button>
    </form>
    <div class="history-tools">
      <button type="button" class="btn" id="history-action" disabled></button>
      <button type="button" class="btn" id="history-clear" hidden>{{ $ar ? 'إلغاء التحديد' : 'Clear selection' }}</button>
      <button type="button" class="btn" id="history-removed"></button>
    </div>
    <div role="status" id="history-status"></div>
    <div id="history-results"></div>
    <button class="btn" type="button" id="history-more" hidden>{{ $ar ? 'عرض المزيد' : 'Show more' }}</button>
  </details>
  <form class="trip-panel" id="trip-edit" hidden autocomplete="off">
    <h2>{{ $ar ? 'مراجعة بيانات السفر' : 'Review travel details' }}</h2>
    <p>{{ $ar ? 'راجع بيانات المسافرين والرحلات. ستظهر أرقام الجوازات المُدخلة في النسخة المشتركة وتُحفظ في السجل. امسح الرقم لاستبعاده.' : 'Check passenger and flight details. Passport numbers appear on the shared itinerary and are saved in history. Clear a number to leave it out.' }}</p>
    <label>{{ $ar ? 'مرجع الحجز' : 'Booking reference' }}
      <input placeholder="ABC123" autocapitalize="characters" name="reference" dir="ltr" required pattern="[a-zA-Z0-9]{3,12}" maxlength="12">
    </label>
    <div id="people"></div>
    <button type="button" class="btn" id="add-person">{{ $ar ? '+ مسافر' : '+ Passenger' }}</button>
    <p class="manual-help">{{ $ar ? 'أدخل التوقيت المحلي لكل مطار. عدّل تاريخ الوصول للرحلات الليلية. تاريخ الحضور اختياري.' : 'Use local airport times. Adjust the arrival date for overnight flights. The reporting date is optional.' }}</p>
    <div id="legs"></div>
    <button type="button" class="btn" id="connect-leg">{{ $ar ? '+ رحلة مواصلة' : '+ Connection' }}</button>
    <button type="button" class="btn" id="return-leg">{{ $ar ? '+ رحلة عودة' : '+ Return flight' }}</button>
    <button type="button" class="btn" id="add-leg">{{ $ar ? '+ رحلة' : '+ Flight' }}</button>
    <p><label><input type="checkbox" id="reviewed" required> {{ $ar ? 'راجعت جميع التفاصيل وطابقتها مع التذكرة.' : 'I checked all details against the original ticket.' }}</label></p>
    <button type="submit" class="btn btn-primary">{{ $ar ? 'معاينة برنامج السفر' : 'Preview itinerary' }}</button>
    <button type="button" class="btn" id="reset-trip">{{ $ar ? 'مسح البيانات' : 'Clear details' }}</button>
  </form>
  <div id="trip-actions" hidden>
    <p id="save-status" role="status">{{ $ar ? 'على الهاتف، نزّل ملف PDF ثم اطبعه من تطبيق الملفات. يُحفظ البرنامج في السجل عند طلب التنزيل أو الطباعة.' : 'On a phone, download the PDF and print it from Files. Both actions save the itinerary to history, even if you cancel printing.' }}</p>
    <button type="button" class="btn" id="back-trip">{{ $ar ? 'تعديل' : 'Edit' }}</button>
    <button type="button" class="btn" id="save-trip">{{ $ar ? 'حفظ فقط' : 'Save only' }}</button>
    <button type="button" class="btn btn-primary" id="download-trip">{{ $ar ? 'تنزيل PDF' : 'Download PDF' }}</button>
    <button type="button" class="btn" id="print-trip">{{ $ar ? 'طباعة من المتصفح' : 'Browser print' }}</button>
  </div>
  <article id="trip-paper" hidden>
    <header>
      @if(optional($business)->logo_url)
        <img src="{{ $business->logo_url }}" alt="{{ $business->company_name }}">
      @else
        <strong>{{ optional($business)->company_name ?: 'Midnight Travel' }}</strong>
      @endif
      <div><h2>{{ $ar ? 'برنامج السفر' : 'Travel itinerary' }}</h2>
        <span>{{ $ar ? 'مرجع الحجز' : 'Booking reference' }}</span> <bdi dir="ltr" id="trip-code"></bdi>
      </div>
    </header>
    <template id="trip-plane">
      <svg viewBox="0 0 200 58" width="200" height="58" aria-hidden="true">
        <path fill="currentColor" d="M117 18q-1-3-6-3h-8L94 3h-4l5 12-9 1-4-5h-2l2 7-2 7h2l4-5 9 1-5 12h4l9-12h8q5 0 6-3"/>
        <path d="M7 47 Q100 -12 193 47" fill="none" stroke="#be985a" stroke-width="2" stroke-dasharray="4 5"/>
        <g fill="white" stroke="currentColor" stroke-width="2"><circle cx="7" cy="47" r="4"/><circle cx="193" cy="47" r="4"/></g>
      </svg>
    </template>
    <div id="trip-output"></div>
    <footer>
      <p>{{ $ar ? 'جميع الأوقات بالتوقيت المحلي لكل مطار. تأكد من مواعيد الرحلات مع شركة الطيران واحتفظ بتذكرتك الأصلية.' : 'Times are local to each airport. Confirm your schedule with the airline and keep your original ticket.' }}</p>
      <strong>{{ optional($business)->company_name }}</strong>
      <div dir="ltr">{{ implode(' · ', array_filter([optional($business)->phone, optional($business)->email, optional($business)->website])) }}</div>
    </footer>
  </article>
</div>
<script src="{{ asset('js/a4-pdf.js') }}?v=1"></script>
<script src="{{ asset('js/itinerary-pdf.js') }}?v=3"></script>
<script type="module" src="{{ asset('js/itinerary.js').'?v=18' }}"></script>
@endsection
