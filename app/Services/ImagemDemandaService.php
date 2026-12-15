<?php

namespace App\Services;

use App\Models\Demanda;
use App\Models\ImagemDemanda;
use App\Models\Usuario;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Guarda e remove as imagens das demandas no disco privado. Os arquivos ficam fora da
 * pasta pública e só são entregues pela rota autenticada (ImagemDemandaController).
 */
class ImagemDemandaService
{
    /**
     * @param  array<int, UploadedFile>  $arquivos  Imagens já validadas.
     */
    public function armazenar(Demanda $demanda, array $arquivos, Usuario $usuarioAutenticado): void
    {
        foreach ($arquivos as $arquivo) {
            // Nome aleatório e extensão deduzida do conteúdo (não do nome enviado).
            $caminho = $arquivo->storeAs(
                $this->pastaDaDemanda($demanda),
                Str::uuid().'.'.$arquivo->extension(),
                ['disk' => 'local'],
            );

            try {
                ImagemDemanda::create([
                    'demanda_id' => $demanda->id,
                    'usuario_id' => $usuarioAutenticado->id,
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
    }

    public function excluir(ImagemDemanda $imagem): void
    {
        $imagem->delete();
        $this->disco()->delete($imagem->caminho);
    }

    /**
     * Remove os arquivos de uma demanda excluída (os registros saem do banco em cascata).
     */
    public function excluirArquivosDaDemanda(Demanda $demanda): void
    {
        $this->disco()->deleteDirectory($this->pastaDaDemanda($demanda));
    }

    public function disco(): Filesystem
    {
        return Storage::disk('local');
    }

    private function pastaDaDemanda(Demanda $demanda): string
    {
        return 'demandas/'.$demanda->id;
    }
}
