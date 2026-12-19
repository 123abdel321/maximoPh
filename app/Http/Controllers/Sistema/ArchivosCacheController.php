<?php

namespace App\Http\Controllers\Sistema;

use DB;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Traits\SoloLoPropio;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\Empresa\UsuarioEmpresa;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
//MODELS
use App\Models\Sistema\ArchivosCache;
use App\Models\Sistema\ArchivosGenerales;

class ArchivosCacheController extends Controller
{
    use SoloLoPropio;


    public function store(Request $request)
    {
        try {
            $idUsuario = request()->user()->id;
            
            // Función helper para obtener el primer archivo encontrado
            $archivoData = $this->getFirstFile($request, ['images', 'documentos']);
            
            if ($archivoData) {
                $file = $archivoData['file'];
                $campo = $archivoData['campo'];

                $mimeType = $file->getMimeType();
                
                $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $extension = $file->getClientOriginalExtension();

                // limpiar nombre
                $cleanName = Str::slug($originalName);

                // limitar longitud
                $cleanName = substr($cleanName, 0, 80);

                // nombre final
                $fileName = $cleanName . '.' . $extension;

                $path = Storage::disk('do_spaces')->putFileAs(
                    "archivos-cache",
                    $file,
                    $fileName,
                    'public'
                );

                $url = Storage::disk('do_spaces')->url($path);

                $archivo = ArchivosCache::create([
                    'tipo_archivo' => $mimeType,
                    'name_file' => $fileName,
                    'relative_path' => 'archivos-cache/'.$fileName,
                    'url_archivo' => $url,
                    'created_by' => request()->user()->id,
                    'updated_by' => request()->user()->id
                ]);

                info("Usuario id: {$idUsuario}, cargo archivo con exito en campo: {$campo}");

                return response()->json([
                    'success' => true,
                    'path' => $url,
                    'id' => $archivo->id,
                    'message' => 'Archivo cargado con exito'
                ], 200);
            }
            
            info("Usuario id: {$idUsuario}, no se encontraron archivos");

            return response()->json([
                'success' => false,
                'url' => '',
                'message' => 'Sin archivos para cargar'
            ], 400);
            
        } catch (Exception $e) {
            info($e->getMessage());
            return response()->json([
                "success" => false,
                'data' => [],
                "message" => $e->getMessage()
            ], 422);
        }
    }

    private function getFirstFile($request, array $campos)
    {
        foreach ($campos as $campo) {
            if ($request->hasFile($campo)) {
                return [
                    'file' => $request->file($campo)[0],
                    'campo' => $campo
                ];
            }
        }
        return null;
    }

    public function delete (Request $request)
    {
        $content = $request->getContent();
        
        try {

            info("Eliminando archivo cache");

            $idItem = null;
            $file = ArchivosCache::where('url_archivo', $content)
                ->where('created_by', $request->user()->id)
                ->first();
                
            if ($file) {
                $idItem = $file->id;
                Storage::disk('do_spaces')->delete($file->url_archivo);
                $file->delete();
            }

            return response()->json([
                'success'=>	true,
                'data' => $idItem,
                'message'=> 'Archivo eliminado con exito'
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    public function deleteFile (Request $request)
    {
        try {
            $file = ArchivosGenerales::where('relation_type', $request->get('relationType'))
                ->where('id', $request->get('id'))
                ->first();

            $personal = ['novedades update', 'pqrsf responder', 'porteria eventos', 'porteria update', 'turnos create', 'turnos update', 'notificaciones read'];
            if ($file && $file->created_by != $request->user()->id && !$request->user()->canAny($personal)) {
                return $this->sinAcceso();
            }
                
            if ($file) {
                $urlDelete = $file->url_archivo;
                $file->delete();
                Storage::disk('do_spaces')->delete($urlDelete);
            } else {
                return response()->json([
                    'success'=>	true,
                    'message'=> 'El archivo no existes'
                ], 200);
            }

            return response()->json([
                'success'=>	true,
                'message'=> 'Archivo eliminado con exito'
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }

}