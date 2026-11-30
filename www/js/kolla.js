
$(document).ready(function() {
	// De los cuadros que tengan _info les elimino el evento para que no refresquen la pagina sola.
    $('a[id$=_info]').removeAttr('onclick').removeAttr('href');

	$('.limite_encuesta').on('click',function() {
		notificacion.agregar('Se alcanzó el límite de respuestas.', 'warning', 'Aviso');
		notificacion.set_titulo_ventana('');
		notificacion.mostrar();
		notificacion.limpiar();
    });
});

async function copyToClipboard(event, elemento) {
    event.preventDefault(); // evita la acción por defecto del enlace

    const texto = elemento.getAttribute('href');

    try {
        await navigator.clipboard.writeText(texto);
        console.log('Copiado al portapapeles:', texto);
    } catch (err) {
        console.error('No se pudo copiar al portapapeles:', err);
        alert('No se pudo copiar el texto');
    }
    
    return false;
}
