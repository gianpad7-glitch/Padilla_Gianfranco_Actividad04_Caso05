# Clases y modelo

```mermaid
classDiagram
    Controlador --> ServicioCaso
    ServicioCaso --> RepositorioCaso
    RepositorioCaso <|.. RepositorioPDO
    ReporteCaso <|-- ReporteVista
    ReporteCaso <|-- ReporteCsv
    Controlador --> ReporteCaso
    class RepositorioCaso {
        <<interface>>
        +filas()
        +escribir()
        +iniciar()
        +confirmar()
        +revertir()
    }
    class Controlador {
        +procesarPost()
        +mostrar()
    }
    class ServicioCaso {
        +autorizar()
        +resolverRevision()
        +retirar()
        +enviar()
        +resumen()
    }
    class ReporteCaso {
        <<abstract>>
        +render(filas)
    }
    Espacio "1" --> "0..*" Expediente
    Espacio "1" --> "0..*" Permiso
    Cuenta "1" --> "0..*" Permiso
    Expediente "1" --> "0..*" VersionContenido : historial
    Expediente --> "0..1" VersionContenido : revision_id
    Expediente --> "0..1" VersionContenido : publicada_id
    VersionContenido "1" --> "0..*" Voto
    Cuenta "1" --> "0..*" Voto
    Cuenta "1" --> "0..*" VersionContenido : autor
    VersionContenido "1" --> "0..*" Movimiento
    Cuenta "1" --> "0..*" Movimiento : actor
    class Expediente {
        revision_id
        publicada_id
        minimo
    }
    class VersionContenido {
        numero
        autor_id
        huella
        estado
    }
    class Voto {
        version_id
        revisor_id
        decision
        motivo
    }
```

Las clases de persistencia y servicio son PHP. Las entidades del diagrama se representan como filas y arreglos en esta implementación. Un expediente recién creado puede tener cero versiones hasta su primer envío. La relación entre versión y votos es de uno a muchos, con máximo un voto de la misma cuenta para la misma versión. PHP comprueba el par `(version_id, revisor_id)` bajo el bloqueo del expediente. MySQL impone la clave primaria compuesta incluso si un cliente intenta duplicarlo por otra ruta. Cada expediente conserva las dos referencias por separado. El HTML y el CSV reciben la salida del mismo procedimiento filtrado.
