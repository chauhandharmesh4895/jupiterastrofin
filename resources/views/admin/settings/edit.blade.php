@extends('admin.layouts.app')

@section('title', 'Site Setting')

@push('styles')
    <style>
        .brand-preview {
            height: 96px;
        }

        [data-brand-preview]:focus-visible + label {
            outline: 2px solid var(--theme-primary);
        }

        .brand-preview img {
            max-height: 52px;
            max-width: 100%;
            object-fit: contain;
        }

        [data-tag-input] .tag-box {
            margin-left: -1px;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
            cursor: text;
        }

        .tag-box:focus-within {
            border-color: var(--theme-primary);
        }

        .tag-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            max-width: 100%;
            padding: 0.1rem 0.4rem 0.1rem 0.55rem;
            border-radius: 0.25rem;
            font-size: 0.8125rem;
            overflow-wrap: anywhere;
        }

        .tag-chip button {
            border: 0;
            padding: 0 0.15rem;
            background: none;
            color: inherit;
            font-size: 1rem;
            line-height: 1;
        }

        .tag-entry {
            flex: 1 1 120px;
            min-width: 80px;
            border: 0;
            outline: 0;
            padding: 0;
            background: transparent;
            color: inherit;
        }

        @media (min-width: 1200px) {
            .settings-sidebar {
                position: sticky;
                top: 85px;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $sections = [
            [
                'title' => 'General Information',
                'subtitle' => 'Basic details that identify your site.',
                'icon' => 'world',
                'color' => 'primary',
                'fields' => [
                    ['website_title', 'Website Title', 'text', 'heading', 'Enter website title', true, 'col-md-6'],
                    ['website_short_title', 'Short Title', 'text', 'text-size', 'Enter short title', true, 'col-md-6'],
                    ['footer_content', 'Footer Content', 'textarea', null, '© {year} '.site_title().'. All rights reserved.', true, 'col-12', 'Use {year} to show the current year automatically.'],
                ],
            ],
            [
                'title' => 'Contact Details',
                'subtitle' => 'How people can reach you.',
                'icon' => 'address-book',
                'color' => 'success',
                'fields' => [
                    ['email_address', 'Email', 'email', 'mail', 'e.g. info@example.com', true, 'col-md-6'],
                    ['contact_number', 'Contact Number', 'text', 'phone', 'Enter contact number', false, 'col-md-6'],
                    ['address', 'Address', 'textarea', null, 'Enter full address', false, 'col-12'],
                ],
            ],
            [
                'title' => 'SEO & Meta',
                'subtitle' => 'Keywords and description for your site.',
                'icon' => 'seo',
                'color' => 'warning',
                'fields' => [
                    ['tag', 'Tag', 'tags', 'tag', 'Type and press Enter', false, 'col-md-6', 'Press Enter or comma to add. Up to 191 characters in total.'],
                    ['keyword', 'Keyword', 'tags', 'search', 'Type and press Enter', false, 'col-md-6', 'Press Enter or comma to add.'],
                    ['description', 'Description', 'textarea', null, 'Enter a short description', false, 'col-12'],
                ],
            ],
        ];

        $socialLinks = [
            'facebook_url' => ['Facebook', 'facebook'],
            'instagram_url' => ['Instagram', 'instagram'],
            'youtube_url' => ['YouTube', 'youtube'],
            'twitter_url' => ['Twitter', 'twitter'],
            'linkedin_url' => ['LinkedIn', 'linkedin'],
            'reddit_url' => ['Reddit', 'reddit'],
            'pinterest_url' => ['Pinterest', 'pinterest'],
        ];

        $sections[] = [
            'title' => 'Social Media Links',
            'subtitle' => 'Links to your social profiles.',
            'icon' => 'share',
            'color' => 'info',
            'fields' => collect($socialLinks)->map(fn (array $social, string $field): array => [
                $field, $social[0], 'url', 'brand-'.$social[1], "https://{$social[1]}.com/yourpage", false, 'col-md-6',
            ])->values()->all(),
        ];

        $brandImages = [
            'logo' => ['Logo', '#1f2128', 'logo.png', '.jpg,.jpeg,.png,.webp'],
            'dark_logo' => ['Dark Logo', '#f4f6fa', 'logo-black.png', '.jpg,.jpeg,.png,.webp'],
            'small_logo' => ['Small Logo', '#1f2128', 'logo-sm.png', '.jpg,.jpeg,.png,.webp'],
            'favicon' => ['Favicon', '#f4f6fa', 'favicon.ico', '.ico,.jpg,.jpeg,.png,.webp'],
        ];
    @endphp

    @include('admin.partials.page-title', ['title' => 'Site Setting'])

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-xl-8">
                @foreach ($sections as $section)
                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-start gap-2">
                            <span class="avatar-sm rounded bg-{{ $section['color'] }}-subtle text-{{ $section['color'] }} d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                <i class="ti ti-{{ $section['icon'] }} fs-lg"></i>
                            </span>
                            <div>
                                <h4 class="card-title mb-0">{{ $section['title'] }}</h4>
                                <p class="text-muted fs-sm mb-0">{{ $section['subtitle'] }}</p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                @foreach ($section['fields'] as $input)
                                    @php
                                        [$field, $label, $type, $icon, $placeholder, $isRequired, $column] = $input;
                                        $value = old($field, $setting->{$field});
                                    @endphp
                                    <div class="{{ $column }}">
                                        <label class="form-label" for="{{ $field }}">
                                            {{ $label }}
                                            @if ($isRequired)
                                                <span class="text-danger">*</span>
                                            @endif
                                        </label>
                                        @if ($type === 'textarea')
                                            <textarea id="{{ $field }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" rows="3" placeholder="{{ $placeholder }}" @required($isRequired)>{{ $value }}</textarea>
                                        @elseif ($type === 'tags')
                                            <div class="input-group" data-tag-input @if ($field === 'tag') data-max-length="191" @endif>
                                                <span class="input-group-text"><i class="ti ti-{{ $icon }}"></i></span>
                                                <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                                                <div class="form-control tag-box d-flex flex-wrap align-items-center gap-1 @error($field) is-invalid @enderror">
                                                    <input type="text" id="{{ $field }}" class="tag-entry" placeholder="{{ $placeholder }}" autocomplete="off">
                                                </div>
                                            </div>
                                            <div class="text-danger fs-sm mt-1 d-none" data-tag-error role="alert"></div>
                                        @elseif ($field === 'contact_number')
                                            @include('admin.partials.phone-input', ['countryCode' => $setting->country_code])
                                        @else
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="ti ti-{{ $icon }}"></i></span>
                                                <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ $value }}" class="form-control @error($field) is-invalid @enderror" placeholder="{{ $placeholder }}" @required($isRequired)>
                                            </div>
                                        @endif
                                        @error($field)
                                            <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                        @enderror
                                        @isset($input[7])
                                            <div class="form-text">{{ $input[7] }}</div>
                                        @endisset
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="col-xl-4">
                <div class="settings-sidebar">
                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-start gap-2">
                            <span class="avatar-sm rounded bg-danger-subtle text-danger d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                <i class="ti ti-photo fs-lg"></i>
                            </span>
                            <div>
                                <h4 class="card-title mb-0">Branding</h4>
                                <p class="text-muted fs-sm mb-0">Logos up to 2 MB, favicon up to 1 MB.</p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                @foreach ($brandImages as $field => [$label, $background, $fallback, $accept])
                                    <div class="col-sm-6">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="form-label mb-0" for="{{ $field }}">{{ $label }}</label>
                                            @if (blank($setting->{$field}))
                                                <span class="badge bg-secondary-subtle text-secondary" id="{{ $field }}_default">Default</span>
                                            @endif
                                        </div>
                                        <label for="{{ $field }}" class="brand-preview d-flex align-items-center justify-content-center border rounded p-3 mb-2" style="background-color: {{ $background }}; cursor: pointer;">
                                            <img id="{{ $field }}_preview" src="{{ public_upload_url($setting->{$field}, asset('assets/admin/images/'.$fallback)) }}" alt="{{ $label }}">
                                        </label>
                                        <input type="file" id="{{ $field }}" name="{{ $field }}" class="visually-hidden" accept="{{ $accept }}" data-brand-preview="{{ $field }}">
                                        <label for="{{ $field }}" class="btn btn-sm btn-soft-primary w-100 mb-0 text-truncate">
                                            <i class="ti ti-upload me-1"></i> <span id="{{ $field }}_filename">Choose Image</span>
                                        </label>
                                        @error($field)
                                            <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>

                            <div class="d-grid mt-3">
                                <button type="submit" class="btn btn-primary fw-semibold py-2">
                                    <i class="ti ti-device-floppy me-1"></i> Save Site Settings
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-brand-preview]').forEach(function (input) {
            const field = input.dataset.brandPreview;
            const preview = document.getElementById(field + '_preview');
            const defaultBadge = document.getElementById(field + '_default');
            const originalSource = preview.src;

            input.addEventListener('change', function () {
                const file = input.files[0];

                preview.src = file ? URL.createObjectURL(file) : originalSource;
                document.getElementById(field + '_filename').textContent = file ? file.name : 'Choose Image';
                defaultBadge?.classList.toggle('d-none', Boolean(file));
            });
        });

        document.querySelectorAll('[data-tag-input]').forEach(function (group) {
            const hidden = group.querySelector('input[type="hidden"]');
            const box = group.querySelector('.tag-box');
            const entry = group.querySelector('.tag-entry');
            const error = group.parentElement.querySelector('[data-tag-error]');
            const maxLength = Number(group.dataset.maxLength) || Infinity;
            const separator = ', ';
            let tags = [];

            function showError(message) {
                error.textContent = message;
                error.classList.toggle('d-none', !message);
            }

            function render() {
                hidden.value = tags.join(separator);
                box.querySelectorAll('.tag-chip').forEach(function (chip) {
                    chip.remove();
                });

                tags.forEach(function (tag, index) {
                    const chip = document.createElement('span');
                    chip.className = 'tag-chip bg-primary-subtle text-primary';
                    chip.textContent = tag;

                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.textContent = '×';
                    remove.setAttribute('aria-label', 'Remove ' + tag);
                    remove.addEventListener('click', function () {
                        tags.splice(index, 1);
                        showError('');
                        render();
                    });

                    chip.appendChild(remove);
                    box.insertBefore(chip, entry);
                });
            }

            function addTags(text, checkLimit) {
                const rejected = [];

                text.split(',').forEach(function (part) {
                    const tag = part.trim();

                    if (!tag || tags.some(function (item) { return item.toLowerCase() === tag.toLowerCase(); })) {
                        return;
                    }

                    if (checkLimit && tags.concat(tag).join(separator).length > maxLength) {
                        rejected.push(tag);
                        return;
                    }

                    tags.push(tag);
                });

                showError(rejected.length ? 'The total length cannot exceed ' + maxLength + ' characters.' : '');
                render();

                return rejected.join(separator);
            }

            function commitEntry() {
                if (entry.value.trim()) {
                    entry.value = addTags(entry.value, true);
                }
            }

            entry.addEventListener('keydown', function (event) {
                if (event.isComposing) {
                    return;
                }

                if (event.key === 'Enter' || event.key === ',') {
                    event.preventDefault();
                    commitEntry();
                } else if (event.key === 'Backspace' && entry.value === '' && tags.length) {
                    tags.pop();
                    render();
                }
            });

            entry.addEventListener('input', function () {
                if (entry.value.includes(',')) {
                    commitEntry();
                }
            });

            entry.addEventListener('blur', commitEntry);
            entry.form.addEventListener('submit', function (event) {
                commitEntry();

                if (entry.value.trim()) {
                    event.preventDefault();
                    entry.focus();
                }
            });

            box.addEventListener('click', function () {
                entry.focus();
            });

            addTags(hidden.value, false);
        });
    </script>
@endpush
