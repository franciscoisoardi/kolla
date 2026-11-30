
------------------------------------------------------------
-- apex_usuario_perfil_datos
------------------------------------------------------------

--- INICIO Grupo de desarrollo 0
INSERT INTO apex_usuario_perfil_datos (proyecto, usuario_perfil_datos, nombre, descripcion, listar) VALUES (
	'kolla', --proyecto
	'7', --usuario_perfil_datos
	'Perfil A', --nombre
	NULL, --descripcion
	NULL  --listar
);
INSERT INTO apex_usuario_perfil_datos (proyecto, usuario_perfil_datos, nombre, descripcion, listar) VALUES (
	'kolla', --proyecto
	'8', --usuario_perfil_datos
	'Perfil B', --nombre
	NULL, --descripcion
	NULL  --listar
);
--- FIN Grupo de desarrollo 0

--- INICIO Grupo de desarrollo 40
INSERT INTO apex_usuario_perfil_datos (proyecto, usuario_perfil_datos, nombre, descripcion, listar) VALUES (
	'kolla', --proyecto
	'40000001', --usuario_perfil_datos
	'Perfil base', --nombre
	'Es el perfil de datos básico asociado al sistema. 
En caso de no definir el usuario perfiles de datos específicos, será el utilizado por todos los usuarios con perfil funcional Gestor', --descripcion
	NULL  --listar
);
--- FIN Grupo de desarrollo 40
