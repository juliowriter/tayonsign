@assets
    <script src="{{ asset('plugins/pdfjs/pdf.min.js') }}"></script>
    <script>window.SS_PDF_WORKER = @js(asset('plugins/pdfjs/pdf.worker.min.js'));</script>
    <script src="{{ asset('js/simplesign.js') }}?v={{ config('app.asset_version') }}"></script>
@endassets
