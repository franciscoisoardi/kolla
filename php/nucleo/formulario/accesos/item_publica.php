<?php
    require_once 'pub_completar.php';

    kolla::logger()->debug('Acceso a item público');

    $acceso = new pub_completar();
    $acceso->procesar();
