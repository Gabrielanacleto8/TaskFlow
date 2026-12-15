<?php

namespace App\Services\Documentacao;

use App\Models\AnexoDocumento;
use App\Models\Documento;
use App\Models\Usuario;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Anexos dos documentos no disco privado: nunca ficam na pasta pública e só são
 * entregues pela rota autenticada, depois de conferir se o usuário pode ver o documento.
 */
class AnexoDocumentoService
{
    /**
     * @param  array<int, UploadedFile>  $arquivos  já validados (extensão, MIME e tamanho)
     * @return array<int, AnexoDocumento>
     */
    public function armazenar(Documento $documento, array $arquivos, Usuario $usuario): array
    {
        $anexos = [];

        foreach ($arquivos as $arquivo) {
            // Nome aleatório e extensão deduzida do conteúdo (não do nome enviado).
            $caminho = $arquivo->storeAs($this->pastaDoDocumento($documento), Str::uuid().'.'.$arquivo->extension(), ['disk' => 'local']);

            try {
                $anexos[] = AnexoDocumento::create([
                    'documento_id' => $documento->id,
                    'usuario_id' => $usuario->id,
                    'caminho' => $caminho,
                    'nome_original' => Str::limit($arquivo->getClientOriginalName(), 250, ''),
                    'tipo_mime' => $arquivo->getMimeType(),
                    'tamanho_em_bytes' => $arquivo->getSize(),
                ]);
            } catch (Throwable $erro) {
                // Sem registro no banco, o arquivo não pode ficar órfão no disco.
                $this->disco()->delete($caminho);

                throw $erro;
            }
        }

        return $anexos;
    }

    public function excluir(AnexoDocumento $anexo): void
    {
        $anexo->delete();
        $this->disco()->delete($anexo->caminho);
    }

    public function excluirArquivosDoDocumento(Documento $documento): void
    {
        $this->disco()->deleteDirectory($this->pastaDoDocumento($documento));
    }

    public function disco(): Filesystem
    {
        return Storage::disk('local');
    }

    private function pastaDoDocumento(Documento $documento): string
    {
        return 'documentos/'.$documento->id;
    }
}
