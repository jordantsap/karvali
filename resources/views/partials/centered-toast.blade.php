{{-- One exact-change toast road: session flash + Livewire browser event,
     always in the middle of the display so it is easy to see. --}}
<style>
#toast-container.toast-center-center{position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);z-index:999999;width:min(92vw,560px);pointer-events:none}
#toast-container.toast-center-center>.toast{width:100%;max-width:none;opacity:1;pointer-events:auto;font-size:16px;line-height:1.45;padding:18px 20px 18px 50px;box-shadow:0 8px 30px rgba(0,0,0,.35);max-height:80vh;overflow-y:auto}
@media (max-width:480px){#toast-container.toast-center-center>.toast{font-size:15px;padding:16px 16px 16px 46px}}
</style>
<script>
(function () {
    function showKarvaliToast(message, type) {
        if (!message || typeof toastr === 'undefined') return;
        toastr.options.positionClass = 'toast-center-center';
        toastr.options.timeOut = 9000;
        toastr.options.extendedTimeOut = 3000;
        toastr.options.closeButton = true;
        toastr.options.progressBar = true;
        toastr.options.newestOnTop = true;
        if (type === 'danger') type = 'error';
        if (['info', 'warning', 'success', 'error'].indexOf(type) === -1) type = 'info';
        toastr[type](message);
    }
    window.showKarvaliToast = showKarvaliToast;
    window.addEventListener('karvali-toast', function (event) {
        var detail = event.detail || {};
        showKarvaliToast(detail.message, detail.type);
    });
    @if(Session::has('message'))
    showKarvaliToast(@json(Session::get('message')), @json(Session::get('alert-type', 'info')));
    @endif
})();
</script>
