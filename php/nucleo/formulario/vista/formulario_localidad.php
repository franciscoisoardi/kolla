
<?php
/**
 *Maneja html, y procesamiento del ajax de ese html. Esta en sincronia con localidades.js 
 */
class formulario_localidad
{
	protected function get_url_post_ajax()
    {
		return toba::vinculador()->get_url(null, '46000021', null, ['menu' => 0, 'celda_memoria' => '0123456']);
	}
	
	function ajax_request()
    {	
		if (isset($_POST['cc_par'])) $a = (int)$_POST['cc_par'];

		switch ($_POST['get_ajax']){
			case 'paises':
				$res = catalogo::consultar('dao_encuestas', 'get_paises');
				break;
			case 'provincias':
				$res = catalogo::consultar('dao_encuestas', 'get_provincias', [$a]);
				break;
			case 'departamentos':
				$res = catalogo::consultar('dao_encuestas', 'get_departamentos', [$a]);
				break;
			case 'localidades':
				$res = catalogo::consultar('dao_encuestas', 'get_localidades', [$a]);
				break;
			default : return;
		}
		
		echo $this->json_encode($res); // Derivar esto al formulario_localidad
		return;
	}

	function json_encode($array_to_encode)
	{
		$array_to_encode = $this->utf8_encode_fields($array_to_encode);

		return json_encode($array_to_encode);
	}
		
	protected function utf8_encode_fields($elements)
	{
		foreach ($elements as $key => $element) {
			if (is_array($element)) {
				$elements[$key] = $this->utf8_encode_fields($element);
			} else {
				$elements[$key] = mb_convert_encoding($element, 'UTF-8', 'ISO-8859-1');
			}
		}
		
		return $elements;
	}
		
	function get_html() {
?>
	
<!-- Modal -->

<div class="modal fade" id="form_localidades" tabindex="-1" role="dialog">
	<div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Seleccionar localidad</h5>
                <button type="button" class="btn-close" onclick="f_localidad.cancelar()" data-bs-dismiss="modal" aria-label="Cancelar"></button>
            </div>
		  
            <div class="modal-body">
                <form>
                    <?php toba_manejador_sesiones::enviar_csrf_hidden(); ?>
                    <div class="mb-3">
                        <label class="control-label" for="fl_pais">Pais</label>
                        <select id="fl_pais" onchange="f_localidad.load_provincias(this.value)" class="form-control">
                            <option value=-1>-- Seleccione --</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="control-label" for="fl_provincia">Provincia</label>
                        <select id="fl_provincia" onchange="f_localidad.load_departamentos(this.value)" class="form-control">
                            <option value=-1>-- Seleccione --</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="control-label" for="fl_departamento">Departamento</label>
                        <select id="fl_departamento" onchange="f_localidad.load_localidades(this.value)" class="form-control"> 
                            <option value=-1>-- Seleccione --</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="control-label" for="fl_localidad">Localidad</label>
                        <select id="fl_localidad" class="form-control" >
                            <option value=-1>-- Seleccione --</option>
                        </select>
                    </div>
                </form>
		  </div>
		  
		  <div class="modal-footer">
		    <button class="btn" onclick="f_localidad.cancelar()" data-bs-dismiss="modal">Cancelar</button>
		    <button class="btn btn-primary" onclick="f_localidad.guardar()">Aceptar</button>
		  </div>
		</div>
	</div>
</div>
<?php 
}
	
	function get_javascript() 
	{
		$url = $this->get_url_post_ajax();
		
		echo "<script>
				post_url = '$url';
			  </script>";
		echo "<script src='js/localidades.js'></script>";
	}

}
?>
