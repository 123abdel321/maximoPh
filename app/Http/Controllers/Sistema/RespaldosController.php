<?php

namespace App\Http\Controllers\Sistema;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;
use App\Jobs\BackupDatabaseJob;
//MODELS
use App\Models\Empresa\Empresa;

/**
 * Dioses > Respaldos: cómo van los respaldos de cada empresa y de la base central.
 * Además del permiso "respaldos read", solo entra quien es dios (rol_maximo = 1):
 * desde aquí se descargan los datos completos de cualquier copropiedad.
 */
class RespaldosController extends Controller
{
    /** Más viejo que esto, el respaldo de la noche no corrió para esa base. */
    private const HORAS_VIEJO = 30;

    /** Una corrida sin terminar que no avanza en este tiempo se murió (el servidor se reinició, por ejemplo). */
    private const MINUTOS_COLGADA = 45;

    public function index(Request $request)
    {
        $this->soloDioses($request);

        return view('pages.dioses.respaldos.respaldos-view');
    }

    public function datos(Request $request)
    {
        $this->soloDioses($request);
        $db = DB::connection('clientes');

        $ejecuciones = $db->table('backup_ejecuciones')->orderByDesc('inicio')->limit(20)->get()
            ->map(fn ($e) => $this->ejecucion($e));
        $enCurso = $ejecuciones->firstWhere('estado', 'en_curso');

        // Las fallas de la última corrida terminada que incluyó a cada base
        $fallas = [];
        foreach ($ejecuciones->reverse() as $e) {
            if ($e['estado'] === 'en_curso') continue;
            foreach ($e['fallas_detalle'] as $f) $fallas[$f['id_empresa'] ?? 'central'] = ['error' => $f['error'], 'fecha' => $e['inicio']];
        }

        $respaldos = $db->table('backup_empresas')->orderByDesc('created_at')->orderByDesc('id')
            ->get(['id', 'id_empresa', 'file_name', 'tamano', 'created_at'])
            ->groupBy(fn ($r) => $r->id_empresa ?? 'central');

        $empresas = Empresa::orderBy('razon_social')->get(['id', 'razon_social', 'nombre', 'nit', 'estado', 'token_db_maximo']);

        $bases = collect([[
            'id' => 'central',
            'nombre' => 'Base central de Máximo',
            'detalle' => config('database.connections.clientes.database'),
            'activa' => true,
            'sin_base' => false,
        ]])->concat($empresas->map(fn ($e) => [
            'id' => $e->id,
            'nombre' => $e->razon_social ?: ($e->nombre ?: "Empresa {$e->id}"),
            'detalle' => trim(($e->nit ? "NIT {$e->nit} · " : '') . ($e->token_db_maximo ?: 'sin base')),
            'activa' => (int) $e->estado === 1,
            'sin_base' => !$e->token_db_maximo,
        ]))->map(fn ($b) => $this->estadoBase($b, $respaldos->get($b['id'], collect()), $fallas[$b['id']] ?? null))->values();

        $ultimaProgramada = $ejecuciones->firstWhere('origen', 'programado');
        $activas = $bases->where('activa', true);

        return response()->json([
            'success' => true,
            'data' => [
                'resumen' => [
                    'ultima' => $ultimaProgramada,
                    'en_curso' => $enCurso,
                    'bases' => $activas->count(),
                    'al_dia' => $activas->where('estado', 'ok')->count(),
                    'problemas' => $activas->whereNotIn('estado', ['ok'])->count(),
                    'bytes_ultimos' => $activas->sum(fn ($b) => $b['ultimo']['tamano'] ?? 0),
                    'bytes_guardados' => (int) $db->table('backup_empresas')->sum('tamano'),
                    'archivos' => $db->table('backup_empresas')->count(),
                ],
                'avisos' => $this->avisos($bases, $ultimaProgramada, $enCurso),
                'bases' => $bases,
                'ejecuciones' => $ejecuciones->values(),
                'horas_viejo' => self::HORAS_VIEJO,
            ],
        ]);
    }

    /** Respalda ya una base (o todas) con el mismo comando de la noche. */
    public function respaldar(Request $request)
    {
        $this->soloDioses($request);
        $d = $request->validate(['id' => ['required', 'regex:/^(central|todas|\d+)$/']]);

        $enCurso = DB::connection('clientes')->table('backup_ejecuciones')->whereNull('fin')
            ->where('updated_at', '>=', now()->subMinutes(self::MINUTOS_COLGADA))->exists();
        // El candado cubre los segundos entre lanzar el proceso y que este registre su corrida
        if ($enCurso || !Cache::add('respaldos-manual-lanzado', 1, 30)) {
            return response()->json(['success' => false, 'message' => 'Ya hay un respaldo corriendo. Espera a que termine.'], 409);
        }

        $opciones = ['--origen=manual', '--usuario=' . $request->user()->email];
        if ($d['id'] !== 'todas') {
            if ($d['id'] !== 'central' && !Empresa::whereKey($d['id'])->whereNotNull('token_db_maximo')->where('token_db_maximo', '<>', '')->exists()) {
                Cache::forget('respaldos-manual-lanzado');
                return response()->json(['success' => false, 'message' => 'Esa empresa no tiene base de datos para respaldar.'], 422);
            }
            $opciones[] = '--id=' . $d['id'];
        }

        // Proceso aparte, igual que el de la noche: no depende de la cola ni del tiempo límite de la petición
        $php = is_executable(PHP_BINDIR . '/php') ? PHP_BINDIR . '/php' : 'php';
        exec(sprintf(
            'nohup %s %s app:backup:databases %s > /dev/null 2>&1 &',
            escapeshellarg($php),
            escapeshellarg(base_path('artisan')),
            implode(' ', array_map('escapeshellarg', $opciones))
        ));

        return response()->json([
            'success' => true,
            'message' => $d['id'] === 'todas'
                ? 'Se empezó el respaldo de todas las bases. Puede tardar varios minutos.'
                : 'Se empezó el respaldo. En un momento aparece aquí.',
        ]);
    }

    /** Enlace firmado de 15 minutos: los respaldos son privados en Spaces. */
    public function descargar(Request $request, int $id)
    {
        $this->soloDioses($request);
        $respaldo = DB::connection('clientes')->table('backup_empresas')->where('id', $id)->first();
        abort_unless($respaldo && $respaldo->file_name, 404);

        $ruta = BackupDatabaseJob::CARPETA . '/' . $respaldo->file_name;
        $disco = Storage::disk('do_spaces');
        if (!$disco->exists($ruta)) {
            return response()->json(['success' => false, 'message' => 'El archivo ya no está en Spaces.'], 404);
        }

        \Log::notice('[Respaldos] Descarga de respaldo', ['usuario' => $request->user()->email, 'archivo' => $respaldo->file_name]);

        return response()->json(['success' => true, 'data' => $disco->temporaryUrl($ruta, now()->addMinutes(15))]);
    }

    private function soloDioses(Request $request): void
    {
        abort_unless((int) $request->user()->rol_maximo === 1, 403, 'Solo los dioses pueden ver los respaldos.');
    }

    private function estadoBase(array $base, $respaldos, ?array $falla): array
    {
        $ultimo = $respaldos->first();
        $anterior = $respaldos->first(fn ($r) => $r->id !== ($ultimo->id ?? null) && $r->tamano);

        $base['cantidad'] = $respaldos->count();
        $base['ultimo'] = $ultimo ? [
            'id' => $ultimo->id,
            'fecha' => Carbon::parse($ultimo->created_at)->toIso8601String(),
            'tamano' => $ultimo->tamano !== null ? (int) $ultimo->tamano : null,
            'archivo' => $ultimo->file_name,
        ] : null;
        $base['historial'] = $respaldos->take(10)->map(fn ($r) => [
            'id' => $r->id,
            'fecha' => Carbon::parse($r->created_at)->toIso8601String(),
            'tamano' => $r->tamano !== null ? (int) $r->tamano : null,
        ])->values();
        $base['error'] = null;

        // El orden importa: lo más grave primero
        $falloDespues = $falla && (!$ultimo || Carbon::parse($falla['fecha'])->gt(Carbon::parse($ultimo->created_at)));
        [$estado, $motivo] = match (true) {
            !$base['activa'] => ['inactiva', 'Empresa inactiva: no se respalda'],
            $base['sin_base'] => ['sin_base', 'La empresa no tiene base de datos (token_db_maximo vacío)'],
            $falloDespues => ['falla', 'Falló el último intento'],
            !$ultimo => ['nunca', 'Nunca se ha respaldado'],
            $ultimo->tamano === null => ['sin_verificar', 'Es de antes de la corrección: lo más seguro es que esté vacío'],
            $ultimo->tamano < BackupDatabaseJob::MINIMO_BYTES => ['vacio', 'El último respaldo está vacío'],
            Carbon::parse($ultimo->created_at)->lt(now()->subHours(self::HORAS_VIEJO)) => ['viejo', 'El último respaldo tiene más de ' . self::HORAS_VIEJO . ' horas'],
            $anterior && $ultimo->tamano < $anterior->tamano * 0.5 => ['bajo', 'Pesa menos de la mitad que el anterior: revisa si se borraron datos'],
            default => ['ok', 'Al día'],
        };
        if ($estado === 'falla') $base['error'] = $falla['error'];

        return $base + ['estado' => $estado, 'motivo' => $motivo];
    }

    private function ejecucion(object $e): array
    {
        $colgada = !$e->fin && Carbon::parse($e->updated_at)->lt(now()->subMinutes(self::MINUTOS_COLGADA));
        $inicio = Carbon::parse($e->inicio);
        $fin = $e->fin ? Carbon::parse($e->fin) : null;

        return [
            'id' => $e->id,
            'origen' => $e->origen,
            'pedido_por' => $e->pedido_por,
            'inicio' => $inicio->toIso8601String(),
            'fin' => $fin?->toIso8601String(),
            'minutos' => (int) $inicio->diffInMinutes($fin ?? now()),
            'total' => (int) $e->total,
            'hechos' => (int) $e->hechos,
            'fallas' => (int) $e->fallas,
            'bytes' => (int) $e->bytes,
            'fallas_detalle' => json_decode((string) $e->detalle, true) ?: [],
            'estado' => match (true) {
                $colgada => 'colgada',
                !$fin => 'en_curso',
                $e->fallas > 0 => 'con_fallas',
                default => 'ok',
            },
        ];
    }

    private function avisos($bases, ?array $ultima, ?array $enCurso): array
    {
        $avisos = [];
        $activas = $bases->where('activa', true);
        $nombres = fn ($lista) => $lista->pluck('nombre')->take(5)->implode(', ') . ($lista->count() > 5 ? ' y ' . ($lista->count() - 5) . ' más' : '');

        if ($enCurso) {
            $avisos[] = ['tipo' => 'info', 'icono' => 'fa-spinner fa-spin', 'texto' => "Respaldo en curso: {$enCurso['hechos']} de {$enCurso['total']} bases."];
        }
        if (!$ultima) {
            $avisos[] = ['tipo' => 'mal', 'icono' => 'fa-circle-exclamation', 'texto' => 'No hay registro del respaldo de la noche. Revisa que el programador de tareas (schedule:run) esté corriendo en el servidor.'];
        } elseif (Carbon::parse($ultima['inicio'])->lt(now()->subHours(self::HORAS_VIEJO))) {
            $avisos[] = ['tipo' => 'mal', 'icono' => 'fa-circle-exclamation', 'texto' => 'El respaldo de la noche no corre desde el ' . Carbon::parse($ultima['inicio'])->locale('es')->translatedFormat('j \d\e F, g:i a') . '. Revisa el programador de tareas del servidor.'];
        } elseif ($ultima['estado'] === 'colgada') {
            $avisos[] = ['tipo' => 'mal', 'icono' => 'fa-circle-exclamation', 'texto' => "El último respaldo se quedó a mitad ({$ultima['hechos']} de {$ultima['total']}): el proceso se detuvo."];
        }

        foreach ([
            'falla' => ['mal', 'fa-circle-xmark', 'No se pudieron respaldar'],
            'vacio' => ['mal', 'fa-file-circle-exclamation', 'Respaldo vacío en'],
            'nunca' => ['mal', 'fa-ban', 'Sin ningún respaldo'],
            'sin_base' => ['ojo', 'fa-database', 'Empresas activas sin base de datos'],
            'viejo' => ['ojo', 'fa-clock', 'Respaldo atrasado en'],
            'bajo' => ['ojo', 'fa-arrow-trend-down', 'El respaldo bajó a menos de la mitad en'],
            'sin_verificar' => ['ojo', 'fa-circle-question', 'Solo tienen respaldos de antes de la corrección (seguramente vacíos)'],
        ] as $estado => [$tipo, $icono, $texto]) {
            $lista = $activas->where('estado', $estado);
            if ($lista->isEmpty()) continue;
            $avisos[] = ['tipo' => $tipo, 'icono' => $icono, 'texto' => "{$texto} ({$lista->count()}): " . $nombres($lista), 'filtro' => $estado];
        }

        return $avisos;
    }
}
