<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class RespaldarSistema extends Command
{
    protected $signature = 'okd:respaldo {--solo-bd : Respalda únicamente la base de datos}';

    protected $description = 'Genera una copia de seguridad de la base de datos y de los documentos';

    public function handle(): int
    {
        $carpeta = storage_path('app/respaldos');
        File::ensureDirectoryExists($carpeta);

        $marca = now()->format('Y-m-d_His');
        $archivoSql = "{$carpeta}/bd_{$marca}.sql";

        if (! $this->volcarBaseDeDatos($archivoSql)) {
            $this->error("No se pudo generar el volcado de la base de datos. Revisa que {$this->herramientaDeVolcado()} esté instalado y en el PATH.");

            return self::FAILURE;
        }

        $this->info("Base de datos: {$archivoSql}");

        if (! $this->option('solo-bd')) {
            $archivoZip = "{$carpeta}/documentos_{$marca}.zip";
            $this->comprimirDocumentos($archivoZip);
            $this->info("Documentos: {$archivoZip}");
        }

        return self::SUCCESS;
    }

    /** mysqldump o pg_dump, segun el motor configurado. */
    private function herramientaDeVolcado(): string
    {
        return config("database.connections.{$this->conexion()}.driver") === 'pgsql'
            ? 'pg_dump'
            : 'mysqldump';
    }

    private function conexion(): string
    {
        return config('database.default');
    }

    private function volcarBaseDeDatos(string $destino): bool
    {
        $bd = config('database.connections.'.$this->conexion());
        $entorno = [];

        if ($this->herramientaDeVolcado() === 'pg_dump') {
            $comando = [
                'pg_dump',
                '--host='.$bd['host'],
                '--port='.$bd['port'],
                '--username='.$bd['username'],
                '--no-owner',
                '--no-privileges',
                '--file='.$destino,
            ];

            // El esquema propio del proyecto: no arrastra las tablas internas de Supabase.
            if (! empty($bd['search_path'])) {
                $comando[] = '--schema='.$bd['search_path'];
            }

            $comando[] = $bd['database'];

            // pg_dump no acepta la clave por argumento: va por entorno (y no queda en el listado de procesos).
            $entorno = ['PGPASSWORD' => (string) $bd['password']];
        } else {
            $comando = [
                'mysqldump',
                '--host='.$bd['host'],
                '--port='.$bd['port'],
                '--user='.$bd['username'],
                '--password='.$bd['password'],
                '--single-transaction',
                '--result-file='.$destino,
                $bd['database'],
            ];
        }

        $proceso = new Process($comando, env: $entorno);
        $proceso->setTimeout(600);
        $proceso->run();

        if (! $proceso->isSuccessful()) {
            $this->line(trim($proceso->getErrorOutput()));

            return false;
        }

        return true;
    }

    private function comprimirDocumentos(string $destino): void
    {
        $origen = storage_path('app/documentos');

        if (! File::isDirectory($origen)) {
            return;
        }

        $zip = new \ZipArchive();
        $zip->open($destino, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        foreach (File::allFiles($origen) as $archivo) {
            $zip->addFile($archivo->getRealPath(), $archivo->getRelativePathname());
        }

        $zip->close();
    }
}
