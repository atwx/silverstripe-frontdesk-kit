<%-- Form in the modal: the head and the buttons stay in view while the form scrolls (.fdk-modal-head, .fdk-modal-inner .btn-toolbar in preset.css). --%>
<style>.fdk-modal-inner [name="action_savecontinue"] { display: none; }</style>
<div class="fdk-modal-inner">
    <div class="fdk-modal-head">
        <h3 class="font-bold text-lg">$Title</h3>
        <form method="dialog">
            <button class="btn btn-sm btn-circle btn-ghost" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.ACTION_CLOSE 'Close' %>"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
        </form>
    </div>
    <div class="fdk-form-wrap">
        $Form
    </div>
</div>
