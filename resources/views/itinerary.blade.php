@extends('layout')
@section('title', $pageTitle)
@section('content')
@php($ar = app()->getLocale() === 'ar')
<link rel="stylesheet" href="{{ asset('css/itinerary.css').'?v=3' }}">
<div id="trip-tool">
  <section class="trip-panel">
    <h2>{{ $ar ? 'تحويل التذكرة إلى برنامج سفر' : 'Create a travel itinerary' }}</h2>
    <p>{{ $ar ? 'اختر تذاكر بدر أو تاركو للحجز نفسه. يمكن جمع المسافرين إذا تطابقت الرحلات والأمتعة. تتم القراءة داخل متصفحك.' : 'Select Badr or Tarco tickets for one booking. Passengers with matching flights and baggage can share one itinerary. Files stay in your browser.' }}</p>
    <label for="ticket">{{ $ar ? 'التذكرة' : 'Ticket' }} · PDF, JPG, PNG, WebP · 10 MB</label>
    <input type="file" id="ticket" multiple accept="application/pdf,image/png,image/jpeg,image/webp">
    <p role="status" id="trip-status"></p>
    <button type="button" class="btn" id="manual">{{ $ar ? 'إدخال يدوي' : 'Enter manually' }}</button>
  </section>
  <form class="trip-panel" id="trip-edit" hidden autocomplete="off">
    <h2>{{ $ar ? 'مراجعة بيانات السفر' : 'Review travel details' }}</h2>
    <p>{{ $ar ? 'طابق الأسماء والتواريخ والأوقات وجميع الرحلات مع الأصل. لن تظهر الأسعار أو بيانات الجواز أو الدفع في النسخة النهائية.' : 'Compare every name, date, time and flight with the original. The itinerary excludes fares, passport details and payment information.' }}</p>
    <label>{{ $ar ? 'مرجع الحجز' : 'Booking reference' }}
      <input name="reference" dir="ltr" required pattern="[a-zA-Z0-9]{3,12}" maxlength="12">
    </label>
    <div id="people"></div>
    <button type="button" class="btn" id="add-person">{{ $ar ? '+ مسافر' : '+ Passenger' }}</button>
    <div id="legs"></div>
    <button type="button" class="btn" id="add-leg">{{ $ar ? '+ رحلة' : '+ Flight' }}</button>
    <p><label><input type="checkbox" id="reviewed" required> {{ $ar ? 'راجعت جميع التفاصيل وطابقتها مع التذكرة.' : 'I checked all details against the original ticket.' }}</label></p>
    <button type="submit" class="btn btn-primary">{{ $ar ? 'معاينة برنامج السفر' : 'Preview itinerary' }}</button>
    <button type="button" class="btn" id="reset-trip">{{ $ar ? 'مسح البيانات' : 'Clear details' }}</button>
  </form>
  <div id="trip-actions" hidden>
    <button type="button" class="btn" id="back-trip">{{ $ar ? 'تعديل' : 'Edit' }}</button>
    <button type="button" class="btn btn-primary" id="print-trip">{{ $ar ? 'طباعة / حفظ PDF' : 'Print / Save PDF' }}</button>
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
      <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true">
        <path d="M22 10.5c1.9.5 1.9 2.5 0 3H15L9 22H7l3-8.5H4L2 16H1l1-4-1-4h1l2 2.5h6L7 2h2l6 8.5z"/>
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
<script type="module" src="{{ asset('js/itinerary.js').'?v=3' }}"></script>
@endsection
