# Casos de uso

```mermaid
flowchart LR
    E["Editor"] --> C2["CU02 Enviar versión"]
    R["Revisor"] --> C3["CU03 Resolver revisión"]
    R --> C4["CU04 Retirar publicación"]
    A["Auditoría"] --> C5["CU05 Consultar resumen"]
    E & R & A --> C1["CU01 Consultar expediente"]
    C2 & C3 & C4 -. "incluye" .-> C6["CU06 Validar permiso y ámbito"]
    C7["CU07 Exportar CSV"] -. "extiende" .-> C5
    A --> C7
```

El autor de la versión queda excluido de CU03, aunque tenga rol Revisor en el espacio. Ana y Sol comparten ese rol en Académico. Sobre la versión 2, Ana recibe 409 por ser autora y Sol puede aprobar. En P06, Leo también es revisor, pero su permiso solo cubre Administrativo. Sobre la misma versión 2, el permiso de Leo se rechaza con 403 antes de iniciar una transacción. El controlador obtiene la cuenta de la sesión. El servicio obtiene el ámbito a partir de la versión guardada.
