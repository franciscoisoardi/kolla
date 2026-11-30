## Publicación de nueva versión de Kolla

- **Versión:** <!-- vX.Y.Z -->
- **Fecha de publicación:** <!-- dd/mm/yyyy -->
- **Responsable:** <!-- @usuario -->
- **Tipo de versión:** <!-- Release / Hotfix -->

---

### Preparación de la versión

- [ ] Confirmar que la versión **X.Y.Z** está definida en:
  - [ ] Propiedades del proyecto (Toba Editor)
  - [ ] Archivos `proyecto.ini` y `VERSION`
- [ ] Verificar que la rama `release/x.y.z` o `hotfix/x.y.z` fue **fusionada en** `master` y `develop`
- [ ] Confirmar que el **tag `x.y.z`** fue creado en la rama `master`
- [ ] Asegurar que el **CHANGELOG** está actualizado con todos los cambios incluidos

---

### Descarga y empaquetado del código

- [ ] Descargar el **tag `x.y.z`** desde GitLab > [Tags del proyecto](https://gitlab.siu.edu.ar/siu/kolla/kolla/-/tags)
- [ ] Descomprimir el `.zip`. El restultado será una carpeta `kolla-x.y.z`
- [ ] Generar el instalador comprimido:

  ```bash
  rar a -r instalador_kolla_x.y.z.rar kolla-x.y.z
  ```

- [ ] Generar el archivo de checksum:

  ```bash
  sha512sum instalador_kolla_x.y.z.rar > instalador_kolla_x.y.z.rar.sha512.txt
  ```

---

### Subida de archivos a Redmine

- [ ] Subir los siguientes archivos al [repositorio de archivos en Redmine](https://redmine.siu.edu.ar/redmine/projects/kolla/files):  
  - `instalador_kolla_x.y.z.rar`  
  - `instalador_kolla_x.y.z.rar.sha512.txt`

---

### Generar y publicar imagen Docker

- [ ] Generar y publicar la imagen:

  ```bash
  docker buildx build \
    -f docker/Dockerfile \
    --build-context=src_dir=. \
    --target prod \
    --tag gitlab.siu.edu.ar:5005/siu/kolla/kolla:<version> \
    --push \
    --provenance=false \
    docker
  ```

---

### Actualización de documentación

- [ ] Actualizar [Wiki de Kolla](https://documentacion.siu.edu.ar/wiki/SIU-Kolla) y verificar que los enlaces internos apunten a la versión actual del módulo.
- [ ] Si aplica, actualizar [Wiki del Ecosistema](https://documentacion.siu.edu.ar/wiki/Ecosistema)
- [ ] Actualizar el **modelo de datos**:
  1. Editar el documento en Drive: [Modelo de datos (documento base)](https://drive.google.com/drive/folders/1FJ01zrtOG7Cpu281SyPzzwdYaiW0RJ5L?usp=drive_link)
  2. Guardar una copia como *SIU-Kolla X.Y.Z - Modelo de Datos*
  3. Exportar a PDF y subir el PDF generado a la carpeta correspondiente en el repositorio de Comunidad


---

### Publicación del instalador

- [ ] Subir el archivo al **repositorio de distribución de versiones**
- [ ] Verificar permisos de los archivos (herencia desde la carpeta contenedora)

---

### Comunicación

- [ ] Enviar correo a `ccc@siu.edu.ar` con el resumen de cambios para difusión (redes y listas)
- [ ] Publicar anuncio en el **Foro de Comunidad** indicando la disponibilidad de la nueva versión

---

### Sugerencias / tareas opcionales

- [ ] Automatizar pasos de empaquetado y checksum mediante script
- [ ] Evaluar integración CI/CD para generar artefactos automáticamente
- [ ] Mantener plantilla actualizada según futuras mejoras del flujo

---

### Notas adicionales
<!-- Espacio para observaciones, incidencias o aclaraciones sobre la versión -->
