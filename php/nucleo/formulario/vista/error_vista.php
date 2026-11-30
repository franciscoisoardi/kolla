<?php
/**
 * Se muestra si hay un error en el pedido. Tiene que llegar por la operacion
 * Si cambia los parametros obviamente llega a kolla. 
 *
 * @author demo
 */
class error_vista
{
	protected $mensaje;
	protected $hashing;
	
	public function __construct($mensaje = null) 
    {
		$this->mensaje = $mensaje;
	}
	
	public function generar_interface()
    {
		$title = "Error en la operación";
        
		if (empty($this->mensaje)) {
			$this->mensaje = "Se produjo un error al obtener la encuesta.";
		}
        
		include('header.php');
		?>
		
		<div class='container'>
            <div class='row justify-content-center'>
                <div class='col'>
                    <div class="alert alert-danger text-center my-5">
                        <?php echo $this->mensaje; ?>
                    </div>
                </div>
            </div>
		</div>

		<?php
        echo "<script src='encuestas/js/jquery/jquery.min.js'></script>";

		include('footer.php');
	}
}

?>
