<?php
declare(strict_types=1);

abstract class ReporteCaso
{
    protected const COLUMNAS = [
        'espacio' => 'Espacio', 'en_revision' => 'En revisión', 'publicadas' => 'Publicadas',
        'sustituidas' => 'Sustituidas', 'rechazadas' => 'Rechazadas', 'retiradas' => 'Retiradas',
        'visibles' => 'Visibles',
    ];

    abstract public function render(array $filas): void;
}

final class ReporteVista extends ReporteCaso
{
    public function render(array $filas): void
    {
        $columnas = self::COLUMNAS;
        require __DIR__ . '/../vistas/resumen.php';
    }
}

final class ReporteCsv extends ReporteCaso
{
    public function render(array $filas): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="resumen-portal.csv"');
        $salida = fopen('php://output', 'wb');
        fwrite($salida, "\xEF\xBB\xBF");
        fputcsv($salida, array_values(self::COLUMNAS), ',', '"', '');
        foreach ($filas as $fila) {
            $campos = array_map(static fn ($clave) => $fila[$clave], array_keys(self::COLUMNAS));
            if (preg_match('/^\s*[=+@-]/u', $campos[0])) {
                $campos[0] = "'" . $campos[0];
            }
            fputcsv($salida, $campos, ',', '"', '');
        }
        fclose($salida);
    }
}
