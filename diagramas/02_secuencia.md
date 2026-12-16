# Secuencia CU03

```mermaid
sequenceDiagram
    actor Cuenta
    participant C as Controlador
    participant S as ServicioCaso
    participant R as RepositorioPDO
    participant DB as MySQL
    Cuenta->>C: POST versión, decisión, motivo y token
    C->>S: resolverRevision con actor de sesión
    S->>R: Leer versión, expediente y permiso
    R->>DB: SELECT parametrizados
    alt Fuera de ámbito
        S-->>C: 403
    else Ámbito autorizado
        S->>R: Iniciar y releer expediente con bloqueo
        R->>DB: BEGIN y SELECT FOR UPDATE
        alt Vigencia, autor o voto duplicado
            S->>R: Revertir
            R->>DB: ROLLBACK
            S-->>C: 409
        else Reglas válidas
            S->>R: Guardar voto, movimientos y estado si corresponde
            R->>DB: INSERT y UPDATE
            alt Falla en una escritura
                S->>R: Revertir
                R->>DB: ROLLBACK
                S-->>C: Error controlado 500
            else Escrituras correctas
                S->>R: Confirmar
                R->>DB: COMMIT
                S-->>C: Operación confirmada
                C-->>Cuenta: 303 GET del expediente
            end
        end
    end
```

El controlador redirige al acceso si la sesión falta. También valida decisión, motivo e identificador antes de llamar al servicio. Cuando el total de aprobaciones queda por debajo del mínimo, el flujo válido registra el voto y el movimiento, y conserva abierta la revisión.
