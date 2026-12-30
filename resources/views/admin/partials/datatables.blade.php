{{-- Include once on any page with <table data-tables="export-data">. Mark columns to leave out of exports with class="no-export". --}}
@pushOnce('styles')
    <link href="{{ asset('assets/admin/plugins/datatables/responsive.bootstrap5.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/admin/plugins/datatables/buttons.bootstrap5.min.css') }}" rel="stylesheet" type="text/css" />
@endPushOnce

@pushOnce('scripts')
    <script src="{{ asset('assets/admin/plugins/jquery/jquery.min.js') }}"></script>
    @foreach (['dataTables', 'dataTables.bootstrap5', 'dataTables.responsive', 'responsive.bootstrap5', 'dataTables.buttons', 'buttons.bootstrap5', 'jszip', 'pdfmake'] as $script)
        <script src="{{ asset("assets/admin/plugins/datatables/{$script}.min.js") }}"></script>
    @endforeach
    <script src="{{ asset('assets/admin/plugins/datatables/vfs_fonts.js') }}"></script>
    <script src="{{ asset('assets/admin/plugins/datatables/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('assets/admin/plugins/datatables/buttons.print.min.js') }}"></script>
    <script>
        document.querySelectorAll('[data-tables="export-data"]').forEach(function (table) {
            const exportOptions = { columns: ':not(.no-export)' };

            // Stop spreadsheet apps from running user-entered values as formulas.
            const sheetExportOptions = {
                columns: ':not(.no-export)',
                format: {
                    body: function (data, row, column, node) {
                        const text = node.textContent.trim();

                        return /^[=@\t\r]|^[+\-](?![\d\s]*$)/.test(text) ? "'" + text : text;
                    },
                },
            };

            const icon = function (paths) {
                return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z"/>' + paths + '</svg>';
            };

            const dataTable = new DataTable(table, {
                dom: "<'d-md-flex justify-content-between align-items-center my-2'Bf>rt<'d-md-flex justify-content-between align-items-center mt-2'ip>",
                responsive: true,
                columnDefs: [{ targets: 'no-export', orderable: false, searchable: false }],
                language: {
                    emptyTable: table.dataset.empty || 'No data available in table',
                    paginate: {
                        first: icon('<path d="M11 7l-5 5l5 5" /><path d="M17 7l-5 5l5 5" />'),
                        previous: icon('<path d="M15 6l-6 6l6 6" />'),
                        next: icon('<path d="M9 6l6 6l6 6" />'),
                        last: icon('<path d="M7 7l5 5l-5 5" /><path d="M13 7l5 5l-5 5" />'),
                    },
                },
                buttons: [
                    { extend: 'copy', className: 'btn btn-sm btn-secondary', exportOptions: sheetExportOptions },
                    { extend: 'csv', className: 'btn btn-sm btn-secondary active', exportOptions: sheetExportOptions },
                    { extend: 'excel', className: 'btn btn-sm btn-secondary', exportOptions: sheetExportOptions },
                    { extend: 'print', className: 'btn btn-sm btn-secondary active', exportOptions: exportOptions },
                    { extend: 'pdf', className: 'btn btn-sm btn-secondary', exportOptions: exportOptions, orientation: 'landscape' },
                ],
            });

            function clearTooltips() {
                document.querySelectorAll('body > .tooltip').forEach(function (tooltip) {
                    tooltip.remove();
                });
            }

            dataTable.on('preDraw', clearTooltips);
            dataTable.on('responsive-display', clearTooltips);
        });
    </script>
@endPushOnce
