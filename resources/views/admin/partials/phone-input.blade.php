@php
    $countries = config('phone.countries');
    $selectedCode = old('country_code', $countryCode);
    $selectedCode = is_string($selectedCode) && isset($countries[$selectedCode]) ? $selectedCode : config('phone.default_country_code');
@endphp

<div data-phone-input>
    <input type="hidden" name="country_code" value="{{ $selectedCode }}">
    <input type="tel" id="{{ $field }}" name="{{ $field }}" value="{{ $value }}" class="form-control @error($field) is-invalid @enderror" placeholder="{{ $placeholder }}" autocomplete="tel-national" data-country="{{ $countries[$selectedCode] }}">
</div>
@error('country_code')
    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
@enderror

@pushOnce('styles')
    <link href="{{ asset('assets/admin/plugins/intl-tel-input/css/intlTelInput.min.css') }}" rel="stylesheet" type="text/css" />
    <style>
        :root {
            --iti-country-selector-bg: var(--theme-secondary-bg, #fff);
            --iti-border-color: var(--theme-border-color, #e7e9eb);
            --iti-hover-color: var(--theme-light, #f1f3f5);
            --iti-icon-color: var(--theme-body-color, #555);
        }

        .iti {
            display: block;
            width: 100%;
            color: var(--theme-body-color);
        }

        .iti input[type="tel"] {
            width: 100%;
        }
    </style>
@endPushOnce

@pushOnce('scripts')
    <script src="{{ asset('assets/admin/plugins/intl-tel-input/js/intlTelInputWithUtils.min.js') }}"></script>
    <script>
        document.querySelectorAll('[data-phone-input]').forEach(function (group) {
            const codeInput = group.querySelector('input[name="country_code"]');
            const phone = group.querySelector('input[type="tel"]');
            const savedNumber = phone.value;

            phone.value = '';

            const picker = window.intlTelInput(phone, {
                initialCountry: phone.dataset.country,
                countryOrder: ['in'],
                separateDialCode: true,
                showFlags: true,
                countrySearch: true,
                allowedNumberTypes: null,
                placeholderNumberPolicy: 'AGGRESSIVE',
            });

            if (savedNumber) {
                picker.setNumber(codeInput.value + savedNumber);
            }

            function syncCountryCode() {
                const country = picker.getSelectedCountry();

                if (country) {
                    codeInput.value = '+' + country.dialCode;
                }
            }

            phone.addEventListener('countrychange', syncCountryCode);

            phone.form.addEventListener('submit', function () {
                syncCountryCode();
                const fullNumber = picker.getNumber();

                if (phone.value.trim() && fullNumber.startsWith(codeInput.value)) {
                    phone.value = fullNumber.slice(codeInput.value.length);
                }
            });
        });
    </script>
@endPushOnce
