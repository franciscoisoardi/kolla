-- ++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
-- SIU-KOLLA 3 - Sistema de Seguimiento de Graduados
-- Version 3.1.X
-- Tabla: ing_relacion_carrera
-- ++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

-- DROP TABLE ing_relacion_carrera;

CREATE TABLE ing_relacion_carrera
(
  codigo integer NOT NULL,
  nombre character varying(100),
  CONSTRAINT ing_relacion_carrera_pkey PRIMARY KEY (codigo)
)
WITH (OIDS=TRUE);
COMMENT ON TABLE ing_relacion_carrera IS 'Tabla asociada - Datos Censales de Ingenierías';

