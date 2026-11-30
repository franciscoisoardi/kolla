<!DOCTYPE html>
<html lang="es">
	<head>
		<title><?php echo isset($title) ? $title : '' ?></title>
        
        <meta charset="iso-8859-1">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
    	<meta name="viewport" content="width=device-width, initial-scale=1">
    	<?php $version = toba::proyecto()->get_parametro('proyecto', 'version'); ?>
		
		<link href='encuestas/css/bootstrap.min.css?v=<?php echo $version; ?>' rel='stylesheet' media='screen'>
		<link href='encuestas/select2/css/select2.min.css?v=<?php echo $version; ?>' rel='stylesheet' />
        <link href='encuestas/select2/css/select2-bootstrap-5-theme.css?v=<?php echo $version; ?>' rel='stylesheet' />
		<link href='encuestas/css/kolla.css?v=<?php echo $version; ?>' rel='stylesheet' media='screen'>
		<link href="encuestas/css/bootstrap-icons.css?v=<?php echo $version; ?>" rel="stylesheet">
        
		<?php if (isset($estilo) && $estilo != 'bootstrap') : // Que no saque de nuevo el de bootstrap porque se saca más arriba ?>
            <link href='encuestas/css/<?php echo $estilo; ?>.css?v=<?php echo $version; ?>' rel='stylesheet' media='screen'>
		<?php endif; ?>
	</head>

    <body>
