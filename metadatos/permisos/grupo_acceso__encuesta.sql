
------------------------------------------------------------
-- apex_usuario_grupo_acc
------------------------------------------------------------
INSERT INTO apex_usuario_grupo_acc (proyecto, usuario_grupo_acc, nombre, nivel_acceso, descripcion, vencimiento, dias, hora_entrada, hora_salida, listar, permite_edicion, menu_usuario) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	'Encuesta', --nombre
	'20', --nivel_acceso
	'Accede a Kolla para responder, persona registrada', --descripcion
	NULL, --vencimiento
	NULL, --dias
	NULL, --hora_entrada
	NULL, --hora_salida
	NULL, --listar
	'0', --permite_edicion
	NULL  --menu_usuario
);

------------------------------------------------------------
-- apex_usuario_grupo_acc_item
------------------------------------------------------------

--- INICIO Grupo de desarrollo 0
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'1'  --item
);
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'2'  --item
);
--- FIN Grupo de desarrollo 0

--- INICIO Grupo de desarrollo 12
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'12000094'  --item
);
--- FIN Grupo de desarrollo 12

--- INICIO Grupo de desarrollo 38
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'38000148'  --item
);
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'38000164'  --item
);
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'38000170'  --item
);
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'38000172'  --item
);
--- FIN Grupo de desarrollo 38

--- INICIO Grupo de desarrollo 40
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'40000101'  --item
);
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'40000104'  --item
);
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'40000116'  --item
);
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'40000117'  --item
);
--- FIN Grupo de desarrollo 40

--- INICIO Grupo de desarrollo 45
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'45000006'  --item
);
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'45000025'  --item
);
--- FIN Grupo de desarrollo 45

--- INICIO Grupo de desarrollo 200
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'200000008'  --item
);
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'200000010'  --item
);
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'200000026'  --item
);
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'200000032'  --item
);
INSERT INTO apex_usuario_grupo_acc_item (proyecto, usuario_grupo_acc, item_id, item) VALUES (
	'kolla', --proyecto
	'encuesta', --usuario_grupo_acc
	NULL, --item_id
	'200000034'  --item
);
--- FIN Grupo de desarrollo 200
