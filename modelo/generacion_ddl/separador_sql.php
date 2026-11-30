<?php
echo "Iniciando script... \n";
if ($argc != 2 || in_array($argv[1], array('--help', '-help', '-h', '-?'))) {
?>

  Uso:
  php -f <?php echo $argv[0]; ?> [archivo a separar]


<?php
die;
}
print_r($argv);
echo "\n";
lector_carpetas::test($argv[1]);

class lector_carpetas
{
	private $root;


	public static function test($input){
		$a = new lector_carpetas("ddl");
		$a->separar_archivos($input);
	}
	/*
	//php -f compresor.php -- 
	generate_files($root_path_js, $output_file_js, "js");
	generate_files($root_path_css, $output_file_css, "css", $files_css );
	 */
	function __construct($directorio_base)
	{
		$this->root = realpath(".")."/".$directorio_base."/";
		print_r($this->root);

	}


	/**
	* Es bastante ineficiente porque vuelve constantemente a recalcular los archivos
	* mergeados para cada carpeta. De todos modos tarda "poco" (pocos segs) y el
	* tamaño de los datos testeados es el de produccion.
	*
	*/
	/*function glob_recursive($pattern, $flags = 0, $generar_resumen_raiz = false)
	{
		$files = glob($pattern, $flags);
		natsort($files) or die ('error al ordenar archivos');
		$dirs = glob(dirname($pattern) . '/*', GLOB_ONLYDIR | GLOB_NOSORT);
		natsort($dirs) or die ('error al ordenar directorios');;
		foreach ($dirs as $id=>$dir) {
			if(substr(basename($dir), 0, $this->ignore_tag_l) == $this->ignore_tag) {
				echo "Se filtra el directorio: \n $dir \n";
				unset($dirs[$id]);
				continue;
			}
			$files = array_merge($files, $this->glob_recursive($dir . '/' . basename($pattern), $flags, true));
		}
		foreach ($files as $id=>$archivo) {
			$n = basename($archivo);
			if(substr($n, 0, $this->ignore_tag_l) == $this->ignore_tag) {
				echo "Se filtra el archivo: \n $archivo \n";
				unset($files[$id]);
			}
		}
		if($generar_resumen_raiz){
			$s = $this->merge_files_as_string($files);
			$s = $this->pre_string . $s . $this->post_string;
			$this->make_file($s, dirname($pattern)); //dejo una copia en la carpeta
		}
		return $files;
	}*/
	private function separar_archivos($file)
	{
		$this->root or die("No se configuro correctamente la carpeta raiz\n");
			
		$string = file_get_contents($file) or die("No se encuentra el archivo de entrada\n");;
		
		$archivos = explode("##ARCHIVO##", $string);
		//descarto lo primero que son comentarios.
		unset ($archivos[0]);
	
		foreach($archivos as $archivo){
			$nombre = $this->get_nombre($archivo);
			$carpeta = $this->get_carpeta($nombre);
			$texto = $this->borrar_lineas($archivo);
			$this->make_file($this->root.$carpeta, $nombre.".sql", $texto);
		}
	}
	
	private function get_nombre($archivo){
		preg_match('/^(.+)##/', $archivo, $nombre); //supongo que matchea ensguida, y no lee todo el archivo
		//echo $nombre[1];
		return trim($nombre[1]);
	}
	private function get_carpeta($archivo){
	echo $archivo . "\n";
		if($this->beginsWith($archivo, "fk_"))
			return "60_FK/";
		else if($this->beginsWith($archivo, "grant_"))
			return "70_Permisos/";
		else if($this->endsWith($archivo, "_seq"))
			return "10_Secuencias/";
		else if($this->endsWith($archivo, "_setval"))
			return "50_SetVals/";
		else if($this->beginsWith($archivo, "ck_"))
			return "30_Checks/";
		else if($this->beginsWith($archivo, "ix_"))
			return "40_Indices/";

		else //if($this->beginsWith($archivo, "fk_"))
			return "20_Tablas/";
	}
	private function borrar_lineas($archivo){
		$texto = substr( $archivo, strpos($archivo, "\n")+1 ); //saco primera linea
		return  substr( $texto, 0, strrpos($texto, "\n")+1 ); //saco ultima linea
	}
	private function make_file($carpeta, $nombre, $string){
		if (!$this->mkdir_recursive($carpeta)) {
			die('Failed to create folders...');
		}
		$file_ax = "$carpeta$nombre";
		$fp = fopen($file_ax, 'w+')  or die("can't open file");
		fwrite($fp, $string );
		fclose($fp);
		//echo "Se creo el archivo: \n     $file_ax \n";
	}

	private function mkdir_recursive($pathname)
	{
		is_dir(dirname($pathname)) || $this->mkdir_recursive(dirname($pathname));
		return is_dir($pathname) || @mkdir($pathname);
	}
	
	private function relativePath($from, $to, $ps = DIRECTORY_SEPARATOR)
	{
		$arFrom = explode($ps, rtrim($from, $ps));
		$arTo = explode($ps, rtrim($to, $ps));
		while(count($arFrom) && count($arTo) && ($arFrom[0] == $arTo[0]))
		{
			array_shift($arFrom);
			array_shift($arTo);
		}
		return str_pad("", count($arFrom) * 3, '..'.$ps).implode($ps, $arTo);
	}
	
	// returns true if $str begins with $sub
	function beginsWith( $str, $sub ) {
		return ( substr( $str, 0, strlen( $sub ) ) == $sub );
	}

	// return tru if $str ends with $sub
	function endsWith( $str, $sub ) {
		return ( substr( $str, strlen( $str ) - strlen( $sub ) ) == $sub );
	}


}

?>
