<?php

namespace App\Services;

use App\Support\Archivos;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

/** Copia de seguridad de la base de datos, comprimida, guardada en el disco de respaldos con retención de N días. */
class Respaldos
{
    public function disco(): string
    {
        return config('estudio.respaldos.disco') ?: Archivos::disco();
    }

    /** Crea el respaldo y devuelve la ruta (dentro del disco de respaldos). */
    public function crear(): string
    {
        $conexion = config('database.default');
        $config = config("database.connections.{$conexion}");
        $temporal = tempnam(sys_get_temp_dir(), 'respaldo_');

        try {
            match ($config['driver']) {
                'sqlite' => $this->volcarSqlite($config['database'], $temporal),
                'mysql', 'mariadb' => $this->ejecutar(['mysqldump', '--single-transaction', '--routines', '--no-tablespaces', '-h', $config['host'], '-P', (string) $config['port'], '-u', $config['username'], $config['database']], ['MYSQL_PWD' => (string) $config['password']], $temporal),
                'pgsql' => $this->ejecutar(['pg_dump', '-h', $config['host'], '-p', (string) $config['port'], '-U', $config['username'], $config['database']], ['PGPASSWORD' => (string) $config['password']], $temporal),
                default => throw new RuntimeException("Tipo de base de datos no soportado para respaldos: {$config['driver']}"),
            };

            $ruta = 'respaldos/'.now()->format('Y/m').'/base-'.now()->format('Y-m-d_His').'.'.($config['driver'] === 'sqlite' ? 'sqlite' : 'sql').'.gz';
            Storage::disk($this->disco())->put($ruta, gzencode((string) file_get_contents($temporal), 9));

            return $ruta;
        } finally {
            @unlink($temporal);
        }
    }

    /** Borra los respaldos con más de N días. Devuelve cuántos borró. */
    public function limpiar(int $dias): int
    {
        $disco = Storage::disk($this->disco());
        $limite = now()->subDays($dias)->getTimestamp();
        $borrados = 0;

        foreach ($disco->allFiles('respaldos') as $archivo) {
            if ($disco->lastModified($archivo) < $limite) {
                $disco->delete($archivo);
                $borrados++;
            }
        }

        return $borrados;
    }

    private function volcarSqlite(string $origen, string $destino): void
    {
        if ($origen === ':memory:' || ! is_file($origen)) {
            throw new RuntimeException('La base SQLite no es un archivo: no hay nada que respaldar.');
        }

        copy($origen, $destino);
    }

    private function ejecutar(array $comando, array $entorno, string $destino): void
    {
        $proceso = new Process($comando, null, $entorno);
        $proceso->setTimeout(600);
        $proceso->run();

        if (! $proceso->isSuccessful()) {
            throw new RuntimeException('No se pudo crear el respaldo con '.$comando[0].': '.trim($proceso->getErrorOutput()));
        }

        file_put_contents($destino, $proceso->getOutput());
    }
}
