{{-- Include on pages using [data-toggle="select2"], [data-toggle="select2-state"], or [data-toggle="select2-city"]. --}}
@include('admin.partials.jquery')

@pushOnce('styles')
    <link href="{{ asset('assets/admin/plugins/select2/select2.min.css') }}" rel="stylesheet" type="text/css" />
    <style>
        .select2-container--default .select2-selection--single {
            height: calc(1.5em + 0.75rem + 2px);
            padding: 0.375rem 0.75rem;
            border: 1px solid var(--bs-border-color, #dee2e6);
            border-radius: var(--bs-border-radius, 0.375rem);
            background-color: var(--bs-body-bg, #fff);
            color: var(--bs-body-color, #212529);
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 1.5;
            padding-left: 0;
            padding-right: 1.5rem;
            color: inherit;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: calc(1.5em + 0.75rem);
            right: 0.5rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__clear {
            margin-right: 0.75rem;
        }

        .select2-container--default .select2-selection--multiple {
            min-height: calc(1.5em + 0.75rem + 2px);
            padding: 0.2rem 0.5rem;
            border: 1px solid var(--bs-border-color, #dee2e6);
            border-radius: var(--bs-border-radius, 0.375rem);
            background-color: var(--bs-body-bg, #fff);
            color: var(--bs-body-color, #212529);
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: rgba(var(--bs-primary-rgb, 35, 109, 201), 0.12);
            border: 1px solid rgba(var(--bs-primary-rgb, 35, 109, 201), 0.25);
            color: var(--bs-body-color, #212529);
            border-radius: 0.25rem;
            padding: 0.1rem 0.45rem;
            font-size: 0.82rem;
        }

        .select2-dropdown {
            background-color: var(--bs-body-bg, #fff);
            border-color: var(--bs-border-color, #dee2e6);
            color: var(--bs-body-color, #212529);
        }

        .select2-container--default .select2-search--dropdown .select2-search__field {
            background-color: var(--bs-body-bg, #fff);
            border-color: var(--bs-border-color, #dee2e6);
            color: var(--bs-body-color, #212529);
        }
    </style>
@endPushOnce

@pushOnce('scripts')
    <script src="{{ asset('assets/admin/plugins/select2/select2.min.js') }}"></script>
    <script>
        (function () {
            function bindAutoSubmit($el) {
                $el.on('change', function () {
                    const targets = $el.data('clear-targets');
                    if (targets) {
                        String(targets).split(',').forEach(function (selector) {
                            const target = $(selector.trim());
                            if (target.length) {
                                target.val(null);
                            }
                        });
                    }

                    if ($el.data('auto-submit') && this.form) {
                        this.form.submit();
                    }
                });
            }

            $('[data-toggle="select2"]').each(function () {
                const $el = $(this);
                $el.select2({
                    width: '100%',
                    placeholder: $el.data('placeholder') || 'Select an option',
                    allowClear: Boolean($el.data('allow-clear')),
                });
                bindAutoSubmit($el);
            });

            $('[data-toggle="select2-state"]').each(function () {
                const $el = $(this);
                $el.select2({
                    width: '100%',
                    placeholder: $el.data('placeholder') || 'All States',
                    allowClear: true,
                    ajax: {
                        url: $el.data('ajax-url'),
                        dataType: 'json',
                        delay: 250,
                        data: function (params) {
                            const form = $el.closest('form');
                            const countryEl = form.find('[name="country_id"]');

                            return {
                                q: params.term || '',
                                country_id: countryEl.length ? countryEl.val() : '',
                            };
                        },
                        processResults: function (items) {
                            return {
                                results: items.map(function (item) {
                                    return {
                                        id: item.id,
                                        text: item.label,
                                    };
                                }),
                            };
                        },
                    },
                });
                bindAutoSubmit($el);
            });

            $('[data-toggle="select2-city"]').each(function () {
                const $el = $(this);
                $el.select2({
                    width: '100%',
                    placeholder: $el.data('placeholder') || 'Search city...',
                    allowClear: true,
                    minimumInputLength: 1,
                    ajax: {
                        url: $el.data('ajax-url'),
                        dataType: 'json',
                        delay: 250,
                        data: function (params) {
                            const form = $el.closest('form');
                            const countryEl = form.find('[name="country_id"]');
                            const stateEl = form.find('[name="state_id"]');

                            return {
                                q: params.term || '',
                                all: $el.data('include-inactive') ? 1 : 0,
                                country_id: countryEl.length ? countryEl.val() : '',
                                state_id: stateEl.length ? stateEl.val() : '',
                            };
                        },
                        processResults: function (items) {
                            return {
                                results: items.map(function (item) {
                                    return {
                                        id: item.id,
                                        text: item.label + (item.timezone ? ' (' + item.timezone + ')' : ''),
                                    };
                                }),
                            };
                        },
                    },
                });
                bindAutoSubmit($el);
            });
        })();
    </script>
@endPushOnce
