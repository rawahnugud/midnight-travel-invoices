<form method="post" action="{{ $editing ? route('invoices.update', $inv) : route('invoices.store') }}" id="invoice-form" class="invoice-editor">
  @csrf
  @if($editing)
    @method('PUT')
    <input type="hidden" name="invoice_number" value="{{ $inv->invoice_number }}">
  @else
    <input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
  @endif
  <div class="editor-sections">
    @if($errors->any())
      <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
    @endif
    <section class="card editor-block">
      <div class="editor-heading">
        <h2>@include('partials.menu-icon', ['icon' => 'invoices']) {{ __('messages.invoice') }}</h2>
        <span class="editor-number">{{ __('messages.invoice_number') }} <bdi>{{ $editing ? $inv->invoice_number : __('messages.number_on_save') }}</bdi></span>
      </div>
      <div class="editor-grid">
        @include('invoices.branch-field', ['useBranchCurrency' => !$editing])
        <div class="form-group">
          <label for="invoice_date">{{ __('messages.invoice_date') }}</label>
          <input type="date" id="invoice_date" name="invoice_date" value="{{ old('invoice_date', $editing ? $inv->invoice_date->format('Y-m-d') : $inv->invoice_date) }}" required>
        </div>
        <div class="form-group">
          <label for="currency">{{ __('messages.currency') }}</label>
          <select id="currency" name="currency">
            @foreach(array_unique(array_merge(\App\Models\BusinessSetting::CURRENCIES, [$inv->currency ?? 'USD'])) as $currency)
              <option value="{{ $currency }}" @selected(old('currency', $inv->currency) === $currency)>{{ $currency }}</option>
            @endforeach
          </select>
        </div>
      </div>
    </section>
    <section class="card editor-block">
      <div class="editor-heading">
        <h2>@include('partials.menu-icon', ['icon' => 'users']) {{ __('messages.customer') }}</h2>
      </div>
      <div class="editor-grid">
        <div class="form-group">
          <label for="customer_name">{{ __('messages.customer_name') }}</label>
          <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', $inv->customer_name ?? '') }}" required>
        </div>
        <div class="form-group">
          <label for="customer_email">{{ __('messages.customer_email') }}</label>
          <input type="email" id="customer_email" name="customer_email" value="{{ old('customer_email', $inv->customer_email ?? '') }}">
        </div>
        <div class="form-group">
          <label for="customer_phone">{{ __('messages.customer_phone') }}</label>
          <input type="tel" id="customer_phone" name="customer_phone" value="{{ old('customer_phone', $inv->customer_phone ?? '') }}">
        </div>
      </div>
      <details class="editor-optional" @if(filled(old('customer_address', $inv->customer_address ?? ''))) open @endif>
        <summary>{{ __('messages.customer_address') }}</summary>
        <div class="form-group">
          <textarea aria-label="{{ __('messages.customer_address') }}" id="customer_address" name="customer_address" rows="2">{{ old('customer_address', $inv->customer_address ?? '') }}</textarea>
        </div>
      </details>
    </section>
    <section class="card editor-block">
      <div class="editor-heading">
        <h2>@include('partials.menu-icon', ['icon' => 'reports']) {{ __('messages.line_items') }}</h2>
        <button type="button" id="add-line" class="btn btn-outline btn-sm">{{ __('messages.add_line') }}</button>
      </div>
      <div id="editor-lines">
        @foreach($items as $idx => $item)
          <div class="editor-line">
            <label class="form-group">{{ __('messages.item_name_placeholder') }}
              <input type="text" name="items[{{ $idx }}][item_name]" required value="{{ $item->item_name ?? '' }}">
            </label>
            <label class="form-group">{{ __('messages.qty') }}
              <input type="number" inputmode="decimal" name="items[{{ $idx }}][quantity]" required min="0.01" step="0.01" value="{{ $item->quantity ?? 1 }}" class="input-qty">
            </label>
            <label class="form-group">{{ __('messages.unit_price') }}
              <input type="number" inputmode="decimal" name="items[{{ $idx }}][unit_price]" required min="0" step="0.01" value="{{ $item->unit_price ?? '' }}" class="input-price">
            </label>
            <div class="editor-amount">{{ __('messages.amount') }}<strong dir="ltr" class="line-total">—</strong></div>
            <div class="form-group editor-description">
              <input type="text" name="items[{{ $idx }}][description]" aria-label="{{ __('messages.description_placeholder') }}" placeholder="{{ __('messages.description_placeholder') }}" value="{{ $item->description ?? '' }}">
            </div>
            <button type="button" class="btn btn-text btn-sm remove-line">{{ __('messages.remove') }}</button>
          </div>
        @endforeach
      </div>
    </section>
    <details class="card editor-block editor-optional" @if(old('notes', $inv->notes ?? '') || old('terms', $inv->terms ?? '')) open @endif>
      <summary>{{ __('messages.notes') }} · {{ __('messages.terms') }}</summary>
      <div class="editor-grid editor-pair">
        @foreach(['notes', 'terms'] as $field)
          <div class="form-group">
            <label for="{{ $field }}">{{ __('messages.'.$field) }}</label>
            <textarea id="{{ $field }}" name="{{ $field }}" rows="3">{{ old($field, $inv->$field ?? '') }}</textarea>
          </div>
        @endforeach
      </div>
    </details>
  </div>
  <section class="card editor-summary">
    <div class="editor-grand">
      <h2>{{ __('messages.total') }}</h2>
      <output id="editor-total" dir="ltr" aria-live="polite">—</output>
    </div>
    <div class="editor-block">
      @if($editing)
        <div class="form-group editor-status">
          <label for="status">{{ __('messages.status') }}</label>
          <select id="status" name="status">
            @foreach(['draft', 'pending', 'paid', 'cancelled'] as $status)
              <option value="{{ $status }}" @selected(old('status', $inv->status) === $status)>{{ __('messages.'.($status === 'paid' && $inv->status !== 'paid' ? 'record_payment' : $status)) }}</option>
            @endforeach
          </select>
        </div>
      @endif
      <div class="editor-grid editor-adjustments">
        <div class="form-group">
          <label for="tax_rate">{{ __('messages.tax_percent') }}</label>
          <input type="number" inputmode="decimal" id="tax_rate" name="tax_rate" min="0" max="100" step="0.01" value="{{ old('tax_rate', $inv->tax_rate ?? 0) }}">
        </div>
        <div class="form-group">
          <label for="discount_amount">{{ __('messages.discount_amount') }}</label>
          <input type="number" inputmode="decimal" id="discount_amount" name="discount_amount" min="0" step="0.01" value="{{ old('discount_amount', $inv->discount_amount ?? 0) }}">
        </div>
      </div>
      <dl class="editor-breakdown">
        @foreach(['subtotal', 'tax', 'discount'] as $key)
          <div><dt>{{ __('messages.'.$key) }}</dt><dd id="editor-{{ $key }}" dir="ltr">—</dd></div>
        @endforeach
      </dl>
      <button type="submit" class="btn btn-primary btn-block">{{ __($editing ? 'messages.update_invoice' : 'messages.save_invoice') }}</button>
      <a href="{{ $editing ? route('invoices.show', $inv) : route('invoices.index') }}" class="btn btn-text btn-block">{{ __('messages.cancel') }}</a>
    </div>
  </section>
</form>
