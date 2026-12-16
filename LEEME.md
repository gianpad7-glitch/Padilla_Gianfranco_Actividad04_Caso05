# Aprobación de versiones de un portal

**Gianfranco Padilla · Actividad 04 · Caso 05**

El sistema conserva por separado la revisión vigente y la publicación visible. Al enviar contenido crea una versión numerada y calcula la huella SHA-256 en PHP. La aprobación final, el cambio de visibilidad y su historial se confirman en una sola transacción. Una revisión nueva conserva la publicación anterior hasta que se apruebe su reemplazo o se retire.

## 1. Instala el proyecto en Laragon

Necesitas PHP 8.1 o posterior con PDO MySQL y MySQLi, MySQL o MariaDB con InnoDB y Git. Composer es parte de la entrega. El proyecto usa PHP y sus extensiones, sin paquetes externos.

1. Extrae el ZIP dentro de `D:\laragon\www`. Debes ver `public`, `src` y `sql` dentro de la carpeta `Padilla_Gianfranco_Actividad04_Caso05`.
2. Abre Laragon, pulsa **Start All** y abre **Terminal**. Escribe cada línea por separado.

   ```cmd
   cd /d "D:\laragon\www\Padilla_Gianfranco_Actividad04_Caso05"
   composer install
   mysql --default-character-set=utf8mb4 -h 127.0.0.1 -u root
   ```

   Si tu MySQL tiene contraseña, agrega `-p` al comando de MySQL. Copia `config/ejemplo.php` como `config/local.php` y pon ahí tus credenciales. Si cambias el puerto, ponlo en ese mismo archivo y usa `-P NUMERO` al entrar a MySQL. La configuración local se excluye al publicar.

3. En el indicador `mysql>` ejecuta:

   ```sql
   SOURCE sql/01_esquema.sql;
   SOURCE sql/02_restaurar_demo.sql;
   SOURCE sql/03_verificar.sql;
   EXIT;
   ```

   La instalación usa la base dedicada `portal_aprobaciones_gianfranco_pruebas`. Restaurar borra los registros de esa base de práctica y vuelve a cargar E-09, V1 visible, V2 en revisión y el voto de Rita. No lo uses sobre datos reales. La fecha de los datos ficticios es fija. Las pruebas no dependen del reloj.

4. En esa terminal, inicia PHP. Déjala abierta.

   ```cmd
   php -S 127.0.0.1:8057 -t public
   ```

5. Abre `http://127.0.0.1:8057/`. Todas las cuentas ficticias usan **`Portal05!`**. Cuando cambies de cuenta, pulsa **Salir** e ingresa con la siguiente.

| Usuario | Rol y espacio |
|---|---|
| `ana` | Editora y revisora de Académico, autora de V2 |
| `rita`, `sol`, `mario` | Revisores de Académico |
| `leo` | Revisor de Administrativo |
| `auditoria` | Auditoría de Académico |

## 2. Guarda el commit del código

Abre otra terminal de Laragon. Mantén corriendo PHP en la primera. Ejecuta:

```cmd
cd /d "D:\laragon\www\Padilla_Gianfranco_Actividad04_Caso05"
git init -b main
git add .
git commit -m "Implementa aprobacion de versiones del portal"
git rev-parse --short HEAD
```

Si Git pide identidad, configura `git config user.name "Gianfranco Padilla"` y `git config user.email "TU_CORREO_DE_GITHUB"` y repite el commit. Copia el código corto en cada prueba de `evidencias.md`. Si luego modificas el código para tu entrega, registra el commit que corresponda a la versión que realmente probaste.

## 3. Ejecuta P01 a P07 y recoge evidencia

**La consigna pide documentar los resultados en MySQL. No fija un número de capturas ni exige que la evidencia sea una imagen.** Usa una captura web y la salida SQL de cada prueba. La salida SQL se puede copiar a Markdown o guardar como TXT en `pruebas/evidencias/`. Las capturas de P06 y P07 son especialmente útiles para mostrar la comparación.

Deja abierta una terminal con MySQL desde esa misma carpeta. Antes de **cada escenario independiente**, ejecuta:

```sql
SOURCE sql/05_quitar_fallo.sql;
SOURCE sql/02_restaurar_demo.sql;
SOURCE sql/03_verificar.sql;
```

Luego abre o recarga el expediente. En una prueba de continuidad, mantén los cambios de la primera parte hasta terminarla.

| Prueba | Qué haces en la web | Qué debes capturar o guardar |
|---|---|---|
| **P01 Segunda firma** | Como **Sol**, en E-09 verifica que el ID sea **2**, deja **Aprobar** y pulsa **Registrar decisión**. | Captura tras el mensaje de confirmación. SQL debe mostrar V2 Publicada, V1 Sustituida, visible ID 2 y dos votos, Rita y Sol. |
| **P02 Autorrevisión** | Restaura. Como **Ana**, usa el formulario Resolver revisión, ID **2**, y registra **Aprobar**. | Captura el **409 de autoría**. SQL conserva el voto único de Rita y V1 visible. |
| **P03 Doble envío** | Restaura. Como **Rita**, intenta aprobar otra vez el ID **2**. | Captura el **409 de voto existente**. SQL conserva un voto y V1 visible. |
| **P04 Formulario desactualizado** | Restaura. Abre E-09 como **Sol** y deja el formulario de voto con ID **2** abierto. En incógnito entra como **Ana** y envía el texto «Calendario versión 3». Regresa a Sol sin recargar y pulsa **Registrar decisión**. | Captura el **409 de versión no vigente**. SQL muestra V2 Sustituida con su voto, V3 En revisión con cero votos y V1 visible. El ID interno de V3 puede ser mayor que 3. Su número de versión sí es 3. |
| **P05 Rechazo motivado** | Restaura. Como **Mario**, elige **Rechazar** en el ID **2** y escribe «Corregir la fecha del calendario». Registra la decisión. | Captura la confirmación y el motivo en Decisiones. SQL confirma V2 Rechazada, dos decisiones y V1 visible. |
| **P06 Mismo rol, ámbito ajeno** | Restaura. Guarda la salida SQL inicial. Como **Leo**, abre el expediente que tiene asignado, E-10. En **Resolver revisión** escribe el ID **2** de E-09, elige **Aprobar** y envía. | Captura el **403 de ámbito**. Guarda el SQL posterior y compáralo con el inicial: estado, votos y movimientos deben coincidir. Compara con Sol en P01, que sí pudo votar sobre ID 2. |
| **P07 Fallo al guardar movimiento** | Restaura, guarda la salida SQL inicial y ejecuta `SOURCE sql/04_fallo_p07.sql;`. Como **Sol**, aprueba ID **2**. | Captura la página **500**. Ejecuta el SQL de verificación y comprueba que el voto de Sol tampoco se guardó. Retira el disparador con `SOURCE sql/05_quitar_fallo.sql;`, vuelve al expediente y aprueba de nuevo **sin restaurar entre los dos intentos**. Guarda la salida exitosa con V2 publicada. |

Para verificar MySQL después de cada intento:

```sql
SOURCE sql/03_verificar.sql;
```

P07 usa un disparador local en la base de pruebas. MySQL rechaza la inserción del movimiento **después del INSERT del voto**. El servicio captura la excepción y hace ROLLBACK. La página 500 es parte del escenario. Guarda la captura antes de volver al expediente.

### Variación individual con tres revisores

1. Restaura la base. Ejecuta `SOURCE sql/06_minimo_tres.sql;`.
2. Explica antes de votar que V2 ya tiene el voto de Rita. Con el voto de Sol habrá **dos** y V1 seguirá visible.
3. Vota con **Sol** y guarda la pantalla o la salida SQL. V2 queda En revisión con dos votos.
4. Cambia a **Mario** sin restaurar y aprueba la misma V2. Guarda el resultado con tres votos, V2 Publicada y V1 Sustituida. El número de V2 sigue siendo **2**.
5. El escenario normal vuelve a dos revisores cuando restauras los datos.

### Comprobaciones adicionales

- **RF04 Retiro.** Después de P01, en sesión de revisor escribe un motivo en **Retirar publicación** y pulsa **Retirar versión visible**. Verifica la V2 Retirada, su historial intacto y la ausencia de E-09 en **Publicaciones internas**.
- **RF05 Auditoría.** Como `auditoria`, entra a **Auditoría**. Selecciona Académico y un estado, pulsa **Consultar** y luego **Exportar CSV**. Comprueba que las columnas y cifras del CSV coincidan con la vista. Si eliges un estado que no sea Publicada, el conteo de visibles de ese subconjunto es cero.
- **Consulta MySQLi desde PHP.** En otra terminal, desde la carpeta del proyecto, ejecuta `php pruebas/consulta_mysqli.php`. Muestra el nombre de la base, ID visible, versiones, votos y movimientos por versión, y resumen de Auditoría. Puedes guardar una salida con `php pruebas/consulta_mysqli.php > pruebas/evidencias/consulta_mysqli.txt`. El script usa transacción de solo lectura y el mismo esquema de la aplicación.

## 4. Completa y entrega

1. Coloca tus archivos en `pruebas/evidencias/` y completa `evidencias.md` con resultados reales, estado de MySQL, enlaces relativos a tus pruebas y el commit del código probado. Completa la comprobación de IA a partir de lo que veas en P07.
2. Crea en GitHub un repositorio vacío diferente al de la Actividad 03. Nombre sugerido `Padilla_Gianfranco_Actividad04_Caso05`.
3. En la terminal de Git ejecuta estas líneas. El ejemplo supone que usas `gianpad7-glitch`.

   ```cmd
   git add evidencias.md pruebas/evidencias
   git commit -m "Agrega evidencias de las pruebas del portal"
   git remote add origin https://github.com/gianpad7-glitch/Padilla_Gianfranco_Actividad04_Caso05.git
   git push -u origin main
   git archive --format=zip --prefix=Padilla_Gianfranco_Actividad04_Caso05/ -o "%USERPROFILE%\Downloads\Padilla_Gianfranco_Actividad04_Caso05.zip" HEAD
   ```

4. Confirma que el repositorio contiene tus evidencias. Entrega el ZIP generado y el enlace Git. Si te piden el enlace dentro del ZIP, añade un TXT con la URL junto a `LEEME.md`.

## Ubicación de las reglas

- `src/Controlador.php` valida formato, sesión y token. La cuenta de una operación sale de la sesión.
- `src/ServicioCaso.php` decide el permiso con el espacio leído de MySQL y revalida la vigencia, autoría y duplicado dentro de la transacción. `atomico` ejecuta el rollback si falla una escritura.
- `sql/01_esquema.sql` impone la clave primaria de votos por versión y revisor, y contiene el procedimiento `resumen_portal`.
- `diagramas/` contiene casos de uso, secuencia y clases en Markdown con Mermaid, visualizables en GitHub.
