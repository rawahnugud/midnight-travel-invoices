@extends('layout')
@section('title', $pageTitle)
@section('content')
@php($ar = app()->getLocale() === 'ar')
<link rel="stylesheet" href="{{ asset('css/departures.css') }}?v=1">
<div id="departures" data-check="{{ route('departures.check', ['id'=>'RECORD']) }}"
    data-view="{{ route('itineraries.index') }}" data-art="{{ asset('js/itinerary-art') }}">
    @csrf
    <div class="dep-heading">
        <div><h2>{{ $ar ? 'المغادرات القادمة' : 'Upcoming departures' }}</h2>
        <p>{{ $ar ? 'تابع مواعيد المغادرة وتأكيد الرحلات مع فريقك.' : 'Track departures and follow up with your team.' }}</p></div>
        <a class="btn btn-primary" href="{{ route('itineraries.index') }}">+ {{ $ar ? 'برنامج سفر جديد' : 'New itinerary' }}</a>
    </div>
    <div class="dep-stats">
        @foreach([['users','Passengers','المسافرون'],['plane','Flights','الرحلات'],['checks','Need follow-up','بحاجة للمتابعة'],['invoices','Reconfirmed','تم التأكيد']] as [$icon,$en,$arabic])
        <div><span>@include('partials.menu-icon', ['icon'=>$icon])</span><div>{{ $ar ? $arabic : $en }}<strong>–</strong></div></div>
        @endforeach
    </div>
    @if($unreadable)
        <p role="alert">{{ $ar ? 'تعذر عرض بعض السجلات. راجع تواريخ المغادرة في السجل.' : 'Some records could not be listed. Review departure dates in history.' }} ({{ $unreadable }})</p>
    @endif
    <div class="dep-card">
        <div class="dep-tools">
            <div id="dep-range">
                <button type="button" aria-pressed="true">{{ $ar ? 'اليوم' : 'Today' }}</button>
                <button type="button" aria-pressed="false">{{ $ar ? 'غداً' : 'Tomorrow' }}</button>
                <button type="button" aria-pressed="false">{{ $ar ? 'خلال ٧٢ ساعة' : 'Next 72 hours' }}</button>
            </div>
            <input id="dep-search" type="search" dir="auto" autocomplete="off" aria-label="{{ $ar ? 'بحث' : 'Search departures' }}" placeholder="{{ $ar ? 'اسم المسافر أو الحجز أو التذكرة' : 'Passenger, PNR or ticket' }}">
            @if(auth()->user()->isAdmin())
                <select id="dep-agent" aria-label="{{ $ar ? 'الموظف' : 'Agent' }}"><option value="">{{ $ar ? 'كل الموظفين' : 'All staff' }}</option></select>
            @endif
            <select id="dep-status" aria-label="{{ $ar ? 'حالة المتابعة' : 'Follow-up' }}">
                <option value="">{{ $ar ? 'كل الحالات' : 'All statuses' }}</option>
                <option value="open">{{ $ar ? 'للمراجعة' : 'To check' }}</option>
                <option value="done">{{ $ar ? 'تم التأكيد' : 'Reconfirmed' }}</option>
            </select>
        </div>
        <div id="dep-message" role="status"></div>
        <div class="dep-scroll"><table>
            <thead><tr>
                @foreach(($ar ? ['المغادرة','المسافر / الحجز','المسار','الرحلة','الحضور','الموظف','المتابعة','برنامج السفر'] : ['Departs','Passenger / PNR','Route','Flight','Report by','Agent','Follow-up','Itinerary']) as $label)
                    <th>{{ $label }}</th>
                @endforeach
            </tr></thead>
            <tbody></tbody>
        </table></div>
        <p id="dep-empty" hidden>{{ $ar ? 'لا توجد مغادرات مطابقة.' : 'No matching departures.' }}</p>
        <p>{{ $ar ? 'الأوقات محلية لكل مطار. اضغط على حالة المتابعة لتحديثها يدوياً. المواعيد من البرامج المحفوظة.' : 'Local airport times from saved itineraries. Select a follow-up status to update it manually.' }}</p>
        <p id="dep-zone" hidden>{{ $ar ? 'النجمة تعني أن المنطقة الزمنية غير معروفة. استُخدم تاريخ السودان واستُبعدت الرحلة من نطاق ٧٢ ساعة.' : '* Unknown airport time zone. Grouped by Sudan date and excluded from the 72-hour window.' }}</p>
    </div>
</div>
<script type="application/json" id="dep-data">@json($rows)</script>
<script src="{{ asset('js/departures.js') }}?v=1" defer></script>
@endsection
