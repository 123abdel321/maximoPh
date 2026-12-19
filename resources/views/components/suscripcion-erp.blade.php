{{-- Suscripción de Portafolio ERP por pagar. Se paga allá: aquí solo se muestra el valor y el enlace --}}
<div id="suscripcion-erp"></div>

<script>
    function cargarSuscripcionErp(refrescar = false) {
        $.ajax({
            url: base_url + 'suscripcion-erp',
            method: 'GET',
            headers: headers,
            data: refrescar ? { refrescar: 1 } : {},
            dataType: 'json',
        }).done((res) => mostrarSuscripcionErp(res.data));
    }

    function mostrarSuscripcionErp(aviso) {
        const caja = $('#suscripcion-erp').empty();
        if (!aviso || !aviso.url) return;

        const dias = Math.abs(aviso.dias || 0) + (Math.abs(aviso.dias || 0) === 1 ? ' día' : ' días');
        const vencida = aviso.tipo !== 'por_vencer';
        let titulo = 'La suscripción de Portafolio ERP ' + (aviso.dias === 0 ? 'vence hoy' : 'vence en ' + dias);
        if (aviso.tipo === 'vencida') titulo = 'La suscripción de Portafolio ERP venció hace ' + dias;
        if (aviso.tipo === 'restringida') titulo = 'La empresa está ' + aviso.estado + ' en Portafolio ERP';

        let texto = 'Total a pagar: $' + Number(aviso.total).toLocaleString('es-CO');
        if (aviso.meses.length) texto += ' (' + aviso.meses.join(', ') + ')';

        const boton = $('<a class="btn btn-sm btn-light mb-0" target="_blank" rel="noopener">Pagar suscripción</a>')
            .attr('href', aviso.url)
            // Al volver de pagar se consulta de nuevo, sin esperar a que venza lo guardado
            .on('click', () => $(window).off('focus.suscripcionErp').one('focus.suscripcionErp', () => cargarSuscripcionErp(true)));

        $('<div class="alert d-flex flex-wrap align-items-center justify-content-between gap-3 text-white" role="alert"></div>')
            .addClass(vencida ? 'alert-danger' : 'alert-warning')
            .append(
                $('<div></div>').append($('<strong class="d-block"></strong>').text(titulo), $('<span class="text-sm"></span>').text(texto)),
                boton
            )
            .appendTo(caja);
    }

    cargarSuscripcionErp();
</script>
