# Evidencias de la Actividad 04 · Caso 05

**Estudiante** Gianfranco Padilla

**Entorno** [Completar según la ejecución personal].

## P01 · Segunda firma

- **Requisito** RF03, R01
- **Cuenta** sol
- **Datos iniciales** E-09. V1 visible. V2 en revisión con voto de Rita.
- **Pasos previstos** Aprobar V2.
- **Resultado esperado** V2 publicada y visible, V1 sustituida, aprobación de Rita y Sol.
- **Resultado real** [Completar después de ejecutar]
- **Estado de MySQL** [Registrar expediente, versiones, votos y movimientos relevantes]
- **Commit del código probado** [Pegar código corto]
- **Evidencia propia** [Enlazar captura o salida guardada en pruebas/evidencias/]

## P02 · Autorrevisión

- **Requisito** RF03
- **Cuenta** ana
- **Datos iniciales** Estado inicial, Ana es autora de V2.
- **Pasos previstos** Intentar aprobar V2.
- **Resultado esperado** 409. Un voto en V2 y V1 visible.
- **Resultado real** [Completar después de ejecutar]
- **Estado de MySQL** [Registrar expediente, versiones, votos y movimientos relevantes]
- **Commit del código probado** [Pegar código corto]
- **Evidencia propia** [Enlazar captura o salida guardada en pruebas/evidencias/]

## P03 · Doble envío

- **Requisito** RF03
- **Cuenta** rita
- **Datos iniciales** Estado inicial, Rita ya votó V2.
- **Pasos previstos** Repetir aprobación de V2.
- **Resultado esperado** 409. Sin cambios en votos, estado ni publicación.
- **Resultado real** [Completar después de ejecutar]
- **Estado de MySQL** [Registrar expediente, versiones, votos y movimientos relevantes]
- **Commit del código probado** [Pegar código corto]
- **Evidencia propia** [Enlazar captura o salida guardada en pruebas/evidencias/]

## P04 · Formulario desactualizado

- **Requisito** RF02, RF03, R01 y R02
- **Cuenta** ana y sol
- **Datos iniciales** Estado inicial, formulario de Sol abierto para V2.
- **Pasos previstos** Ana envía V3. Sol envía su formulario anterior.
- **Resultado esperado** 409. V2 sustituida con su voto, V3 en revisión sin votos y V1 visible.
- **Resultado real** [Completar después de ejecutar]
- **Estado de MySQL** [Registrar expediente, versiones, votos y movimientos relevantes]
- **Commit del código probado** [Pegar código corto]
- **Evidencia propia** [Enlazar captura o salida guardada en pruebas/evidencias/]

## P05 · Rechazo motivado

- **Requisito** RF03
- **Cuenta** mario
- **Datos iniciales** Estado inicial.
- **Pasos previstos** Rechazar V2 con el motivo ingresado.
- **Resultado esperado** V2 rechazada, dos decisiones registradas y V1 visible.
- **Resultado real** [Completar después de ejecutar]
- **Estado de MySQL** [Registrar expediente, versiones, votos y movimientos relevantes]
- **Commit del código probado** [Pegar código corto]
- **Evidencia propia** [Enlazar captura o salida guardada en pruebas/evidencias/]

## P06 · Mismo rol, ámbito ajeno

- **Requisito** RF03, CU06
- **Cuenta** leo
- **Datos iniciales** Estado inicial, Leo solo revisa Administrativo.
- **Pasos previstos** Enviar aprobación del ID 2 desde E-10 y comparar la salida SQL inicial y posterior.
- **Resultado esperado** 403. Sin cambios en el estado, los votos ni el historial de E-09.
- **Resultado real** [Completar después de ejecutar]
- **Estado de MySQL** [Registrar expediente, versiones, votos y movimientos relevantes]
- **Commit del código probado** [Pegar código corto]
- **Evidencia propia** [Enlazar captura o salida guardada en pruebas/evidencias/]

## P07 · Fallo tras la primera escritura

- **Requisito** RF03, R01
- **Cuenta** sol
- **Datos iniciales** Estado inicial, luego disparador de P07 activo.
- **Pasos previstos** Aprobar V2. Verificar la reversión. Retirar el disparador y repetir sin restaurar entre intentos.
- **Resultado esperado** 500 con el disparador y sin cambios. Después, V2 publicada y visible.
- **Resultado real** [Completar después de ejecutar]
- **Estado de MySQL** [Registrar expediente, versiones, votos y movimientos relevantes]
- **Commit del código probado** [Pegar código corto]
- **Evidencia propia** [Enlazar captura o salida guardada en pruebas/evidencias/]

## Variación · Tres revisores

- **Requisito** RF03, R01
- **Cuenta** sol y mario
- **Datos iniciales** Estado inicial con mínimo 3 y voto de Rita.
- **Pasos previstos** Sol aprueba V2. Luego Mario aprueba la misma V2.
- **Resultado esperado** Con dos votos sigue en revisión. Con el tercero se publica sin cambiar su número.
- **Resultado real** [Completar después de ejecutar]
- **Estado de MySQL** [Registrar expediente, versiones, votos y movimientos relevantes]
- **Commit del código probado** [Pegar código corto]
- **Evidencia propia** [Enlazar captura o salida guardada en pruebas/evidencias/]

## Comprobación desde PHP

**Comando** `php pruebas/consulta_mysqli.php`  
**Resultado propio** [Completar y enlazar la salida si la guardaste]

## Permisos y reversión

El servicio decide el permiso leyendo el ámbito del recurso en MySQL y la cuenta del operador de la sesión. La misma función comprueba el permiso durante la transacción. La autoría y el voto anterior se comprueban por versión. El método `atomico` revierte la transacción completa si falla alguna escritura.

**Ejemplo personal con dos revisores** [Comparar las respuestas obtenidas con Sol y Leo sobre la misma versión].

## Uso de IA

Usé ChatGPT como apoyo para desarrollar el proyecto y preparar la guía. Una sugerencia fue guardar el voto y el movimiento dentro de una sola transacción. El ajuste aplicado coloca el voto antes del movimiento, y la publicación y su historial dentro de la misma transacción. 

**Sugerencia comprobada en mi laptop** [Completar con lo que mostró P07 antes y después del fallo, y tras repetir la operación sin el disparador].
