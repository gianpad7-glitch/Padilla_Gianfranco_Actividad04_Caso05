# Evidencias de la Actividad 04 · Caso 05

**Estudiante** Gianfranco Padilla

**Entorno** Laragon y MySQL en mi laptop, desde `D:\laragon\www\Padilla_Gianfranco_Actividad04_Caso05`. Usé el esquema `portal_aprobaciones_gianfranco_pruebas`.

**Versión probada** `492ae4c` · [Captura del commit](pruebas/evidencias/00_commit_codigo.webp)

## P01 · Segunda firma

- **Requisito** RF03, R01
- **Cuenta** sol
- **Datos iniciales** E-09. V1 visible. V2 en revisión con voto de Rita.
- **Pasos que seguí** Aprobé la versión con ID 2 como Sol.
- **Resultado esperado** V2 publicada y visible, V1 sustituida, aprobación de Rita y Sol.
- **Resultado real** El sistema confirmó la decisión y mostró la V2 como publicación visible.
- **Estado de MySQL** E-09 quedó con `revision_id = NULL` y `publicada_id = 2`. La V1 quedó Sustituida. La V2 quedó Publicada con dos aprobaciones, de Rita y Sol. El historial mostró seis movimientos.
- **Commit del código probado** `492ae4c`
- **Evidencia propia** [Publicación visible](pruebas/evidencias/P01_publicacion.webp) · [Decisiones e historial](pruebas/evidencias/P01_decisiones.webp) · [Consulta MySQL](pruebas/evidencias/P01_mysql.webp)

## P02 · Autorrevisión

- **Requisito** RF03
- **Cuenta** ana
- **Datos iniciales** Estado inicial, Ana es autora de V2.
- **Pasos que seguí** Restauré los datos iniciales e intenté aprobar la V2 como Ana.
- **Resultado esperado** 409. Un voto en V2 y V1 visible.
- **Resultado real** El portal devolvió 409 e indicó que la autora no podía votar su propia versión.
- **Estado de MySQL** E-09 conservó `revision_id = 2` y `publicada_id = 1`. La V2 siguió En revisión con un voto de Rita y los tres movimientos iniciales se conservaron.
- **Commit del código probado** `492ae4c`
- **Evidencia propia** [Rechazo en el portal](pruebas/evidencias/P02_autorrevision.webp) · [Consulta MySQL](pruebas/evidencias/P02_mysql.webp)

## P03 · Doble envío

- **Requisito** RF03
- **Cuenta** rita
- **Datos iniciales** Estado inicial, Rita ya votó V2.
- **Pasos que seguí** Restauré los datos iniciales e intenté volver a aprobar la V2 como Rita.
- **Resultado esperado** 409. Sin cambios en votos, estado ni publicación.
- **Resultado real** El portal devolvió 409 e indicó que la cuenta ya había votado esa versión.
- **Estado de MySQL** La V1 siguió Publicada y la V2 siguió En revisión. Solo figuró el voto inicial de Rita sobre la V2 y se mantuvieron tres movimientos.
- **Commit del código probado** `492ae4c`
- **Evidencia propia** [Rechazo del voto duplicado](pruebas/evidencias/P03_voto_duplicado.webp) · [Consulta MySQL](pruebas/evidencias/P03_mysql.webp)

## P04 · Formulario desactualizado

- **Requisito** RF02, RF03, R01 y R02
- **Cuenta** ana y sol
- **Datos iniciales** Estado inicial, formulario de Sol abierto para V2.
- **Pasos que seguí** Dejé abierto el formulario de V2 como Sol. Desde otra sesión, Ana envió V3. Volví al formulario anterior y envié el voto para V2.
- **Resultado esperado** 409. V2 sustituida con su voto, V3 en revisión sin votos y V1 visible.
- **Resultado real** El portal devolvió 409 porque la versión solicitada ya no estaba vigente en revisión. La pantalla mostró V3 en revisión y V1 visible.
- **Estado de MySQL** E-09 quedó con `revision_id = 3` y `publicada_id = 1`. La V2 quedó Sustituida con el voto de Rita. La V3 siguió En revisión con cero votos. El historial registró la sustitución de V2 y el envío de V3.
- **Commit del código probado** `492ae4c`
- **Evidencia propia** [Rechazo del formulario anterior](pruebas/evidencias/P04_formulario_desactualizado.webp) · [Consulta MySQL](pruebas/evidencias/P04_mysql.webp)

## P05 · Rechazo motivado

- **Requisito** RF03
- **Cuenta** mario
- **Datos iniciales** Estado inicial.
- **Pasos que seguí** Restauré los datos y rechacé la V2 como Mario. Escribí «Corregir la fecha del calendario» como motivo.
- **Resultado esperado** V2 rechazada, dos decisiones registradas y V1 visible.
- **Resultado real** El portal mostró la V2 Rechazada y registró el motivo de Mario. La V1 siguió visible.
- **Estado de MySQL** E-09 quedó con `revision_id = NULL` y `publicada_id = 1`. En la V2 quedaron la aprobación de Rita y el rechazo motivado de Mario. El historial mostró cinco movimientos.
- **Commit del código probado** `492ae4c`
- **Evidencia propia** [Rechazo y motivo](pruebas/evidencias/P05_rechazo_motivado.webp) · [Consulta MySQL](pruebas/evidencias/P05_mysql.webp)

## P06 · Mismo rol, ámbito ajeno

- **Requisito** RF03, CU06
- **Cuenta** leo
- **Datos iniciales** Estado inicial, Leo solo revisa Administrativo.
- **Pasos que seguí** Restauré los datos, consulté el estado de E-09 e intenté aprobar la versión con ID 2 desde la cuenta de Leo en E-10. Volví a consultar MySQL sin restaurar entre el intento y la consulta.
- **Resultado esperado** 403. Sin cambios en el estado, los votos ni el historial de E-09.
- **Resultado real** El portal devolvió 403 porque la cuenta de Leo tiene permiso en Administrativo y la versión solicitada pertenece a Académico.
- **Estado de MySQL** Antes y después, la V1 figuró Publicada y la V2 En revisión con un voto de Rita. `revision_id` siguió en 2 y `publicada_id` en 1. Se conservaron los mismos tres movimientos.
- **Commit del código probado** `492ae4c`
- **Evidencia propia** [MySQL antes](pruebas/evidencias/P06_mysql_antes.webp) · [Respuesta 403](pruebas/evidencias/P06_fuera_de_ambito.webp) · [MySQL después](pruebas/evidencias/P06_mysql_despues.webp)

## P07 · Fallo tras la primera escritura

- **Requisito** RF03, R01
- **Cuenta** sol
- **Datos iniciales** Estado inicial, luego disparador de P07 activo.
- **Pasos que seguí** Guardé el estado inicial y activé el disparador de prueba con `SOURCE sql/04_fallo_p07.sql;`. Aprobé la V2 como Sol, verifiqué la reversión, quité el disparador con `SOURCE sql/05_quitar_fallo.sql;` y repetí la aprobación sin restaurar la base.
- **Resultado esperado** 500 con el disparador y sin cambios. Después, V2 publicada y visible.
- **Resultado real** Con el disparador activo apareció el 500 y la consulta confirmó que no se guardó el voto de Sol. Después de quitar el disparador, la aprobación se confirmó y se publicó la V2.
- **Estado de MySQL** Tras el 500, V1 siguió Publicada y V2 En revisión con el voto único de Rita y tres movimientos. Tras el reintento, V1 quedó Sustituida y V2 Publicada con dos votos. `publicada_id` pasó a 2 y quedaron seis movimientos.
- **Commit del código probado** `492ae4c`
- **Evidencia propia** [MySQL inicial](pruebas/evidencias/P07_mysql_antes.webp) · [Respuesta 500](pruebas/evidencias/P07_error_500.webp) · [MySQL tras la reversión](pruebas/evidencias/P07_mysql_reversion.webp) · [Reintento exitoso](pruebas/evidencias/P07_reintento_exitoso.webp) · [MySQL final](pruebas/evidencias/P07_mysql_final.webp)

## Variación · Tres revisores

- **Requisito** RF03, R01
- **Cuenta** sol y mario
- **Datos iniciales** Estado inicial con mínimo 3 y voto de Rita.
- **Pasos que seguí** Restauré los datos y elevé el mínimo a tres con `SOURCE sql/06_minimo_tres.sql;`. Aprobé la V2 como Sol y consulté el estado. Luego aprobé el mismo ID 2 como Mario, sin restaurar la base.
- **Resultado esperado** Con dos votos sigue en revisión. Con el tercero se publica sin cambiar su número.
- **Resultado real** Con las aprobaciones de Rita y Sol, la V2 quedó en revisión y la V1 siguió visible. Con la aprobación de Mario, la misma versión número 2 se publicó.
- **Estado de MySQL** Con mínimo 3 y dos votos, `revision_id = 2` y `publicada_id = 1`. Con tres votos, `revision_id = NULL` y `publicada_id = 2`. La V2 quedó Publicada con las aprobaciones de Rita, Sol y Mario y la V1 pasó a Sustituida.
- **Commit del código probado** `492ae4c`
- **Evidencia propia** [Mínimo configurado](pruebas/evidencias/Variacion_minimo_3.webp) · [Dos votos en el portal](pruebas/evidencias/Variacion_02_votos.webp) · [MySQL con dos votos](pruebas/evidencias/Variacion_02_mysql.webp) · [Tres votos en el portal](pruebas/evidencias/Variacion_03_votos.webp) · [MySQL con tres votos](pruebas/evidencias/Variacion_03_mysql.webp)

## Comprobación desde PHP

**Comando** `php pruebas/consulta_mysqli.php`  
**Resultado propio** Ejecuté la consulta de solo lectura desde Cmder. Mostró E-09, la V1 Sustituida y la V2 Publicada con tres votos. El resumen de Académico mostró una publicación visible, una versión sustituida y cero en revisión. [Salida de la consulta MySQLi](pruebas/evidencias/consulta_mysqli.webp).

## Permisos y reversión

El servicio decide el permiso leyendo el ámbito del recurso en MySQL y la cuenta del operador de la sesión. La misma función comprueba el permiso durante la transacción. La autoría y el voto anterior se comprueban por versión. El método `atomico` revierte la transacción completa si falla alguna escritura.

**Ejemplo personal con dos revisores** Probé el ID 2 con dos cuentas de rol revisor. Sol, de Académico, pudo aprobar en P01. Leo, de Administrativo, recibió 403 en P06. La consulta posterior confirmó que el intento de Leo no cambió E-09, sus votos ni sus movimientos.

En P07, el disparador hizo fallar el registro del movimiento después de escribir el voto. La comparación SQL antes y después mostró que la reversión alcanzó también al voto.

## Uso de IA

Usé ChatGPT como apoyo para desarrollar el proyecto y preparar la guía. Una sugerencia fue guardar el voto y el movimiento dentro de una sola transacción. El ajuste aplicado coloca el voto antes del movimiento, y la publicación y su historial dentro de la misma transacción. 

**Sugerencia comprobada en mi laptop** En P07 comprobé la sugerencia en mi laptop. Después del 500, comparé las salidas de MySQL y vi que seguían un solo voto y tres movimientos, con V1 publicada. Al quitar el disparador y repetir la aprobación, quedaron dos votos y V2 pasó a ser la publicación visible.
