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

        const texto = aviso.meses.length ? 'Meses por pagar: ' + aviso.meses.join(', ') + '.' : 'Págala para no perder el acceso.';

        const boton = $('<a class="ini-boton" target="_blank" rel="noopener">Pagar ahora</a>')
            .attr('href', aviso.url)
            // Al volver de pagar se consulta de nuevo, sin esperar a que venza lo guardado
            .on('click', () => $(window).off('focus.suscripcionErp').one('focus.suscripcionErp', () => cargarSuscripcionErp(true)));

        boton.append(' <i class="fas fa-arrow-right" aria-hidden="true"></i>');
        $('<section class="ini-sus" role="alert"></section>')
            .addClass(vencida ? 'ini-sus-vencida' : 'ini-sus-por_vencer')
            .append($('<div class="ini-sus-fila"></div>').append(
                '<span class="ini-sus-icono" aria-hidden="true"><i class="fas fa-exclamation"></i></span>',
                $('<div class="ini-sus-texto"></div>').append($('<h2></h2>').text(titulo), $('<p></p>').text(texto)),
                $('<div class="ini-sus-pago"></div>').append(
                    $('<span class="ini-sus-total"><small>Total</small></span>').append($('<strong></strong>').text('$ ' + Number(aviso.total).toLocaleString('es-CO'))),
                    boton
                )
            ))
            .appendTo(caja);
    }

    cargarSuscripcionErp();
</script>
