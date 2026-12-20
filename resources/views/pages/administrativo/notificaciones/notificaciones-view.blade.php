<style>

    .dtrg-group {
        font-weight: bold;
        background-color: #f0f0f0;
        padding: 10px;
        text-transform: uppercase;
    }

</style>

<div class="container-fluid py-2">
    <div class="row">

        <div class="row" style="z-index: 9; margin-top: 7px;">
            <div class="col-12 col-md-8 col-sm-8">
                <div class="d-flex gap-2 flex-wrap">

                    @can('notificaciones email')
                        <button type="button"
                                class="btn btn-primary btn-sm d-flex align-items-center gap-2 shadow-sm"
                                id="redactarEmail">
                            <i class="fa-solid fa-envelope"></i>
                            <span>Redactar Email</span>
                        </button>
                    @endcan

                    @can('notificaciones whatsapp')
                        <button type="button"
                                class="btn btn-success btn-sm d-flex align-items-center gap-2 shadow-sm"
                                id="redactarWhatsapp">
                            <i class="fa-brands fa-whatsapp"></i>
                            <span>Redactar WhatsApp</span>
                        </button>
                    @endcan

                </div>
                
                <!-- <button type="button" class="btn btn-sm badge btn-light" style="vertical-align: middle; height: 30px;" id="reloadEmail">
                    <i id="reloadEmailLoading" class="fa fa-refresh fa-spin" style="font-size: 16px; color: #2d3257; display: none;"></i>
                    <i id="reloadEmailNormal" class="fas fa-sync-alt" style="font-size: 17px;"></i>&nbsp;
                </button>
        
                <button type="button" class="btn btn-sm badge btn-light" style="vertical-align: middle; height: 30px; display: none;" id="reloadWhatsapp">
                    <i id="reloadWhatsappLoading" class="fa fa-refresh fa-spin" style="font-size: 16px; color: #2d3257; display: none;"></i>
                    <i id="reloadWhatsappNormal" class="fas fa-sync-alt" style="font-size: 17px;"></i>&nbsp;
                </button> -->
            </div>
        </div>

        <div class="card mb-4" style="content-visibility: auto; overflow: auto; background-color: transparent; box-shadow: none;">
            <div class="card-body row">

                <div class="row" id="saldo-eco" data-comprar="{{ \App\Http\Controllers\Empresa\SuscripcionErpController::empresaQuePaga(auth()->user()) ? 1 : 0 }}"></div>

                <ul class="nav nav-tabs" role="tablist" style="border-bottom: none;">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="whatsapp-tab" style="font-size: 15px !important; font-weight: bold; margin-right: 2px; color: black;" data-bs-toggle="tab" data-bs-target="#whatsapp" type="button" role="tab" aria-controls="whatsapp" aria-selected="true">
                            Whatsapp
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="email-tab" style="font-size: 15px !important; font-weight: bold; margin-right: 2px; color: black;" data-bs-toggle="tab" data-bs-target="#email" type="button" role="tab" aria-controls="email" aria-selected="false">
                            Email
                        </button>
                    </li>
                </ul>
    
                <div class="tab-content" style="background-color: white; border-top-right-radius: 10px;">
                    <div class="tab-pane fade" id="whatsapp" role="tabpanel" aria-labelledby="whatsapp_tab">
                        @include('pages.administrativo.notificaciones.notificaciones_whatsapp-table')
                    </div>
                    <div class="tab-pane fade show active" id="email" role="tabpanel" aria-labelledby="email_tab">
                        @include('pages.administrativo.notificaciones.notificaciones_email-table')
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

@include('pages.administrativo.notificaciones.notificaciones_email-detalle')
@include('pages.administrativo.notificaciones.notificaciones_email-redactar')
@include('pages.administrativo.notificaciones.notificaciones_whatsapp-detalle')

<script>
    var tokenEcoNotificaciones = @json($tokenEco);
    
</script>